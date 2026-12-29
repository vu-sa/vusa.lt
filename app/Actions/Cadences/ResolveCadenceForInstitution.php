<?php

namespace App\Actions\Cadences;

use App\Models\Cadence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Secretary nominations apply only during the resolved window. */
class ResolveCadenceForInstitution
{
    public static function execute(string $institutionId, ?Carbon $date = null): ?Cadence
    {
        return self::forInstitutions(collect([$institutionId]), $date)[$institutionId] ?? null;
    }

    /**
     * Resolve by containment in batch.
     *
     * @param  Collection<int, string>  $institutionIds
     * @return array<string, Cadence|null> keyed by institution id
     */
    public static function forInstitutions(Collection $institutionIds, ?Carbon $date = null): array
    {
        $date ??= Carbon::today();

        return self::candidatesFor($institutionIds)
            ->map(fn (Collection $candidates) => $candidates->last(fn (Cadence $cadence) => $cadence->contains($date)))
            ->all();
    }

    /**
     * @param  Collection<int, string>  $institutionIds
     * @return Collection<string, Collection<int, Cadence>>
     */
    public static function candidatesFor(Collection $institutionIds): Collection
    {
        return ResolveCadenceWindows::forInstitutions($institutionIds);
    }
}
