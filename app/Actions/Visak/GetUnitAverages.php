<?php

namespace App\Actions\Visak;

use App\Enums\TenantType;
use App\Models\Cadence;
use App\Models\Tenant;
use App\Services\RepStatisticsCache;
use Carbon\CarbonImmutable;

/** @phpstan-import-type Rates from CalculateStatisticsRates */
class GetUnitAverages
{
    /**
     * @param  list<int>  $typeIds
     * @return array{units: int, rates: Rates}
     */
    public static function execute(?Cadence $cadence, CarbonImmutable $from, CarbonImmutable $to, array $typeIds): array
    {
        $columns = GetTenantMeetingStatistics::typeColumns();
        $typeIds = GetTenantMeetingStatistics::selectedTypeIds($columns, $typeIds);
        if (count($typeIds) === count($columns)) {
            $typeIds = [];
        }

        if (count($typeIds) > 1 || ! self::isOfferedPeriod($cadence, $from, $to)) {
            return [
                'units' => Tenant::query()->where('type', TenantType::Padalinys->value)->count(),
                'rates' => CalculateStatisticsRates::EMPTY_RATES,
            ];
        }

        $scope = implode(':', ['unit-averages:v2', $from->toDateString(), $to->toDateString(), implode(',', $typeIds)]);

        return RepStatisticsCache::remember($scope, function () use ($from, $to, $typeIds, $columns): array {
            $tenantIds = Tenant::query()->where('type', TenantType::Padalinys->value)->pluck('id')->all();

            return [
                'units' => count($tenantIds),
                'rates' => GetTenantMeetingStatistics::pooledRates($tenantIds, $from, $to, $typeIds, $columns),
            ];
        }, tenantIds: null, localized: false);
    }

    private static function isOfferedPeriod(?Cadence $cadence, CarbonImmutable $from, CarbonImmutable $to): bool
    {
        if ($cadence === null || $from->gt($to)) {
            return false;
        }

        $timezone = 'Europe/Vilnius';
        $today = CarbonImmutable::today($timezone);
        $start = CarbonImmutable::parse($cadence->start_date->toDateString(), $timezone);
        $end = CarbonImmutable::parse($cadence->end_date->toDateString(), $timezone)->min($today);
        $springStart = $start->setDate($start->year + 1, 2, 1);
        $autumnEnd = $springStart->subDay()->min($end);

        return match (true) {
            $from->eq($start) => $to->eq($end) || $to->eq($autumnEnd),
            $from->eq($springStart) => $to->eq($end),
            default => false,
        };
    }
}
