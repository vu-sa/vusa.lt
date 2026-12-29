<?php

namespace App\Support\Dutiables;

use App\Models\Cadence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class ServedCadences
{
    public const int MINIMUM_SERVED_DAYS = 90;

    /** @return Collection<int, Cadence> */
    public static function forTerm(Collection $cadences, string $startDate, ?string $endDate, string $today): Collection
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate ?? $today);
        $overlap = CadenceMatcher::overlapping($cadences, $start, $end)->filter(fn () => $start->lte($end));
        $days = fn (Cadence $cadence): int => (int) max($start, $cadence->start_date)
            ->diffInDays(min($end, $cadence->end_date), absolute: true) + 1;

        $served = $overlap->filter(fn (Cadence $cadence) => $days($cadence) >= self::MINIMUM_SERVED_DAYS);

        if ($served->isEmpty() && $overlap->isNotEmpty()) {
            $served = collect([$overlap->sortBy(fn (Cadence $cadence) => [-$days($cadence), -$cadence->start_date->timestamp])->first()]);
        }

        if ($endDate === null && ($current = $cadences->last(fn (Cadence $cadence) => $cadence->contains(Carbon::parse($today)))) !== null) {
            $served = $served->push($current);
        }

        return $served->unique('id')->sortBy('start_date')->values();
    }

    /** @return array<string, int> */
    public static function ordinals(Collection $served): array
    {
        return $served->unique('id')->sortBy(fn (Cadence $cadence) => [$cadence->getRawOriginal('start_date') ?? $cadence->start_date->toDateString(), $cadence->id])
            ->values()->mapWithKeys(fn (Cadence $cadence, int $index) => [$cadence->id => $index + 1])->all();
    }
}
