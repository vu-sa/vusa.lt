<?php

namespace App\Services\Institutions;

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Support\Dutiables\DutyAssignmentActor;
use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Validation\ValidationException;

class InstitutionDeactivationService
{
    /** @return Builder<Dutiable> */
    public function affectedTerms(Institution $institution): Builder
    {
        $ownTerms = Dutiable::query()->whereIn('duty_id', Duty::withTrashed()
            ->where('institution_id', $institution->id)->select('id'));

        return Dutiable::query()
            ->where('dutiable_type', MorphMap::alias(User::class))
            ->notEnded()
            ->where(fn ($query) => $query
                ->whereIn('id', (clone $ownTerms)->select('id'))
                ->orWhereIn('via_dutiable_id', $ownTerms->select('id')));
    }

    public function lockForArchive(Institution $institution): void
    {
        $duties = Duty::withTrashed()->where('institution_id', $institution->id)
            ->orWhereIn('id', $this->affectedTerms($institution)->select('duty_id'))
            ->orWhereHas('exOfficioTargetDuties', fn ($query) => $query->where($query->qualifyColumn('institution_id'), $institution->id))
            ->get();

        app(DutyAssignmentService::class)->lockDuties($duties, [$institution->id]);
        $institution->refreshForUpdate();
    }

    /** @return array{endingCount: int, blockers: list<array{duty: string, startDate: string}>, meetingBlockers: list<array{id: string, title: string, startDate: string}>, effectiveEndDate: string} */
    public function summary(Institution $institution): array
    {
        $terms = $this->affectedTerms($institution)->with(['duty' => fn ($query) => $query->withTrashed()])->get()->toBase();

        return [
            'endingCount' => $terms->where('start_date', '<', today())->count(),
            'blockers' => $terms->filter(fn (Dutiable $term) => $term->start_date->gte(today()))
                ->map(fn (Dutiable $term): array => [
                    'duty' => $term->duty?->getTranslation('name', app()->getLocale()) ?? '',
                    'startDate' => $term->start_date->toDateString(),
                ])->values()->all(),
            'meetingBlockers' => $this->upcomingMeetings($institution)->get()->map(fn (Meeting $meeting): array => [
                'id' => $meeting->id,
                'title' => $meeting->title,
                'startDate' => $meeting->start_time->toIso8601String(),
            ])->values()->all(),
            'effectiveEndDate' => today()->subDay()->toDateString(),
        ];
    }

    /** @return BelongsToMany<Meeting, Institution, *, *> */
    private function upcomingMeetings(Institution $institution): BelongsToMany
    {
        return $institution->meetings()->where('start_time', '>=', now());
    }

    /** @return list<string> */
    public function closeTerms(Institution $institution): array
    {
        $terms = $this->affectedTerms($institution)->orderBy('id')->lockForUpdate()->get();
        if ($terms->contains(fn (Dutiable $term) => $term->start_date->gte(today()))) {
            throw ValidationException::withMessages(['archived_at' => __('common.archive.upcoming_terms')]);
        }

        if ($this->upcomingMeetings($institution)->exists()) {
            throw ValidationException::withMessages(['archived_at' => __('common.archive.upcoming_meetings')]);
        }

        // Derived rows close first so synchronous source listeners cannot overwrite their history.
        DutyAssignmentActor::system(fn () => app(DutyAssignmentService::class)->endDateDutiables(
            Dutiable::whereKey($terms->modelKeys())->orderByDesc('via_dutiable_id'),
            today()->subDay(),
            institutionDeactivation: true,
        ));

        return $terms->modelKeys();
    }
}
