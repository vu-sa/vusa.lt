<?php

namespace App\Services\Visak;

use App\Actions\Visak\GetTenantMeetingStatistics;
use App\Enums\InstitutionPeriodState;
use App\Enums\TenantType;
use App\Models\Cadence;
use App\Models\Tenant;
use App\Models\User;
use App\Settings\AtstovavimasSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class TenantStatisticsPresenter
{
    /** @return array{cadence_id: string|null, label: string, from: string, to: string} */
    public static function period(?Cadence $cadence, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return [
            'cadence_id' => $cadence?->id,
            'label' => $cadence?->label ?? __('visak.statistics.last_12_months'),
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
     * @return list<array{id: int, title: string, per_body: bool}>
     */
    public static function typeOptions(array $columns): array
    {
        $perBodyTypeIds = app(AtstovavimasSettings::class)->per_body_type_ids;
        $options = [];
        foreach ($columns as $id => $title) {
            $options[] = ['id' => $id, 'title' => $title, 'per_body' => in_array($id, $perBodyTypeIds, true)];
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
     *     types: list<array{id: int, title: string, per_body: bool}>,
     *     tenants: list<array{
     *         id: int, shortname: string,
     *         cells: list<array{type_id: int, state: InstitutionPeriodState, meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int, duties_total: int, duties_vacant: int}>,
     *         representatives: array{total: int, active_last_30_days: int, active_last_7_days: int, never_logged_in: int},
     *         duties_total: int, duties_vacant: int,
     *         institutions: list<array{id: string, name: string, type_id: int|null, state: InstitutionPeriodState, meetings_count: int, active_representatives: int, duties_total: int, duties_vacant: int}>
     *     }>,
     *     totals: array{meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int,
     *         duties_total: int, duties_vacant: int,
     *         representatives: array{total: int, active_last_30_days: int, active_last_7_days: int, never_logged_in: int}}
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
            'types' => self::typeOptions($statistics['types']),
            'tenants' => $tenants,
            'totals' => [
                'meetings_count' => $totals['meetings_count'],
                'institutions_total' => $totals['institutions_total'],
                'met' => $totals['met'],
                'declared_none' => $totals['declared_none'],
                'no_info' => $totals['no_info'],
                'duties_total' => $totals['duties_total'],
                'duties_vacant' => $totals['duties_vacant'],
                'representatives' => $totals['representatives'],
            ],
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
