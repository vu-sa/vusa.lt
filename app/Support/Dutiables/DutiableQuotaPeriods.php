<?php

namespace App\Support\Dutiables;

use App\Models\Pivots\Dutiable;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * @phpstan-import-type Period from DutiablePeriods
 *
 * @phpstan-type Seat array{user_id: string, start_date: string, end_date: string|null, ex_officio: bool}
 */
class DutiableQuotaPeriods
{
    /** @return Seat */
    public static function seat(Dutiable $row): array
    {
        return [
            'user_id' => $row->dutiable_id,
            ...DutiablePeriods::dates($row),
            'ex_officio' => $row->via_dutiable_id !== null,
        ];
    }

    /** @return Period */
    public static function dates(string $startDate, ?string $endDate): array
    {
        return [
            'start_date' => Carbon::parse($startDate)->toDateString(),
            'end_date' => $endDate === null ? null : Carbon::parse($endDate)->toDateString(),
        ];
    }

    public static function removalLastDay(DateTimeInterface|string|null $endDate): string
    {
        return Carbon::parse($endDate ?? today()->subDay())->toDateString();
    }

    /**
     * @param  Period  $before
     * @param  Period  $after
     * @return list<Period>
     */
    public static function addedDays(array $before, array $after): array
    {
        $added = [];
        if ($after['start_date'] < $before['start_date']) {
            $added[] = [
                'start_date' => $after['start_date'],
                'end_date' => min(
                    $after['end_date'] ?? '9999-12-31',
                    Carbon::parse($before['start_date'])->subDay()->toDateString(),
                ),
            ];
        }
        if ($before['end_date'] !== null && ($after['end_date'] === null || $after['end_date'] > $before['end_date'])) {
            $added[] = [
                'start_date' => max($after['start_date'], Carbon::parse($before['end_date'])->addDay()->toDateString()),
                'end_date' => $after['end_date'],
            ];
        }

        return $added;
    }

    /**
     * @param  list<Seat>  $seats
     * @param  list<Period>  $windows
     */
    public static function peak(array $seats, array $windows): int
    {
        $today = today()->toDateString();
        $starts = array_unique([$today, ...array_column($seats, 'start_date'), ...array_column($windows, 'start_date')]);
        $peak = 0;

        // Occupancy can only rise at the start of a seat or a checked window.
        foreach ($starts as $day) {
            if ($day < $today || ! array_any($windows, fn (array $window): bool => self::covers($window, $day))) {
                continue;
            }

            $people = [];
            foreach ($seats as $seat) {
                if (self::covers($seat, $day)) {
                    $people[strtolower($seat['user_id'])] = true;
                }
            }
            $peak = max($peak, count($people));
        }

        return $peak;
    }

    /** @param Period $period */
    private static function covers(array $period, string $day): bool
    {
        return $period['start_date'] <= $day && ($period['end_date'] === null || $period['end_date'] >= $day);
    }
}
