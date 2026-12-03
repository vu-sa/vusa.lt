<?php

namespace App\Actions\Visak;

use App\Enums\InstitutionPeriodState;
use App\Enums\ResponsibilityPurpose;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RepStatisticsCache;
use App\Services\RepStatisticsScope;
use App\Settings\AtstovavimasSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * @phpstan-type Activity array{total: int, active_last_30_days: int, active_last_7_days: int, never_logged_in: int}
 * @phpstan-type InstitutionRow array{id: string, name: string, type_id: int|null, state: InstitutionPeriodState, meetings_count: int, active_representatives: int, duties_total: int, duties_vacant: int}
 * @phpstan-type Counts array{meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int, duties_total: int, duties_vacant: int}
 * @phpstan-type Cell array{meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int, duties_total: int, duties_vacant: int, state: InstitutionPeriodState}
 * @phpstan-type Totals array{meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int, duties_total: int, duties_vacant: int, representatives: Activity}
 * @phpstan-type TenantRow array{id: int, shortname: string, cells: array<int, Cell>, representatives: Activity, institutions: list<InstitutionRow>, duties_total: int, duties_vacant: int}
 * @phpstan-type Statistics array{types: array<int, string>, tenants: list<TenantRow>, totals: Totals}
 */
class GetTenantMeetingStatistics
{
    /**
     * @param  array<int, int|string>  $tenantIds
     * @param  list<int>  $typeIds
     * @return Statistics
     */
    public static function execute(User $actor, array $tenantIds, CarbonImmutable $from, CarbonImmutable $to, array $typeIds = []): array
    {
        $visible = app(AtstovavimasSettings::class)->getVisibleTenantIds($actor);
        $tenantIds = self::selectedTenantIds($visible, $tenantIds);

        if ($tenantIds === []) {
            return self::summarize([], [], self::activity(null));
        }

        $columns = self::typeColumns();
        $typeIds = self::selectedTypeIds($columns, $typeIds);
        $from = $from->setTimezone('Europe/Vilnius')->startOfDay();
        $to = $to->setTimezone('Europe/Vilnius')->startOfDay()->min(CarbonImmutable::today('Europe/Vilnius'));
        $key = implode(':', ['tenant-meeting-statistics:v3', implode(',', $tenantIds), $from->toDateString(), $to->toDateString(), implode(',', $typeIds), md5(serialize($columns))]);

        return RepStatisticsCache::remember(
            $key,
            fn () => self::calculate($tenantIds, $from, $to, $columns, $typeIds),
            tenantIds: $tenantIds,
        );
    }

    /**
     * @param  Collection<int, int>  $visible
     * @param  array<int, int|string>  $requested
     * @return list<int>
     */
    public static function selectedTenantIds(Collection $visible, array $requested): array
    {
        $selected = $visible->intersect($requested);

        return ($selected->isEmpty() ? $visible : $selected)->unique()->sort()->values()->all();
    }

    /**
     * @param  array<int, string>  $columns
     * @param  list<int>  $requested
     * @return list<int>
     */
    public static function selectedTypeIds(array $columns, array $requested): array
    {
        $selected = array_intersect(array_keys($columns), $requested);
        sort($selected);

        return $selected;
    }

    /**
     * @param  list<int>  $tenantIds
     * @param  array<int, string>  $columns
     * @param  list<int>  $typeIds
     * @return Statistics
     */
    private static function calculate(array $tenantIds, CarbonImmutable $from, CarbonImmutable $to, array $columns, array $typeIds): array
    {
        $settings = app(AtstovavimasSettings::class);
        $allTypes = InstitutionType::query()->get()->keyBy('id');
        $repTypeIds = $settings->getStudentRepInstitutionTypeIds($allTypes);
        $types = $allTypes->only($repTypeIds->all())->keyBy('id');
        $institutions = RepStatisticsScope::institutions($tenantIds)
            ->whereHas('types', fn ($query) => $query->whereIn('institution_types.id', $repTypeIds))
            ->get(['id', 'tenant_id', 'name']);
        $institutionColumnIds = self::institutionColumnIds($institutions, $types, $columns);

        $now = CarbonImmutable::now();
        $memberships = RepStatisticsScope::representativeMemberships($tenantIds, $now);
        if ($typeIds !== []) {
            $columns = array_intersect_key($columns, array_fill_keys($typeIds, true));
            $institutions = $institutions->filter(fn (Institution $institution) => in_array($institutionColumnIds[$institution->id], $typeIds, true));
            $memberships->whereIn('institutions.id', $institutions->modelKeys());
        }

        $repsByTenant = RepStatisticsScope::aggregateRepresentativeActivity(
            (clone $memberships)->select('institutions.tenant_id')->groupBy('institutions.tenant_id'),
            $now,
        )->get()->keyBy('tenant_id');
        $repsTotal = RepStatisticsScope::aggregateRepresentativeActivity(clone $memberships, $now)->first();
        $institutionRows = self::institutionRows($institutions, $institutionColumnIds, $from, $to, $memberships);

        $tenants = Tenant::query()->whereKey($tenantIds)->representational()->get(['id', 'shortname']);
        $rows = [];
        foreach ($tenants as $tenant) {
            $institutionsInTenant = $institutionRows[$tenant->id] ?? [];
            $rows[] = [
                'id' => $tenant->id,
                'shortname' => (string) __($tenant->shortname),
                'cells' => self::cells($columns, $institutionsInTenant),
                'representatives' => self::activity($repsByTenant->get($tenant->id)),
                'duties_total' => array_sum(array_column($institutionsInTenant, 'duties_total')),
                'duties_vacant' => array_sum(array_column($institutionsInTenant, 'duties_vacant')),
                'institutions' => $institutionsInTenant,
            ];
        }

        $rows = collect($rows)->sortBy([['shortname', 'asc'], ['id', 'asc']])->values()->all();

        return self::summarize($columns, $rows, self::activity($repsTotal));
    }

