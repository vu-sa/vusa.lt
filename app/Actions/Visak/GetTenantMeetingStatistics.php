<?php

namespace App\Actions\Visak;

use App\Enums\InstitutionActivityStatus;
use App\Enums\InstitutionPeriodState;
use App\Enums\ResponsibilityPurpose;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\InstitutionType;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InstitutionStatusReplayService;
use App\Services\RepStatisticsCache;
use App\Services\RepStatisticsScope;
use App\Settings\AtstovavimasSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-import-type TypeMeetingRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TenantFormatRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type OutcomeCounts from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type FormatCounts from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type MeetingRecord from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TenantOutcomeRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TypeOutcomeRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TimelinessCounts from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TenantTimelinessRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type RequestCounts from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type TenantRequestRow from BuildStatisticsMeetingAnalytics
 * @phpstan-import-type Rates from CalculateStatisticsRates
 * @phpstan-import-type TemplateStatistics from GetAgendaTemplateStatistics
 *
 * @phpstan-type Activity array{total: int, active_last_30_days: int, active_last_7_days: int, active_8_to_30_days: int, inactive_over_30_days: int, never_logged_in: int}
 * @phpstan-type InstitutionRep array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null}
 * @phpstan-type InstitutionRow array{id: string, name: string, type_id: int|null, state: InstitutionPeriodState, activity_status: 'current'|'recent_check_in'|'approaching'|'overdue'|'no_activity', meetings_count: int, active_representatives: int, representatives: list<InstitutionRep>, duties_total: int, duties_vacant: int}
 * @phpstan-type Counts array{meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int, duties_total: int, duties_vacant: int}
 * @phpstan-type Cell array{meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int, duties_total: int, duties_vacant: int, state: InstitutionPeriodState}
 * @phpstan-type Totals array{meetings_count: int, joint_meetings_count: int, institutions_total: int, met: int, declared_none: int, no_info: int, duties_total: int, duties_vacant: int, representatives: Activity}
 * @phpstan-type TenantRow array{id: int, shortname: string, meetings_count: int, cells: array<int, Cell>, representatives: Activity, institutions: list<InstitutionRow>, duties_total: int, duties_vacant: int}
 * @phpstan-type Statistics array{
 *     types: array<int, string>,
 *     tenants: list<TenantRow>,
 *     totals: Totals,
 *     is_current_period: bool,
 *     meetings_by_type: list<TypeMeetingRow>,
 *     format_totals: FormatCounts,
 *     formats_by_tenant: list<TenantFormatRow>,
 *     outcomes: array{totals: OutcomeCounts, by_tenant: list<TenantOutcomeRow>, by_type: list<TypeOutcomeRow>},
 *     timeliness: array{totals: TimelinessCounts, by_tenant: list<TenantTimelinessRow>},
 *     activity_requests: array{totals: RequestCounts, by_tenant: list<TenantRequestRow>}
 * }
 */
class GetTenantMeetingStatistics
{
    /**
     * @param  array<int, int|string>  $tenantIds
     * @param  list<int>  $typeIds
     * @return Statistics
     */
    public static function execute(User $actor, array $tenantIds, CarbonImmutable $from, CarbonImmutable $to, array $typeIds = [], string $group = 'full'): array
    {
        $visible = app(AtstovavimasSettings::class)->getVisibleTenantIds($actor);
        $tenantIds = self::selectedTenantIds($visible, $tenantIds);

        [$from, $to] = self::normalizePeriod($from, $to);
        $isCurrentPeriod = $to->isToday();

        if ($tenantIds === []) {
            return self::emptyResult($isCurrentPeriod);
        }

        $columns = self::typeColumns();
        $typeIds = self::selectedTypeIds($columns, $typeIds);
        $locale = app()->getLocale();
        $key = implode(':', ['tenant-meeting-statistics:v8', $locale, implode(',', $tenantIds), $from->toDateString(), $to->toDateString(), implode(',', $typeIds), md5(serialize($columns))]);

        return RepStatisticsCache::remember(
            $key.':'.$group,
            fn () => self::calculate($tenantIds, $from, $to, $isCurrentPeriod, $columns, $typeIds, $group, $key),
            tenantIds: $tenantIds,
        );
    }

