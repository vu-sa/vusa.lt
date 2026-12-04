<?php

namespace App\Exports;

use App\Actions\Visak\GetTenantMeetingStatistics;
use App\Enums\InstitutionPeriodState;
use App\Models\Cadence;
use App\Models\User;
use App\Support\Spreadsheet\SpreadsheetWriter;
use Carbon\CarbonImmutable;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantStatisticsExport
{
    /**
     * @param  array<int, int|string>  $tenantIds
     * @param  list<int>  $typeIds
     */
    public function __construct(
        private readonly User $actor,
        private readonly array $tenantIds,
        private readonly ?Cadence $cadence,
        private readonly CarbonImmutable $from,
        private readonly CarbonImmutable $to,
        private readonly array $typeIds = [],
    ) {}

    public function download(): StreamedResponse
    {
        $period = $this->cadence->label ?? $this->from->toDateString().'_'.$this->to->toDateString();
        $date = CarbonImmutable::today('Europe/Vilnius')->toDateString();

        return SpreadsheetWriter::downloadXlsxSheets($this->sheets(), "visak-statistika-{$period}-{$date}.xlsx");
    }

    /** @return array<string, list<list<int|string|null>>> */
    public function sheets(): array
    {
        $stats = GetTenantMeetingStatistics::execute($this->actor, $this->tenantIds, $this->from, $this->to, $this->typeIds);
        $byType = [self::headings('tenant', 'type', 'state', 'meetings_count')];
        $institutions = [self::headings('tenant', 'type', 'institution', 'state', 'meetings_count', 'active_representatives', 'duties_total', 'duties_vacant')];
        $representatives = [self::headings('tenant', 'total', 'active_last_30_days', 'active_last_7_days', 'never_logged_in', 'duties_total', 'duties_vacant')];
        $otherLabel = (string) __('visak.statistics.other_type');

        foreach ($stats['tenants'] as $tenant) {
            foreach ($tenant['cells'] as $typeId => $cell) {
                $byType[] = [
                    $tenant['shortname'],
                    $stats['types'][$typeId],
                    $cell['state']->label(),
                    $cell['state'] === InstitutionPeriodState::NoInfo
                        ? __('visak.statistics.export.no_data')
                        : $cell['meetings_count'],
                ];
            }

            $untyped = array_values(array_filter($tenant['institutions'], fn (array $row): bool => $row['type_id'] === null));
            if ($untyped !== []) {
                $untypedState = self::summedState($untyped);
                $byType[] = [
                    $tenant['shortname'],
                    $otherLabel,
                    $untypedState->label(),
                    $untypedState === InstitutionPeriodState::NoInfo
                        ? __('visak.statistics.export.no_data')
                        : array_sum(array_column($untyped, 'meetings_count')),
                ];
            }

            foreach ($tenant['institutions'] as $institution) {
                $institutions[] = [
                    $tenant['shortname'],
                    $institution['type_id'] === null ? $otherLabel : ($stats['types'][$institution['type_id']] ?? null),
                    $institution['name'],
                    $institution['state']->label(),
                    $institution['meetings_count'],
                    $institution['active_representatives'],
                    $institution['duties_total'],
                    $institution['duties_vacant'],
                ];
            }

            $representatives[] = self::representativeRow($tenant['shortname'], $tenant);
        }

        $representatives[] = self::representativeRow(__('visak.statistics.export.columns.total'), $stats['totals']);

        return [
            __('visak.statistics.export.sheets.by_type') => $byType,
            __('visak.statistics.export.sheets.institutions') => $institutions,
            __('visak.statistics.export.sheets.representatives') => $representatives,
            __('visak.statistics.export.sheets.quality') => self::qualitySheet($stats),
        ];
    }

    /**
     * @param  array<string, mixed>  $stats
     * @return list<list<int|string>>
     */
    private static function qualitySheet(array $stats): array
    {
        $rows = [self::headings(
            'tenant', 'aligned', 'misaligned', 'unknown_votes', 'in_person', 'remote', 'email',
            'within_week', 'late', 'requests_answered', 'requests_resolved', 'requests_expired',
        )];

        $formats = collect($stats['formats_by_tenant'])->keyBy('tenant_id');
        $outcomes = collect($stats['outcomes']['by_tenant'])->keyBy('tenant_id');
        $timeliness = collect($stats['timeliness']['by_tenant'])->keyBy('tenant_id');
        $requests = collect($stats['activity_requests']['by_tenant'])->keyBy('tenant_id');

        foreach ($stats['tenants'] as $tenant) {
            $id = $tenant['id'];
            $format = $formats->get($id);
            $outcome = $outcomes->get($id);
            $time = $timeliness->get($id);
            $req = $requests->get($id);

            $rows[] = [
                $tenant['shortname'],
                (int) ($outcome['aligned'] ?? 0),
                (int) ($outcome['misaligned'] ?? 0),
                (int) ($outcome['unknown'] ?? 0),
                (int) ($format['in_person'] ?? 0),
                (int) ($format['remote'] ?? 0),
                (int) ($format['email'] ?? 0),
                (int) ($time['within_week'] ?? 0),
                (int) ($time['late'] ?? 0),
                (int) ($req['answered'] ?? 0),
                (int) ($req['resolved'] ?? 0),
                (int) ($req['expired'] ?? 0),
            ];
        }

        $totalFormat = [
            'in_person' => array_sum(array_column($stats['formats_by_tenant'], 'in_person')),
            'remote' => array_sum(array_column($stats['formats_by_tenant'], 'remote')),
            'email' => array_sum(array_column($stats['formats_by_tenant'], 'email')),
        ];
        $rows[] = [
            (string) __('visak.statistics.export.columns.total'),
            (int) $stats['outcomes']['totals']['aligned'],
            (int) $stats['outcomes']['totals']['misaligned'],
            (int) $stats['outcomes']['totals']['unknown'],
            $totalFormat['in_person'],
            $totalFormat['remote'],
            $totalFormat['email'],
            (int) $stats['timeliness']['totals']['within_week'],
            (int) $stats['timeliness']['totals']['late'],
            (int) $stats['activity_requests']['totals']['answered'],
            (int) $stats['activity_requests']['totals']['resolved'],
            (int) $stats['activity_requests']['totals']['expired'],
        ];

        return $rows;
    }

    /**
     * @param  list<array{state: InstitutionPeriodState}>  $institutions
     */
    private static function summedState(array $institutions): InstitutionPeriodState
    {
        $states = array_column($institutions, 'state');
        if (in_array(InstitutionPeriodState::Met, $states, true)) {
            return InstitutionPeriodState::Met;
        }

        return count(array_filter($states, fn (InstitutionPeriodState $state): bool => $state === InstitutionPeriodState::DeclaredNone)) === count($states)
            ? InstitutionPeriodState::DeclaredNone
            : InstitutionPeriodState::NoInfo;
    }

    /** @return list<string> */
    private static function headings(string ...$columns): array
    {
        return array_map(fn (string $column): string => __("visak.statistics.export.columns.{$column}"), $columns);
    }

    /**
     * @param  array{representatives: array{total: int, active_last_30_days: int, active_last_7_days: int, never_logged_in: int}, duties_total: int, duties_vacant: int}  $counts
     * @return list<string|int>
     */
    private static function representativeRow(string $name, array $counts): array
    {
        $activity = $counts['representatives'];

        return [
            $name,
            $activity['total'],
            $activity['active_last_30_days'],
            $activity['active_last_7_days'],
            $activity['never_logged_in'],
            $counts['duties_total'],
            $counts['duties_vacant'],
        ];
    }
}
