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
 * @phpstan-import-type FormatCounts from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TenantOutcomeRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TypeOutcomeRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TimelinessCounts from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TenantTimelinessRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type RequestCounts from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TenantRequestRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type Totals from GetTenantMeetingStatistics
 * @phpstan-import-type Statistics from GetTenantMeetingStatistics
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
     * @param  Statistics  $statistics
     * @return array{
     *     types: list<array{id: int, title: string, short_name: string|null, per_body: bool}>,
     *     totals: Totals,
     *     tenants: list<array{id: int, shortname: string, meetings_count: int,
     *         cells: list<array{type_id: int, state: InstitutionPeriodState, meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int, duties_total: int, duties_vacant: int}>,
     *         institutions: list<InstitutionRow>, representatives: Activity, duties_total: int, duties_vacant: int}>
     * }
     */
    public static function coverage(array $statistics, ?User $viewer = null): array
    {
        $canViewById = self::representativeViewAbilities($statistics['tenants'], $viewer);

        $tenants = [];
        foreach ($statistics['tenants'] as $tenant) {
            $institutions = array_map(
                fn (array $institution): array => [
                    ...$institution,
                    'representatives' => array_map(
                        fn (array $rep): array => [
                            ...$rep,
                            'can_view' => $canViewById[$rep['id']] ?? false,
                        ],
                        $institution['representatives'],
                    ),
                ],
                $tenant['institutions'],
            );

            $tenants[] = [
                'id' => $tenant['id'],
                'shortname' => $tenant['shortname'],
                'meetings_count' => $tenant['meetings_count'],
                'cells' => self::cells($tenant['cells']),
                'institutions' => $institutions,
                'representatives' => $tenant['representatives'],
                'duties_total' => $tenant['duties_total'],
                'duties_vacant' => $tenant['duties_vacant'],
            ];
        }

        return [
            'types' => self::typeOptions($statistics['types']),
            'totals' => $statistics['totals'],
            'tenants' => $tenants,
        ];
    }

    /**
     * Computed per viewer outside the shared statistics cache so representative names only link to
     * users.show for people this viewer may open under UserPolicy::view().
     *
     * @param  list<array{institutions: list<InstitutionRow>}>  $tenants
     * @return array<string, bool>
     */
    private static function representativeViewAbilities(array $tenants, ?User $viewer): array
    {
        if ($viewer === null) {
            return [];
        }

        $repIds = [];
        foreach ($tenants as $tenant) {
            foreach ($tenant['institutions'] as $institution) {
                foreach ($institution['representatives'] as $rep) {
                    $repIds[$rep['id']] = true;
                }
            }
        }

        if ($repIds === []) {
            return [];
        }

        return User::query()
            ->whereIn('id', array_keys($repIds))
            ->with('tenants:tenants.id')
            ->get(['id'])
            ->mapWithKeys(fn (User $rep): array => [(string) $rep->id => $viewer->can('view', $rep)])
            ->all();
    }

    /**
     * @param  Statistics  $statistics
     * @return array{
     *     total_meetings: int,
     *     format_totals: FormatCounts,
     *     meetings_by_type: list<TypeMeetingRow>,
     *     formats_by_tenant: list<TenantFormatRow>,
     *     outcomes: array{totals: OutcomeCounts, by_tenant: list<TenantOutcomeRow>, by_type: list<TypeOutcomeRow>},
     *     timeliness: array{totals: TimelinessCounts, by_tenant: list<TenantTimelinessRow>},
     *     activity_requests: array{totals: RequestCounts, by_tenant: list<TenantRequestRow>}
     * }
     */
    public static function meetings(array $statistics): array
    {
        return [
            'total_meetings' => $statistics['totals']['meetings_count'],
            'format_totals' => $statistics['format_totals'],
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
