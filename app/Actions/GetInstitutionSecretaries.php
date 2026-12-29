<?php

namespace App\Actions;

use App\Actions\Cadences\ResolveCadenceForInstitution;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The people nominated to look after an institution on a given date (O22).
 *
 * Nominations hang off a term, so a date outside every cadence resolves to nobody —
 * which is what makes historical meetings fall back to the members who were actually
 * active then, rather than to today's roster.
 */
class GetInstitutionSecretaries
{
    /**
     * @return Collection<int, User>
     */
    public static function execute(Institution $institution, ?Carbon $date = null): Collection
    {
        return self::forInstitutions(collect([$institution->id]), $date)[$institution->id];
    }

    /**
     * @param  Collection<int, string>  $ids
     * @return Collection<string, Collection<int, User>>
     */
    public static function forInstitutions(Collection $ids, ?Carbon $date = null): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        $cadences = ResolveCadenceForInstitution::forInstitutions($ids, $date);

        $nominations = InstitutionSecretary::query()->whereIn('institution_id', $ids)
            ->whereIn('cadence_id', collect($cadences)->filter()->pluck('id'))
            ->with('user')->get()->groupBy('institution_id');

        return $ids->unique()->mapWithKeys(fn (string $id): array => [
            $id => $nominations->get($id, collect())
                ->where('cadence_id', $cadences[$id]?->id)->pluck('user')->whereInstanceOf(User::class)->values(),
        ]);
    }

    /**
     * Secretaries of every institution the meeting belongs to, resolved at the
     * meeting's own date.
     *
     * @return Collection<int, User>
     */
    public static function forMeeting(Meeting $meeting): Collection
    {
        $meeting->loadMissing('institutions');

        return self::forInstitutions($meeting->institutions->pluck('id'), $meeting->start_time)
            ->collapse()->unique('id')->values();
    }
}
