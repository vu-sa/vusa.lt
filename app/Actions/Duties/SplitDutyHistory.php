<?php

namespace App\Actions\Duties;

use App\Actions\Dutiables\ReconcileExOfficioSeats;
use App\Actions\ProjectDutyResponsibilities;
use App\Models\Comment;
use App\Models\Duty;
use App\Models\DutyName;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\Pivots\DutySuccession;
use App\Models\ResponsibilityExemption;
use App\Models\ResponsibilityGrant;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Support\Archive\ArchiveLock;
use App\Support\Dutiables\DutyAssignmentActor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Enums\ActivityEvent;

/**
 * Leaves a reorganised duty's past with the institution where it happened, as an archived duty.
 * The current duty keeps its id, so access, lists and quotas stay as they are.
 */
final class SplitDutyHistory
{
    public function __construct(private readonly DutyAssignmentService $assignments) {}

    public function execute(Duty $duty, Institution $previous, CarbonImmutable $effectiveOn, User $actor): Duty
    {
        $day = $effectiveOn->toDateString();

        return DB::transaction(fn (): Duty => ReconcileExOfficioSeats::paused(function () use ($duty, $previous, $day, $actor): Duty {
            $previous = $this->assignments->lockDuties(collect([$duty]), [$previous->id])->get($previous->id);
            $duty->refreshForUpdate();
            ArchiveLock::authorize($duty);
            $this->ensurePossible($duty, $previous, $day);

            $historic = $this->createHistoricDuty($duty, $previous, $day);
            // Authorized as a whole; the past terms are not new assignments.
            DutyAssignmentActor::system(fn () => $this->divideTerms($duty, $historic, $day));
            $this->moveSuccessions($duty, $historic, $day);
            $historic->forceFill(['archived_at' => now()])->save();

            $this->log($duty, $historic, $day, $actor);
            $this->reindexAfterCommit($duty, $historic, $day);

            return $historic;
        }));
    }

    private function ensurePossible(Duty $duty, ?Institution $previous, string $day): void
    {
        if ($previous === null || $previous->id === $duty->institution_id) {
            throw ValidationException::withMessages(['previous_institution_id' => __('dutiables.split.other_institution')]);
        }

        if ($previous->trashed() || $previous->isArchived()) {
            throw ValidationException::withMessages(['previous_institution_id' => __('dutiables.split.closed_institution')]);
        }

        if ($day > today()->toDateString()) {
            throw ValidationException::withMessages(['effective_on' => __('dutiables.split.future')]);
        }

        if ($duty->dutiables()->whereDate('start_date', '<', $day)->doesntExist()) {
            throw ValidationException::withMessages(['effective_on' => __('dutiables.split.nothing_before')]);
        }

        $spansWithSeat = $duty->dutiables()->activeOn($day)->whereDate('start_date', '<', $day)
            ->where(fn ($query) => $query->whereNotNull('via_dutiable_id')->orWhereHas('derivedDutiables'))->exists();

        if ($spansWithSeat) {
            throw ValidationException::withMessages(['effective_on' => __('dutiables.split.ex_officio')]);
        }
    }

    private function createHistoricDuty(Duty $duty, Institution $previous, string $day): Duty
    {
        $lastDay = CarbonImmutable::parse($day)->subDay()->toDateString();
        $formerNames = $duty->formerNames()->get();
        $nameThen = $formerNames->sortBy(fn (DutyName $former) => $former->used_until->toDateString())
            ->first(fn (DutyName $former) => $former->used_until->toDateString() >= $lastDay);

        $historic = new Duty;
        $historic->setTranslations('name', ($nameThen ?? $duty)->getTranslations('name'));
        $historic->setTranslations('description', $duty->getTranslations('description'));
        $historic->institution_id = $previous->id;
        $historic->contacts_grouping = $duty->contacts_grouping;
        $historic->places_to_occupy = $duty->places_to_occupy;
        $historic->save();

        foreach ($formerNames as $former) {
            $usedUntil = $former->used_until->toDateString();

            if ($usedUntil < $lastDay) {
                $former->update(['duty_id' => $historic->id]);
            } elseif ($usedUntil === $lastDay) {
                $former->delete();
            }
        }

        $duty->unsetRelation('formerNames');

        // Past meetings find their representatives through these.
        $historic->types()->attach($duty->types()->withTrashed()->pluck('duty_types.id')->all());
        $duty->responsibilityExemptions()->get()
            ->each(fn (ResponsibilityExemption $exemption) => $historic->responsibilityExemptions()->create(['role_id' => $exemption->role_id]));
        $duty->responsibilityGrants()->get()
            ->each(fn (ResponsibilityGrant $grant) => $historic->responsibilityGrants()->create($grant->only(['role_id', 'scope_type', 'scope_id'])));
        ProjectDutyResponsibilities::forDuties([$historic->id]);

        return $historic;
    }

    private function divideTerms(Duty $duty, Duty $historic, string $day): void
    {
        $terms = $duty->dutiables()->whereDate('start_date', '<', $day)->orderBy('id')->lockForUpdate()->get();

        foreach ($terms as $term) {
            if ($term->end_date !== null && $term->end_date->toDateString() < $day) {
                $term->update(['duty_id' => $historic->id]);
            } else {
                $this->splitTerm($term, $historic, $day);
            }
        }
    }

    private function splitTerm(Dutiable $term, Duty $historic, string $day): void
    {
        $past = $term->replicate(['ended_by_institution_deactivation']);
        $past->forceFill([
            'duty_id' => $historic->id,
            'end_date' => CarbonImmutable::parse($day)->subDay()->toDateString(),
        ])->save();
        $past->setStudyPrograms($term->studyPrograms()->pluck('study_programs.id')->all());

        $photo = $term->getFirstMedia('photo');
        if ($photo !== null) {
            $photo->copy($past, 'photo');
            $past->refreshImageCache('photo');
        }

        Comment::query()->where('author_dutiable_id', $term->id)->whereDate('created_at', '<', $day)
            ->toBase()->update(['author_dutiable_id' => $past->id]);

        $term->update(['start_date' => $day]);
    }

    private function moveSuccessions(Duty $duty, Duty $historic, string $day): void
    {
        foreach (['successor_id', 'predecessor_id'] as $side) {
            DutySuccession::query()->where($side, $duty->id)->whereDate('effective_on', '<', $day)
                ->toBase()->update([$side => $historic->id]);
        }

        $duty->predecessors()->attach($historic->id, ['effective_on' => $day]);
    }

    private function log(Duty $duty, Duty $historic, string $day, User $actor): void
    {
        foreach ([$duty, $historic] as $subject) {
            activity()->performedOn($subject)->causedBy($actor)->event(ActivityEvent::Updated)
                ->withProperties(['effective_on' => $day, 'current_duty_id' => $duty->id, 'historic_duty_id' => $historic->id])
                ->log('duty_history_split');
        }
    }

    private function reindexAfterCommit(Duty $duty, Duty $historic, string $day): void
    {
        DB::afterCommit(function () use ($duty, $historic, $day): void {
            $duty->fresh()?->searchable();
            $historic->fresh()?->searchable();
            Meeting::query()
                ->whereHas('institutions', fn ($query) => $query->whereKey([$duty->institution_id, $historic->institution_id]))
                ->whereDate('start_time', '<', $day)
                ->chunkById(200, fn ($meetings) => $meetings->searchable());
        });
    }
}
