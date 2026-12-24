<?php

namespace App\Actions\Visak;

use App\Enums\InstitutionPeriodState;

/**
 * @phpstan-import-type OutcomeCounts from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type Statistics from GetTenantMeetingStatistics
 * @phpstan-import-type Activity from GetTenantMeetingStatistics
 *
 * @phpstan-type Rates array{met: int|null, aligned: int|null, timely: int|null, filled: int|null, active: int|null}
 */
class CalculateStatisticsRates
{
    public const array EMPTY_RATES = ['met' => null, 'aligned' => null, 'timely' => null, 'filled' => null, 'active' => null];

    private const int MINIMUM_UNITS = 5;

    /**
     * @param  Statistics  $statistics
     * @return Rates
     */
    public static function execute(array $statistics, bool $pooled = false): array
    {
        $totals = self::measurements($statistics['totals'], $statistics['outcomes']['totals'], $statistics['timeliness']['totals']);
        $contributions = $pooled ? self::contributions($statistics) : [];
        $rates = self::EMPTY_RATES;
        foreach ($totals as $key => $measurement) {
            [$units, $largest] = $contributions[$key] ?? [0, 0];
            if ($pooled && ($units < self::MINIMUM_UNITS || 2 * $largest > $measurement[1])) {
                continue;
            }

            $rates[$key] = self::rate($measurement);
        }

        return $rates;
    }

    /**
     * @param  array{met: int, institutions_total: int, duties_total: int, duties_vacant: int, representatives: Activity}  $coverage
     * @param  OutcomeCounts  $outcomes
     * @param  array{within_week: int, total: int}  $timeliness
     * @return array{met: array{int, int}, aligned: array{int, int}, timely: array{int, int}, filled: array{int, int}, active: array{int, int}}
     */
    private static function measurements(array $coverage, array $outcomes, array $timeliness): array
    {
        return [
            'met' => [$coverage['met'], $coverage['institutions_total']],
            'aligned' => self::alignment($outcomes),
            'timely' => [$timeliness['within_week'], $timeliness['total']],
            'filled' => [$coverage['duties_total'] - $coverage['duties_vacant'], $coverage['duties_total']],
            'active' => [$coverage['representatives']['active_last_30_days'], $coverage['representatives']['total']],
        ];
    }

    /**
     * @param  Statistics  $statistics
     * @return array<string, array{int, int}>
     */
    private static function contributions(array $statistics): array
    {
        $outcomes = array_column($statistics['outcomes']['by_tenant'], null, 'tenant_id');
        $timeliness = array_column($statistics['timeliness']['by_tenant'], null, 'tenant_id');
        $contributions = [];
        foreach ($statistics['tenants'] as $tenant) {
            $coverage = $tenant + [
                'institutions_total' => count($tenant['institutions']),
                'met' => count(array_keys(array_column($tenant['institutions'], 'state'), InstitutionPeriodState::Met, true)),
            ];
            $measurements = self::measurements($coverage, $outcomes[$tenant['id']], $timeliness[$tenant['id']]);
            foreach ($measurements as $key => [, $denominator]) {
                [$units, $largest] = $contributions[$key] ?? [0, 0];
                $contributions[$key] = [$units + (int) ($denominator > 0), max($largest, $denominator)];
            }
        }

        return $contributions;
    }

    /**
     * @param  OutcomeCounts  $outcomes
     * @return array{int, int}
     */
    public static function alignment(array $outcomes): array
    {
        return [
            $outcomes['aligned'],
            $outcomes['aligned'] + $outcomes['misaligned'] + $outcomes['mixed'] + $outcomes['neutral'] + $outcomes['unknown'],
        ];
    }

    /** @param array{int, int} $measurement */
    public static function rate(array $measurement): ?int
    {
        [$numerator, $denominator] = $measurement;

        return $denominator > 0 ? (int) round(100 * $numerator / $denominator) : null;
    }
}
