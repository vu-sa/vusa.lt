<?php

namespace App\Actions\Reservations;

use App\Models\Pivots\ReservationResource;
use App\Models\Reservation;
use App\Models\User;
use App\Services\LiveRecordChanges;
use App\Support\MergeRepointer;
use App\Tasks\Synchronizers\ReservationReviewTaskSynchronizer;
use App\Tasks\Synchronizers\ReservationTaskSynchronizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MergeReservations
{
    /** @param list<string> $sourceIds */
    public function execute(User $actor, string $targetId, array $sourceIds, ?string $description, string $token): void
    {
        Reservation::withoutSyncingToSearch(fn () => DB::transaction(function () use ($actor, $targetId, $sourceIds, $description, $token): void {
            // Decisions lock booking rows before reconciling their reservation.
            $items = ReservationResource::query()->whereIn('reservation_id', [$targetId, ...$sourceIds])
                ->orderBy('id')->lockForUpdate()->get();
            $selection = ReservationMergeSelection::resolve($actor, $targetId, $sourceIds, lock: true);

            if (! hash_equals($selection->token(), $token)) {
                throw ValidationException::withMessages(['preview_token' => __('reservations.merge.stale')]);
            }

            $target = $selection->target;
            $changes = app(LiveRecordChanges::class);
            $this->saveDetails($selection, $items, $description);
            foreach ($selection->sources as $source) {
                $this->moveRelations($target, $source);
                $changes->record('reservation', $source->id, $source->getConnection());
                $source->delete();
                foreach (['subject', 'root_subject'] as $relation) {
                    MergeRepointer::morph('activity_log', $relation, null, $target->getMorphClass(), $target->id, $source->id);
                }
            }
            $changes->record('reservation', $target->id, $target->getConnection());

            // The selection also loaded deleted accounts, and those must not be given tasks.
            $target->unsetRelation('users');
            app(ReservationReviewTaskSynchronizer::class)->reconcile($target, false, merged: true);
            app(ReservationTaskSynchronizer::class)->syncAfterMerge($target);

            activity()->performedOn($target)->causedBy($actor)->event('reservations_merged')
                ->withProperties(['sources' => $selection->sources->map->only(['id', 'name'])->all()])
                ->log('reservations_merged');

            DB::afterCommit(function () use ($target, $selection): void {
                $target->fresh()?->searchable();
                $selection->sources->each->unsearchable();
            });
        }, attempts: 3));
    }

    /** @param Collection<int, ReservationResource> $items */
    private function saveDetails(ReservationMergeSelection $selection, Collection $items, ?string $description): void
    {
        $periods = collect([$selection->target, ...$selection->sources])->flatMap(function (Reservation $record) use ($items) {
            $recordItems = $items->where('reservation_id', $record->id);

            return $recordItems->isEmpty()
                ? [['start' => $record->start_time, 'end' => $record->end_time]]
                : $recordItems->map(fn (ReservationResource $item) => [
                    'start' => $item->start_time ?? $record->start_time,
                    'end' => $item->end_time ?? $record->end_time,
                ]);
        });

        $selection->target->update([
            'description' => $description,
            'start_time' => $periods->min('start'),
            'end_time' => $periods->max('end'),
        ]);
    }

    private function moveRelations(Reservation $target, Reservation $source): void
    {
        DB::table('reservation_resource')->where('reservation_id', $source->id)
            ->update(['reservation_id' => $target->id, 'updated_at' => DB::raw('updated_at')]);

        $target->users()->syncWithoutDetaching($source->users->modelKeys());

        foreach ([
            ['comments', 'commentable'],
            ['tasks', 'taskable'],
        ] as [$table, $relation]) {
            MergeRepointer::morph($table, $relation, null, $target->getMorphClass(), $target->id, $source->id);
        }

        DB::table('reservation_merge_redirects')->where('target_reservation_id', $source->id)
            ->update(['target_reservation_id' => $target->id]);
        DB::table('reservation_merge_redirects')->insert([
            'source_reservation_id' => $source->id,
            'target_reservation_id' => $target->id,
        ]);
    }
}
