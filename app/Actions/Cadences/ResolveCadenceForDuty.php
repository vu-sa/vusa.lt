<?php

namespace App\Actions\Cadences;

use App\Models\Cadence;
use App\Models\Duty;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ResolveCadenceForDuty
{
    public static function execute(Duty $duty, ?Carbon $reference = null): ?Cadence
    {
        return self::forDuties(collect([$duty]), $reference)[$duty->id] ?? null;
    }

    /**
     * Resolve the current or closest cadence in batch.
     *
     * @param  Collection<int, Duty>  $duties
     * @return array<string, Cadence|null> keyed by duty id
     */
    public static function forDuties(Collection $duties, ?Carbon $reference = null): array
    {
        $reference ??= Carbon::today();

        return collect(self::applicableForDuties($duties))
            ->map(fn (Collection $candidates) => self::pick($candidates, $reference))
            ->all();
    }

    /**
     * Every term a duty runs on, oldest first.
     *
     * @return Collection<int, Cadence>
     */
    public static function applicableFor(Duty $duty): Collection
    {
        return self::applicableForDuties(collect([$duty]))[$duty->id] ?? collect();
    }

    /**
     * @param  Collection<int, Duty>  $duties
     * @return array<string, Collection<int, Cadence>> keyed by duty id
     */
    public static function applicableForDuties(Collection $duties): array
    {
        return ResolveCadenceWindows::forRecords($duties)->all();
    }

    /**
     * The term containing the reference date, else the next upcoming, else the latest past.
     *
     * @param  Collection<int, Cadence>  $candidates
     */
    public static function pick(Collection $candidates, Carbon $reference): ?Cadence
    {
        if ($candidates->isEmpty()) {
            return null;
        }

        return $candidates->last(fn (Cadence $cadence) => $cadence->contains($reference))
            ?? $candidates->first(fn (Cadence $cadence) => $cadence->start_date->greaterThan($reference))
            ?? $candidates->last();
    }
}