    /**
     * @param  list<int>  $tenantIds
     * @param  list<int>  $typeIds
     * @return list<MeetingRecord>
     */
    public static function records(User $actor, array $tenantIds, CarbonImmutable $from, CarbonImmutable $to, array $typeIds): array
    {
        [$from, $to] = self::normalizePeriod($from, $to);
        $tenantIds = self::selectedTenantIds(app(AtstovavimasSettings::class)->getVisibleTenantIds($actor), $tenantIds);
        $columns = self::typeColumns();
        [$institutions] = self::selectedInstitutions($tenantIds, $columns, self::selectedTypeIds($columns, $typeIds));

        return BuildStatisticsMeetingAnalytics::records($actor, $institutions->modelKeys(), $from, $to);
    }

    /**
     * Only for a picked type: across every body these figures would answer nobody's question.
     *
     * @param  list<int>  $tenantIds
     * @param  list<int>  $typeIds
     * @return list<TemplateStatistics>
     */
    public static function templates(User $actor, array $tenantIds, CarbonImmutable $from, CarbonImmutable $to, array $typeIds): array
    {
        [$from, $to] = self::normalizePeriod($from, $to);
        $tenantIds = self::selectedTenantIds(app(AtstovavimasSettings::class)->getVisibleTenantIds($actor), $tenantIds);
        $columns = self::typeColumns();
        $typeIds = self::selectedTypeIds($columns, $typeIds);
        if ($typeIds === []) {
            return [];
        }

        [$institutions] = self::selectedInstitutions($tenantIds, $columns, $typeIds);

        return GetAgendaTemplateStatistics::execute($actor, $institutions, $from, $to);
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private static function normalizePeriod(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $timezone = 'Europe/Vilnius';

        return [
            $from->setTimezone($timezone)->startOfDay(),
            $to->setTimezone($timezone)->startOfDay()->min(CarbonImmutable::today($timezone)),
        ];
    }

    /**
     * @param  list<int>  $tenantIds
     * @param  list<int>  $typeIds
     * @param  array<int, string>  $columns
     * @return Rates
     */
    public static function pooledRates(array $tenantIds, CarbonImmutable $from, CarbonImmutable $to, array $typeIds, array $columns): array
    {
        $statistics = self::calculate(
            $tenantIds, $from, $to, $to->isToday(), $columns, $typeIds, 'comparison',
        );

        return CalculateStatisticsRates::execute($statistics, pooled: true);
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
    private static function calculate(
        array $tenantIds,
        CarbonImmutable $from,
        CarbonImmutable $to,
        bool $isCurrentPeriod,
        array $columns,
        array $typeIds,
        string $group,
        string $cacheKey = '',
    ): array {
        [$institutions, $institutionColumnIds] = self::selectedInstitutions($tenantIds, $columns, $typeIds);
        $columns = $typeIds === [] ? $columns : array_intersect_key($columns, array_fill_keys($typeIds, true));

        $now = CarbonImmutable::now('Europe/Vilnius');
        $asOf = $to->endOfDay()->min($now);
        $tenants = Tenant::query()->whereKey($tenantIds)->representational()->get(['id', 'shortname']);
        $tenantShortnames = [];
        foreach ($tenants as $tenant) {
            $tenantShortnames[$tenant->id] = (string) __($tenant->shortname);
        }

        $buildAnalytics = fn (bool $includeDetails) => BuildStatisticsMeetingAnalytics::execute(
            $institutions,
            $institutionColumnIds,
            $columns,
            $tenantShortnames,
            $from,
            $to,
            $asOf,
            includeDetails: $includeDetails,
            includeActivityRequests: $group !== 'comparison',
        );
        $analytics = match ($group) {
            'overview', 'coverage' => RepStatisticsCache::remember($cacheKey.':counts', fn () => $buildAnalytics(false), tenantIds: $tenantIds),
            default => $buildAnalytics(true),
        };

        if ($group === 'meetings') {
            $result = self::emptyResult($isCurrentPeriod);
            $result['totals']['meetings_count'] = $analytics['total_distinct_meetings'];
            $result['totals']['joint_meetings_count'] = $analytics['joint_meetings_count'];

            return array_replace($result, array_intersect_key($analytics, $result));
        }

        $memberships = RepStatisticsScope::representativeMemberships($tenantIds, $asOf)
            ->whereIn('institutions.id', $institutions->modelKeys());

        $repsByTenant = RepStatisticsScope::aggregateRepresentativeActivity(
            (clone $memberships)->select('institutions.tenant_id')->groupBy('institutions.tenant_id'),
            $now,
        )->get()->keyBy('tenant_id');
        $repsTotal = RepStatisticsScope::aggregateRepresentativeActivity(clone $memberships, $now)->first();

        $institutionRows = self::institutionRows(
            $institutions,
            $institutionColumnIds,
            $analytics['institution_meeting_counts'],
            $from,
            $to,
            $asOf,
            $memberships,
            includeDetails: ! in_array($group, ['overview', 'comparison'], true),
        );

        $rows = self::tenantRows($tenantShortnames, $institutionRows, $columns, $analytics, $repsByTenant);
        $allInstitutions = $rows === [] ? [] : array_merge(...array_column($rows, 'institutions'));
        $totals = self::counts($allInstitutions);
        $totals['meetings_count'] = $analytics['total_distinct_meetings'];

        return [
            'types' => $columns,
            'tenants' => $rows,
            'totals' => $totals + [
                'joint_meetings_count' => $analytics['joint_meetings_count'],
                'representatives' => self::activity($repsTotal),
            ],
            'is_current_period' => $isCurrentPeriod,
            'meetings_by_type' => $analytics['meetings_by_type'],
            'format_totals' => $analytics['format_totals'],
            'formats_by_tenant' => $analytics['formats_by_tenant'],
            'outcomes' => $analytics['outcomes'],
            'timeliness' => $analytics['timeliness'],
            'activity_requests' => $analytics['activity_requests'],
        ];
    }

    /**
     * @param  list<int>  $tenantIds
     * @param  array<int, string>  $columns
     * @param  list<int>  $typeIds
     * @return array{EloquentCollection<int, Institution>, array<string, int|null>}
     */
    private static function selectedInstitutions(array $tenantIds, array $columns, array $typeIds): array
    {
        $settings = app(AtstovavimasSettings::class);
        $allTypes = InstitutionType::query()->get()->keyBy('id');
        $repTypeIds = $settings->getStudentRepInstitutionTypeIds($allTypes);
        $types = $allTypes->only($repTypeIds->all())->keyBy('id');
        $institutions = RepStatisticsScope::institutions($tenantIds)
            ->whereHas('types', fn ($query) => $query->whereIn('institution_types.id', $repTypeIds))
            ->get(['id', 'tenant_id', 'name', 'is_active', 'meeting_periodicity_days']);
        $assignmentColumns = $types->only(array_keys($columns))->keyBy('id')
            ->sortBy(fn (InstitutionType $type) => self::columnOrder($type, 'lt'))
            ->map(fn (InstitutionType $type): string => $columns[$type->id])->all();
        $columnIds = self::institutionColumnIds($institutions, $types, $assignmentColumns);

        if ($typeIds !== []) {
            $institutions = $institutions->filter(fn (Institution $institution) => in_array($columnIds[$institution->id], $typeIds, true))->values();
        }

        return [$institutions, $columnIds];
    }

    /**
     * @param  array<int, string>  $tenantShortnames
     * @param  array<int, list<InstitutionRow>>  $institutionRows
     * @param  array<int, string>  $columns
     * @param  array{tenant_meeting_counts: array<int, int>, cell_meeting_counts: array<string, int>}  $analytics
     * @return list<TenantRow>
     */
    private static function tenantRows(array $tenantShortnames, array $institutionRows, array $columns, array $analytics, Collection $repsByTenant): array
    {
        $rows = [];
        foreach ($tenantShortnames as $tenantId => $shortname) {
            $institutionsInTenant = $institutionRows[$tenantId] ?? [];
            $rows[] = [
                'id' => $tenantId,
                'shortname' => $shortname,
                'meetings_count' => $analytics['tenant_meeting_counts'][$tenantId] ?? 0,
                'cells' => self::cells($tenantId, $columns, $institutionsInTenant, $analytics['cell_meeting_counts']),
                'representatives' => self::activity($repsByTenant->get($tenantId)),
                'duties_total' => array_sum(array_column($institutionsInTenant, 'duties_total')),
                'duties_vacant' => array_sum(array_column($institutionsInTenant, 'duties_vacant')),
                'institutions' => $institutionsInTenant,
            ];
        }

        return collect($rows)->sortBy([['shortname', 'asc'], ['id', 'asc']])->values()->all();
    }

    /** @return array<int, string> */
    public static function typeColumns(): array
    {
        $rootId = app(AtstovavimasSettings::class)->student_rep_root_type_id;
        if ($rootId === null) {
            return [];
        }

        $children = InstitutionType::query()->where('parent_id', $rootId)->whereHas('parent')->get()->keyBy('id');
        $locale = app()->getLocale();

        return $children->sortBy(fn (InstitutionType $type) => self::columnOrder($type, $locale))
            ->map(fn (InstitutionType $type): string => (string) $type->getTranslation('title', $locale))->all();
    }

    /** @return array{int, string, int} */
    private static function columnOrder(InstitutionType $type, string $locale): array
    {
        return [(int) ($type->getAttributes()['order'] ?? 0), (string) $type->getTranslation('title', $locale), $type->id];
    }

    /**
     * @param  EloquentCollection<int, Institution>  $institutions
     * @param  array<string, int|null>  $institutionColumnIds
     * @param  array<string, int>  $meetingCounts
     * @return array<int, list<InstitutionRow>>
     */
    private static function institutionRows(
        Collection $institutions,
        array $institutionColumnIds,
        array $meetingCounts,
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $asOf,
        Builder $memberships,
        bool $includeDetails,
    ): array {
        if ($institutions->isEmpty()) {
            return [];
        }

        $ids = $institutions->modelKeys();
        $checkIns = self::checkIns($ids, $from, $to);
        $dutyCounts = self::dutyCounts($ids, $asOf);
        $replayedStatuses = [];
        $repsByInstitution = collect();
        if ($includeDetails) {
            $replay = app(InstitutionStatusReplayService::class);
            $replayedStatuses = $replay->replay($replay->prepare($institutions), [$asOf])[0] ?? [];
            $repsByInstitution = (clone $memberships)
                ->whereIn('institutions.id', $ids)
                ->select([
                    'institutions.id as institution_id',
                    'users.id',
                    'users.name',
                    'users.profile_photo_path',
                    'users.profile_photo_focal_point',
                ])
                ->distinct()
                ->orderBy('users.name')
                ->get()
                ->groupBy('institution_id');
        }
        $rows = [];
        foreach ($institutions->sortBy(fn (Institution $institution) => $institution->getTranslation('name', app()->getLocale())) as $institution) {
            $count = (int) ($meetingCounts[$institution->id] ?? 0);
            $duties = $dutyCounts->get($institution->id);
            $reps = $repsByInstitution->get($institution->id, collect())
                ->unique('id')
                ->map(fn (object $rep): array => [
                    'id' => (string) $rep->id,
                    'name' => (string) $rep->name,
                    'profile_photo_path' => $rep->profile_photo_path !== null ? (string) $rep->profile_photo_path : null,
                    'profile_photo_focal_point' => $rep->profile_photo_focal_point !== null ? (string) $rep->profile_photo_focal_point : null,
                ])
                ->values()
                ->all();
            $rows[(int) $institution->tenant_id][] = [
                'id' => $institution->id,
                'name' => (string) $institution->getTranslation('name', app()->getLocale()),
                'type_id' => $institutionColumnIds[$institution->id],
                'state' => match (true) {
                    $count > 0 => InstitutionPeriodState::Met,
                    $checkIns->has($institution->id) => InstitutionPeriodState::DeclaredNone,
                    default => InstitutionPeriodState::NoInfo,
                },
                'activity_status' => self::activityBucket($replayedStatuses[$institution->id] ?? InstitutionActivityStatus::NoActivity),
                'meetings_count' => $count,
                'active_representatives' => count($reps),
                'representatives' => $reps,
                'duties_total' => (int) ($duties->duties_total ?? 0),
                'duties_vacant' => (int) ($duties->duties_vacant ?? 0),
            ];
        }

        return $rows;
    }

    /** @return 'current'|'recent_check_in'|'approaching'|'overdue'|'no_activity' */
    private static function activityBucket(InstitutionActivityStatus $status): string
    {
        return match ($status) {
            InstitutionActivityStatus::Overdue => 'overdue',
            InstitutionActivityStatus::Approaching => 'approaching',
            InstitutionActivityStatus::NoActivity => 'no_activity',
            InstitutionActivityStatus::RecentCheckIn => 'recent_check_in',
            default => 'current',
        };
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
     * Counts active student-rep duties and those vacant on `$asOf` (no holder active on that date).
     *
     * @param  list<string>  $institutionIds
     * @return Collection<int|string, \stdClass>
     */
    private static function dutyCounts(array $institutionIds, CarbonImmutable $asOf): Collection
    {
        $occupiedDuties = Dutiable::query()
            ->where('dutiables.dutiable_type', (new User)->getMorphClass())
            ->activeOn($asOf->toDateString())
            ->join('users', fn ($join) => $join->on('users.id', '=', 'dutiables.dutiable_id')->whereNull('users.deleted_at'))
            ->select('dutiables.duty_id')
            ->distinct();

        return Duty::query()
            ->whereIn('duties.institution_id', $institutionIds)
            ->where('duties.is_active', true)
            ->holdingPurpose(ResponsibilityPurpose::StudentRepresentation)
            ->leftJoinSub($occupiedDuties, 'occupied_duties', 'occupied_duties.duty_id', '=', 'duties.id')
            ->groupBy('duties.institution_id')
            ->select('duties.institution_id')
            ->selectRaw('COUNT(*) as duties_total, COUNT(CASE WHEN occupied_duties.duty_id IS NULL THEN 1 END) as duties_vacant')
            ->toBase()->get()->keyBy('institution_id');
    }

    /**
     * @param  array<int, string>  $columns
     * @param  list<InstitutionRow>  $institutions
     * @param  array<string, int>  $cellMeetingCounts
     * @return array<int, Cell>
     */
    private static function cells(int $tenantId, array $columns, array $institutions, array $cellMeetingCounts): array
    {
        $byType = collect($institutions)->groupBy('type_id');
        $cells = [];
        foreach (array_keys($columns) as $typeId) {
            // A tenant without such a body has no cell: „Nesupildyta“ would blame it for one it lacks.
            if (! $byType->has($typeId)) {
                continue;
            }

            $counts = self::counts($byType->get($typeId)->all());
            $cellKey = "{$tenantId}:".BuildStatisticsMeetingAnalytics::typeKey($typeId);
            $counts['meetings_count'] = $cellMeetingCounts[$cellKey] ?? 0;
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
        $total = (int) ($aggregate->total ?? 0);
        $active30 = (int) ($aggregate->active_last_30_days ?? 0);
        $active7 = (int) ($aggregate->active_last_7_days ?? 0);
        $never = (int) ($aggregate->never_logged_in ?? 0);

        return [
            'total' => $total,
            'active_last_30_days' => $active30,
            'active_last_7_days' => $active7,
            'active_8_to_30_days' => max(0, $active30 - $active7),
            'inactive_over_30_days' => max(0, $total - $active30 - $never),
            'never_logged_in' => $never,
        ];
    }

    /** @return Statistics */
    private static function emptyResult(bool $isCurrentPeriod): array
    {
        return [
            'types' => [],
            'tenants' => [],
            'totals' => self::counts([]) + [
                'joint_meetings_count' => 0,
                'representatives' => self::activity(null),
            ],
            'is_current_period' => $isCurrentPeriod,
            'meetings_by_type' => [],
            'format_totals' => BuildStatisticsMeetingAnalytics::emptyFormats(),
            'formats_by_tenant' => [],
            'outcomes' => [
                'totals' => ['aligned' => 0, 'misaligned' => 0, 'mixed' => 0, 'neutral' => 0, 'unknown' => 0, 'discussed' => 0, 'deferred' => 0],
                'by_tenant' => [],
                'by_type' => [],
            ],
            'timeliness' => [
                'totals' => ['within_week' => 0, 'late' => 0, 'total' => 0],
                'by_tenant' => [],
            ],
            'activity_requests' => [
                'totals' => ['answered' => 0, 'resolved' => 0, 'pending' => 0, 'expired' => 0, 'total' => 0],
                'by_tenant' => [],
            ],
        ];
    }
}