    /** @return array<int, string> */
    public static function typeColumns(): array
    {
        $rootId = app(AtstovavimasSettings::class)->student_rep_root_type_id;
        if ($rootId === null) {
            return [];
        }

        $children = InstitutionType::query()->where('parent_id', $rootId)->whereHas('parent')->get()->keyBy('id');
        $hasOrder = $children->isNotEmpty() && Schema::hasColumn('institution_types', 'order');

        return $children->sortBy(fn (InstitutionType $type) => [
            $hasOrder ? $type->getAttribute('order') : 0,
            (string) $type->getTranslation('title', app()->getLocale()),
            $type->id,
        ])->map(fn (InstitutionType $type): string => (string) $type->getTranslation('title', app()->getLocale()))->all();
    }

    /**
     * @param  EloquentCollection<int, Institution>  $institutions
     * @param  array<string, int|null>  $institutionColumnIds
     * @return array<int, list<InstitutionRow>>
     */
    private static function institutionRows(
        Collection $institutions,
        array $institutionColumnIds,
        CarbonImmutable $from,
        CarbonImmutable $to,
        Builder $memberships,
    ): array {
        if ($institutions->isEmpty()) {
            return [];
        }

        $ids = $institutions->modelKeys();
        $meetingCounts = self::meetingCounts($ids, $from, $to);
        $checkIns = self::checkIns($ids, $from, $to);
        $dutyCounts = self::dutyCounts($ids);
        $repCounts = (clone $memberships)
            ->whereIn('institutions.id', $ids)
            ->groupBy('institutions.id')
            ->select('institutions.id')
            ->selectRaw('COUNT(DISTINCT users.id) as total')
            ->pluck('total', 'institutions.id');
        $rows = [];
        foreach ($institutions->sortBy(fn (Institution $institution) => $institution->getTranslation('name', app()->getLocale())) as $institution) {
            $count = (int) $meetingCounts->get($institution->id, 0);
            $duties = $dutyCounts->get($institution->id);
            $rows[(int) $institution->tenant_id][] = [
                'id' => $institution->id,
                'name' => (string) $institution->getTranslation('name', app()->getLocale()),
                'type_id' => $institutionColumnIds[$institution->id],
                'state' => match (true) {
                    $count > 0 => InstitutionPeriodState::Met,
                    $checkIns->has($institution->id) => InstitutionPeriodState::DeclaredNone,
                    default => InstitutionPeriodState::NoInfo,
                },
                'meetings_count' => $count,
                'active_representatives' => (int) $repCounts->get($institution->id, 0),
                'duties_total' => (int) ($duties->duties_total ?? 0),
                'duties_vacant' => (int) ($duties->duties_vacant ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * @param  EloquentCollection<int, Institution>  $institutions
     * @param  Collection<int, InstitutionType>  $types
     * @param  array<int, string>  $columns
     * @return array<string, int|null>
     */
    private static function institutionColumnIds(Collection $institutions, Collection $types, array $columns): array
    {
        if ($institutions->isEmpty()) {
            return [];
        }

        $assignments = DB::table((new Institution)->types()->getTable())
            ->whereIn('institution_id', $institutions->modelKeys())
            ->whereIn('institution_type_id', $types->keys())
            ->get(['institution_id', 'institution_type_id'])
            ->groupBy('institution_id');

        $columnIds = [];
        foreach ($institutions as $institution) {
            $columnIds[$institution->id] = self::columnFor($assignments->get($institution->id, collect())->pluck('institution_type_id'), $types, $columns);
        }

        return $columnIds;
    }

    /**
     * @param  Collection<int, int>  $assigned
     * @param  Collection<int, InstitutionType>  $types
     * @param  array<int, string>  $columns
     */
    private static function columnFor(Collection $assigned, Collection $types, array $columns): ?int
    {
        $matches = [];
        foreach ($assigned as $id) {
            $visited = [];
            while ($id !== null && ! isset($visited[$id])) {
                if (isset($columns[$id])) {
                    $matches[$id] = true;
                    break;
                }

                $visited[$id] = true;
                $id = $types->get($id)?->parent_id;
            }
        }

        // If several assignments roll up to different columns, use the first in column order.
        return array_key_first(array_intersect_key($columns, $matches));
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<string, int>
     */
    private static function meetingCounts(array $ids, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        if ($from->gt($to)) {
            return collect();
        }

        $timezone = config('app.timezone');

        return Meeting::query()
            ->join('institution_meeting', 'institution_meeting.meeting_id', '=', 'meetings.id')
            ->whereIn('institution_meeting.institution_id', $ids)
            ->where('meetings.start_time', '>=', $from->startOfDay()->setTimezone($timezone))
            ->where('meetings.start_time', '<', $to->startOfDay()->addDay()->setTimezone($timezone))
            ->groupBy('institution_meeting.institution_id')
            ->select('institution_meeting.institution_id')
            ->selectRaw('COUNT(*) as total')
            ->pluck('total', 'institution_meeting.institution_id');
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<string, int>
     */
    private static function checkIns(array $ids, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        if ($from->gt($to)) {
            return collect();
        }

        return InstitutionCheckIn::query()->whereIn('institution_id', $ids)
            ->where('start_date', '<=', $to->toDateString())
            ->where('end_date', '>=', $from->toDateString())
            ->distinct()->pluck('institution_id')->flip();
    }

    /**
     * @param  list<string>  $institutionIds
     * @return Collection<int|string, \stdClass>
     */
    private static function dutyCounts(array $institutionIds): Collection
    {
        $vacantDuties = Duty::query()->vacant()
            ->whereIn('duties.institution_id', $institutionIds)
            ->select('duties.id');

        return Duty::query()
            ->whereIn('duties.institution_id', $institutionIds)
            ->where('duties.is_active', true)
            ->holdingPurpose(ResponsibilityPurpose::StudentRepresentation)
            ->leftJoinSub($vacantDuties, 'vacant_duties', 'vacant_duties.id', '=', 'duties.id')
            ->groupBy('duties.institution_id')
            ->select('duties.institution_id')
            ->selectRaw('COUNT(*) as duties_total, COUNT(vacant_duties.id) as duties_vacant')
            ->toBase()->get()->keyBy('institution_id');
    }

    /**
     * @param  array<int, string>  $columns
     * @param  list<InstitutionRow>  $institutions
     * @return array<int, Cell>
     */
    private static function cells(array $columns, array $institutions): array
    {
        $byType = collect($institutions)->groupBy('type_id');
        $cells = [];
        foreach (array_keys($columns) as $typeId) {
            // A tenant without such a body has no cell: „Nesupildyta“ would blame it for one it lacks.
            if (! $byType->has($typeId)) {
                continue;
            }

            $counts = self::counts($byType->get($typeId)->all());
            $cells[$typeId] = $counts + ['state' => match (true) {
                $counts['met'] > 0 => InstitutionPeriodState::Met,
                $counts['declared_none'] > 0 && $counts['declared_none'] === $counts['institutions_total'] => InstitutionPeriodState::DeclaredNone,
                default => InstitutionPeriodState::NoInfo,
            }];
        }

        return $cells;
    }

    /**
     * @param  list<InstitutionRow>  $institutions
     * @return Counts
     */
    private static function counts(array $institutions): array
    {
        $counts = [
            'meetings_count' => 0,
            'institutions_total' => count($institutions),
            'met' => 0,
            'declared_none' => 0,
            'no_info' => 0,
            'duties_total' => 0,
            'duties_vacant' => 0,
        ];
        foreach ($institutions as $institution) {
            $counts[$institution['state']->value]++;
            $counts['meetings_count'] += $institution['meetings_count'];
            $counts['duties_total'] += $institution['duties_total'];
            $counts['duties_vacant'] += $institution['duties_vacant'];
        }

        return $counts;
    }

    /** @return Activity */
    private static function activity(?object $aggregate): array
    {
        return [
            'total' => (int) ($aggregate->total ?? 0),
            'active_last_30_days' => (int) ($aggregate->active_last_30_days ?? 0),
            'active_last_7_days' => (int) ($aggregate->active_last_7_days ?? 0),
            'never_logged_in' => (int) ($aggregate->never_logged_in ?? 0),
        ];
    }

    /**
     * @param  array<int, string>  $columns
     * @param  list<TenantRow>  $tenants
     * @param  Activity  $representatives
     * @return Statistics
     */
    private static function summarize(array $columns, array $tenants, array $representatives): array
    {
        $institutions = array_merge(...array_column($tenants, 'institutions'));

        return [
            'types' => $columns,
            'tenants' => $tenants,
            'totals' => self::counts($institutions) + [
                'representatives' => $representatives,
            ],
        ];
    }
}
