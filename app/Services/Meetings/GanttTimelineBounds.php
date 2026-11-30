<?php

namespace App\Services\Meetings;

use App\Models\Cadence;
use App\Models\Meeting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class GanttTimelineBounds
{
    public const string CACHE_KEY = 'visak:gantt:timeline-bounds:v1';

    private const int CACHE_TTL_SECONDS = 86400;

    private const int EDGE_PADDING_MONTHS = 2;

    /**
     * Global date bounds for the meetings Gantt, combining cadences and recorded meetings
     * with a one-year window around today for scheduling upcoming sittings.
     *
     * @return array{min: string, max: string}
     */
    public static function resolve(): array
    {
        $extremes = self::cachedExtremes();
        $today = today();

        $defaultMin = $today->copy()->subYear()->startOfMonth();
        $defaultMax = $today->copy()->addYear()->endOfMonth();

        $min = $defaultMin;
        if ($extremes['min'] !== null) {
            $paddedMin = Carbon::parse($extremes['min'])->subMonthsNoOverflow(self::EDGE_PADDING_MONTHS)->startOfMonth();
            if ($paddedMin->lessThan($min)) {
                $min = $paddedMin;
            }
        }

        $max = $defaultMax;
        if ($extremes['max'] !== null) {
            $paddedMax = Carbon::parse($extremes['max'])->addMonthsNoOverflow(self::EDGE_PADDING_MONTHS)->endOfMonth();
            if ($paddedMax->greaterThan($max)) {
                $max = $paddedMax;
            }
        }

        return [
            'min' => $min->toDateString(),
            'max' => $max->toDateString(),
        ];
    }

    public static function forget(): void
    {
        // Clear both immediately (for uncommitted test transactions) and after commit (against concurrent reads).
        Cache::forget(self::CACHE_KEY);
        DB::afterCommit(static function (): void {
            Cache::forget(self::CACHE_KEY);
        });
    }

    /**
     * @return array{min: string|null, max: string|null}
     */
    private static function cachedExtremes(): array
    {
        /** @var array{min: string|null, max: string|null} */
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, static function (): array {
            $cadences = Cadence::query()
                ->selectRaw('MIN(start_date) as min_date, MAX(end_date) as max_date')
                ->first();

            $meetings = Meeting::query()
                ->selectRaw('MIN(start_time) as min_date, MAX(start_time) as max_date')
                ->first();

            $minDates = array_values(array_filter([
                $cadences?->min_date !== null ? Carbon::parse((string) $cadences->min_date)->toDateString() : null,
                $meetings?->min_date !== null ? Carbon::parse((string) $meetings->min_date)->toDateString() : null,
            ]));

            $maxDates = array_values(array_filter([
                $cadences?->max_date !== null ? Carbon::parse((string) $cadences->max_date)->toDateString() : null,
                $meetings?->max_date !== null ? Carbon::parse((string) $meetings->max_date)->toDateString() : null,
            ]));

            return [
                'min' => $minDates !== [] ? min($minDates) : null,
                'max' => $maxDates !== [] ? max($maxDates) : null,
            ];
        });
    }
}
