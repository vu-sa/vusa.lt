<?php

namespace App\Actions\Visak;

use App\Models\Cadence;
use App\Models\User;
use Carbon\CarbonImmutable;

class GetPreviousTermStatistics
{
    /**
     * @param  list<int>  $tenantIds
     * @param  list<int>  $typeIds
     * @return array{label: string, rates: array{met: int|null, aligned: int|null, timely: int|null, filled: int|null}, meetings_count: int, units: list<array{tenant_id: int, aligned: int|null, votes: int}>}|null
     */
    public static function execute(User $actor, array $tenantIds, ?Cadence $cadence, CarbonImmutable $from, CarbonImmutable $to, array $typeIds): ?array
    {
        if ($cadence === null || $from->gt($to)) {
            return null;
        }

        $timezone = 'Europe/Vilnius';
        $start = CarbonImmutable::parse($cadence->start_date->toDateString(), $timezone);
        if ($to->lt($start)) {
            return null;
        }

        $previous = Cadence::query()->globalLadder()
            ->whereDate('start_date', '<', $cadence->start_date->toDateString())
            ->latest('start_date')->first();
        if ($previous === null) {
            return null;
        }

        $previousStart = CarbonImmutable::parse($previous->start_date->toDateString(), $timezone);
        $previousEnd = CarbonImmutable::parse($previous->end_date->toDateString(), $timezone);
        $previousFrom = $previousStart->addDays((int) $start->diffInDays($from));
        if ($previousFrom->gt($previousEnd)) {
            return null;
        }

        $previousTo = $to->toDateString() === $cadence->end_date->toDateString()
            ? $previousEnd
            : $previousStart->addDays((int) $start->diffInDays($to))->min($previousEnd);
        $statistics = GetTenantMeetingStatistics::execute(
            $actor,
            $tenantIds,
            $previousFrom,
            $previousTo,
            $typeIds,
            'comparison',
        );

        $rates = CalculateStatisticsRates::execute($statistics);
        $units = [];
        foreach ($statistics['outcomes']['by_tenant'] as $outcomes) {
            $alignment = CalculateStatisticsRates::alignment($outcomes);
            $units[] = [
                'tenant_id' => $outcomes['tenant_id'],
                'aligned' => CalculateStatisticsRates::rate($alignment),
                'votes' => $alignment[1],
            ];
        }

        return [
            'label' => $previous->label,
            'rates' => [
                'met' => $rates['met'],
                'aligned' => $rates['aligned'],
                'timely' => $rates['timely'],
                'filled' => $rates['filled'],
            ],
            'meetings_count' => $statistics['totals']['meetings_count'],
            'units' => $units,
        ];
    }
}
