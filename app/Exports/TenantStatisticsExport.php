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
        $period = $this->cadence?->label ?? $this->from->toDateString().'_'.$this->to->toDateString();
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

            foreach ($tenant['institutions'] as $institution) {
                $institutions[] = [
                    $tenant['shortname'],
                    $stats['types'][$institution['type_id']] ?? null,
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
        ];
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
