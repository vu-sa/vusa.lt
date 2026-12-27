<?php

namespace App\Actions\Meetings;

use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Services\MeetingCompletionService;
use App\Services\Typesense\MeetingSearchLock;
use App\Tasks\Subscribers\MeetingTaskSubscriber;
use Illuminate\Support\Facades\DB;

final class ConfirmAgendaItems
{
    /**
     * @param  list<string>  $itemIds
     * @param  bool  $passWithoutTemplate  Bulk confirming never passes on ordinary items.
     */
    public static function execute(Meeting $meeting, array $itemIds, User $actor, bool $passWithoutTemplate = false): int
    {
        $confirmed = app(MeetingSearchLock::class)->run($meeting->id, fn () => DB::transaction(function () use ($meeting, $itemIds, $actor, $passWithoutTemplate): array {
            $items = $meeting->agendaItems()->whereKey($itemIds)->reorder('id')->lockForUpdate()->with('votes')->get();
            Meeting::query()->lockForUpdate()->findOrFail($meeting->id, ['id']);
            $completion = app(MeetingCompletionService::class);
            $requiresStudentPerspective = $meeting->requiresStudentPerspective();
            $confirmed = [];
            $confirmedAt = now();

            AgendaItem::withoutTouching(function () use ($items, $completion, $requiresStudentPerspective, $actor, $confirmedAt, $passWithoutTemplate, &$confirmed): void {
                foreach ($items as $item) {
                    $awaits = $completion->itemAwaitsConfirmation($item, $requiresStudentPerspective)
                        || ($passWithoutTemplate && $item->template === null && $item->confirmed_at === null
                            && $completion->itemIsFilled($item, $requiresStudentPerspective));
                    if ($awaits
                        && $item->update(['confirmed_at' => $confirmedAt, 'confirmed_by' => $actor->id])) {
                        $confirmed[] = $item->id;
                    }
                }
            });

            return $confirmed;
        }));

        if ($confirmed !== []) {
            DB::afterCommit(function () use ($meeting, $confirmed, $actor): void {
                app(MeetingTaskSubscriber::class)->refreshAgendaProgress($meeting);
                app(NotifyWaitingAgendaItems::class)->execute($confirmed, $actor);
            });
        }

        return count($confirmed);
    }

    public static function reopen(AgendaItem $item): void
    {
        app(MeetingSearchLock::class)->run($item->meeting_id, fn () => DB::transaction(function () use ($item): void {
            $current = AgendaItem::query()->lockForUpdate()->findOrFail($item->id);
            $current->meeting()->lockForUpdate()->firstOrFail(['id']);
            $current->clearConfirmation();
        }));
    }
}
