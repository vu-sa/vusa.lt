<?php

namespace App\Services\Visak;

use App\Actions\Visak\BuildStatisticsMeetingAnalytics;
use App\Actions\Visak\GetTenantMeetingStatistics;
use App\Enums\InstitutionPeriodState;
use App\Enums\TenantType;
use App\Models\Cadence;
use App\Models\InstitutionType;
use App\Models\Tenant;
use App\Models\User;
use App\Settings\AtstovavimasSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * @phpstan-import-type TypeMeetingRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TenantFormatRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type OutcomeCounts from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TenantOutcomeRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TypeOutcomeRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TimelinessCounts from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TenantTimelinessRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type RequestCounts from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TenantRequestRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type Activity from GetTenantMeetingStatistics
 * @phpstan-import-type InstitutionRow from GetTenantMeetingStatistics
 */
class TenantStatisticsPresenter
{
    /** @return array{cadence_id: string|null, label: string, from: string, to: string} */
    public static function period(?Cadence $cadence, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return [
            'cadence_id' => $cadence?->id,
            'label' => $cadence->label ?? __('visak.statistics.last_12_months'),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ];
    }

    /**
     * @param  Collection<int, int>  $tenantIds
     * @return list<array{id: int, shortname: string, type: TenantType|null}>
     */
    public static function tenantOptions(Collection $tenantIds): array
    {
        $options = [];
        foreach (Tenant::query()->whereIn('id', $tenantIds)->representational()->orderBy('shortname_vu')->get(['id', 'shortname', 'type']) as $tenant) {
            $shortname = __($tenant->shortname);
            $options[] = [
                'id' => $tenant->id,
                'shortname' => is_string($shortname) ? $shortname : $tenant->shortname,
                'type' => $tenant->type,
            ];
        }

        return $options;
    }

    /**
     * @param  array<int, string>  $columns
     * @return list<array{id: int, title: string, short_name: string|null, per_body: bool}>
     */
    public static function typeOptions(array $columns): array
    {
        $perBodyTypeIds = app(AtstovavimasSettings::class)->per_body_type_ids;
        $shortNames = $columns === []
            ? collect()
            : InstitutionType::query()->whereKey(array_keys($columns))->get(['id', 'short_name'])->keyBy('id');
        $locale = app()->getLocale();
        $options = [];
        foreach ($columns as $id => $title) {
            $rawShort = $shortNames->get($id)?->getTranslation('short_name', $locale);
            $shortName = is_string($rawShort) && trim($rawShort) !== '' ? trim($rawShort) : null;
            $options[] = [
                'id' => $id,
                'title' => $title,
                'short_name' => $shortName,
                'per_body' => in_array($id, $perBodyTypeIds, true),
            ];
        }

        return $options;
    }

    /** @return list<array{id: string, label: string, start_date: string, end_date: string}> */
    public static function cadenceOptions(): array
    {
        return Cadence::query()->globalLadder()->latest('start_date')->get()
            ->map(fn (Cadence $cadence): array => [
                'id' => $cadence->id,
                'label' => $cadence->label,
                'start_date' => $cadence->start_date->toDateString(),
                'end_date' => $cadence->end_date->toDateString(),
            ])->all();
    }

    /**
     * @param  list<int>  $tenantIds
     * @param  list<int>  $typeIds
     * @return array{
     *     period: array{cadence_id: string|null, label: string, from: string, to: string},
     *     is_current_period: bool,
     *     types: list<array{id: int, title: string, short_name: string|null, per_body: bool}>,
     *     tenants: list<array{
     *         id: int, shortname: string, meetings_count: int,
     *         cells: list<array{type_id: int, state: InstitutionPeriodState, meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int, duties_total: int, duties_vacant: int}>,
     *         representatives: Activity,
     *         duties_total: int, duties_vacant: int,
     *         institutions: list<InstitutionRow>
     *     }>,
     *     totals: array{meetings_count: int, joint_meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int,
     *         duties_total: int, duties_vacant: int,
     *         representatives: Activity},
     *     meetings_by_type: list<TypeMeetingRow>,
     *     formats_by_tenant: list<TenantFormatRow>,
     *     outcomes: array{totals: OutcomeCounts, by_tenant: list<TenantOutcomeRow>, by_type: list<TypeOutcomeRow>},
     *     timeliness: array{totals: TimelinessCounts, by_tenant: list<TenantTimelinessRow>},
     *     activity_requests: array{totals: RequestCounts, by_tenant: list<TenantRequestRow>}
     * }
     */
    public static function page(User $actor, array $tenantIds, ?Cadence $cadence, CarbonImmutable $from, CarbonImmutable $to, array $typeIds = []): array
    {
        $statistics = GetTenantMeetingStatistics::execute($actor, $tenantIds, $from, $to, $typeIds);

        $tenants = [];
        foreach ($statistics['tenants'] as $tenant) {
            $tenants[] = [
                'id' => $tenant['id'],
                'shortname' => $tenant['shortname'],
                'meetings_count' => $tenant['meetings_count'],
                'cells' => self::cells($tenant['cells']),
                'representatives' => $tenant['representatives'],
                'duties_total' => $tenant['duties_total'],
                'duties_vacant' => $tenant['duties_vacant'],
                'institutions' => $tenant['institutions'],
            ];
        }

        $totals = $statistics['totals'];

        return [
            'period' => self::period($cadence, $from, $to),
            'is_current_period' => $statistics['is_current_period'],
            'types' => self::typeOptions($statistics['types']),
            'tenants' => $tenants,
            'totals' => [
                'meetings_count' => $totals['meetings_count'],
                'joint_meetings_count' => $totals['joint_meetings_count'],
                'institutions_total' => $totals['institutions_total'],
                'met' => $totals['met'],
                'declared_none' => $totals['declared_none'],
                'no_info' => $totals['no_info'],
                'duties_total' => $totals['duties_total'],
                'duties_vacant' => $totals['duties_vacant'],
                'representatives' => $totals['representatives'],
            ],
            'meetings_by_type' => $statistics['meetings_by_type'],
            'formats_by_tenant' => $statistics['formats_by_tenant'],
            'outcomes' => $statistics['outcomes'],
            'timeliness' => $statistics['timeliness'],
            'activity_requests' => $statistics['activity_requests'],
        ];
    }

    /**
     * @param  array<int, array{state: InstitutionPeriodState, meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int, duties_total: int, duties_vacant: int}>  $counts
     * @return list<array{type_id: int, state: InstitutionPeriodState, meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int, duties_total: int, duties_vacant: int}>
     */
    private static function cells(array $counts): array
    {
        $cells = [];
        foreach ($counts as $typeId => $cell) {
            $cells[] = [
                'type_id' => $typeId,
                'state' => $cell['state'],
                'meetings_count' => $cell['meetings_count'],
                'institutions_total' => $cell['institutions_total'],
                'met' => $cell['met'],
                'declared_none' => $cell['declared_none'],
                'no_info' => $cell['no_info'],
                'duties_total' => $cell['duties_total'],
                'duties_vacant' => $cell['duties_vacant'],
            ];
        }

        return $cells;
    }
}
