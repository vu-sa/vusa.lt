<?php

namespace App\Support\Dutiables;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class BaseTermCoverage
{
    /** @param Collection<int, array{start: string, end: string|null}> $periods */
    public static function covers(Collection $periods, string $start, ?string $end, int $tolerance = 0): bool
    {
        $earliest = Carbon::parse($start)->addDays($tolerance)->toDateString();
        $latest = $end === null ? null : Carbon::parse($end)->subDays($tolerance)->toDateString();
        $coveredThrough = null;

        foreach ($periods->sortBy('start') as $period) {
            if ($period['end'] !== null && $period['end'] < $period['start']) {
                continue;
            }

            $adjacent = $coveredThrough !== null
                && $period['start'] <= Carbon::parse($coveredThrough)->addDay()->toDateString();
            if (! $adjacent && $period['start'] > $earliest) {
                return false;
            }

            if ($period['end'] === null) {
                return true;
            }

            $coveredThrough = $adjacent ? max($coveredThrough, $period['end']) : $period['end'];
            if ($latest !== null && $coveredThrough >= $latest) {
                return true;
            }
        }

        return false;
    }
}
