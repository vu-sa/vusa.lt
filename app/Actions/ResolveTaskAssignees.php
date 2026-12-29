<?php

namespace App\Actions;

use App\Actions\Cadences\ResolveCadenceForInstitution;
use App\Enums\ResponsibilityPurpose;
use App\Models\Cadence;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Who carries a task for an institution: its nominated secretaries, or — when
 * nobody is nominated for the relevant term — the members who were genuinely active
 * on the relevant date (O22).
 *
 * Nominating secretaries is what keeps a sitting of a 46-seat body from landing in
 * 46 inboxes, so this is a replacement, not a union. Notification audiences (meeting
 * reminders, meeting-created) merge the two instead; only task assignment narrows.
 */
class ResolveTaskAssignees
{
    /**
     * @return Collection<int, User>
     */
    public static function forMeeting(Meeting $meeting): Collection
    {
        return self::forMeetings(new EloquentCollection([$meeting]))[$meeting->id];
    }

    /**
     * @param  EloquentCollection<int, Meeting>  $meetings
     * @return Collection<string, Collection<int, User>>
     */
    public static function forMeetings(EloquentCollection $meetings): Collection
    {
        $meetings->loadMissing('institutions');
        $institutionIds = $meetings->toBase()
            ->flatMap(fn (Meeting $meeting) => $meeting->institutions->map(fn (Institution $institution): string => $institution->id))
            ->unique()->values();
        $cadences = ResolveCadenceForInstitution::candidatesFor($institutionIds);
        /** @var Collection<string, Collection<string, Collection<int, InstitutionSecretary>>> $nominations */
        $nominations = InstitutionSecretary::query()->whereIn('institution_id', $institutionIds)
            ->with('user')->get()->groupBy(['institution_id', 'cadence_id']);

        /** @var Collection<string, Collection<int, User>> $rosters */
        $rosters = $meetings->toBase()->mapWithKeys(function (Meeting $meeting) use ($cadences, $nominations): array {
            $secretaries = $meeting->institutions->toBase()->flatMap(function (Institution $institution) use ($cadences, $nominations, $meeting): Collection {
                $cadence = $cadences[$institution->id]->last(fn (Cadence $cadence) => $cadence->contains($meeting->start_time));

                $assignments = $cadence === null ? null : $nominations->get($institution->id)?->get($cadence->id);

                return $assignments?->map(fn (InstitutionSecretary $nomination) => $nomination->user) ?? collect();
            })->whereInstanceOf(User::class);

            return [$meeting->id => $secretaries->unique('id')->values()];
        });

        $unstaffed = $meetings->filter(fn (Meeting $meeting) => $rosters[$meeting->id]->isEmpty());
        if ($unstaffed->isEmpty()) {
            return $rosters;
        }

        $ids = $unstaffed->flatMap(fn (Meeting $meeting) => $meeting->institutions->modelKeys())->unique();
        /** @var Collection<string, Collection<int, Dutiable>> $terms */
        $terms = Dutiable::query()->where('dutiable_type', MorphMap::alias(User::class))
            ->whereHas('duty', fn ($query) => $query->whereIn('institution_id', $ids)
                ->holdingPurpose(ResponsibilityPurpose::StudentRepresentation))
            ->overlapping($unstaffed->min('start_time')->toDateString(), $unstaffed->max('start_time')->toDateString())
            ->with(['user', 'duty'])->get()->groupBy(fn (Dutiable $term) => $term->duty->institution_id);

        foreach ($unstaffed as $meeting) {
            $day = $meeting->start_time->toDateString();
            $rosters[$meeting->id] = $meeting->institutions->toBase()->flatMap(fn (Institution $institution) => $terms->get($institution->id, collect())
                ->filter(fn (Dutiable $term) => $term->start_date->toDateString() <= $day
                    && ($term->end_date === null || $term->end_date->toDateString() >= $day))
                ->map(fn (Dutiable $term) => $term->user))->whereInstanceOf(User::class)->unique('id')->values();
        }

        return $rosters;
    }

    /**
     * @return Collection<int, User>
     */
    public static function forInstitution(Institution $institution, ?Carbon $date = null): Collection
    {
        return self::forInstitutions(collect([$institution->id]), $date)[$institution->id];
    }

    /**
     * @param  Collection<int, string>  $ids
     * @return Collection<string, Collection<int, User>>
     */
    public static function forInstitutions(Collection $ids, ?Carbon $date = null): Collection
    {
        $rosters = GetInstitutionSecretaries::forInstitutions($ids, $date);
        $unstaffed = $rosters->filter(fn (Collection $users): bool => $users->isEmpty())->keys();

        if ($unstaffed->isEmpty()) {
            return $rosters;
        }

        $representatives = Dutiable::query()->where('dutiable_type', MorphMap::alias(User::class))
            ->whereHas('duty', fn ($query) => $query->whereIn('institution_id', $unstaffed)
                ->holdingPurpose(ResponsibilityPurpose::StudentRepresentation))
            ->activeOn($date?->toDateString())
            ->with(['user', 'duty'])->get()->groupBy(fn (Dutiable $term) => $term->duty->institution_id)
            ->map(fn (Collection $terms): Collection => $terms->pluck('user')->whereInstanceOf(User::class)->unique('id')->values());

        return $rosters->replace($representatives);
    }
}
