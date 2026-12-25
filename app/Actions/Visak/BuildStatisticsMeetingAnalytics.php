<?php

namespace App\Actions\Visak;

use App\Enums\MeetingType;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\Meeting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Computes period-scoped meeting quality, format, voting outcome, timeliness, and activity-request analytics
 * in a single batched pass over the filtered institutions.
 *
 * @phpstan-type TypeMeetingRow array{type_id: int|null, title: string, total: int, complete: int, incomplete: int, no_items: int, unavailable: int, in_person: int, remote: int, email: int, unset: int}
 * @phpstan-type TenantFormatRow array{tenant_id: int, shortname: string, in_person: int, remote: int, email: int, unset: int, total: int}
 * @phpstan-type OutcomeCounts array{aligned: int, misaligned: int, mixed: int, neutral: int, unknown: int, discussed: int, deferred: int}
 * @phpstan-type FormatCounts array{in_person: int, remote: int, email: int, unset: int}
 * @phpstan-type MeetingRecord array{id: string|null, date: string, format: 'in_person'|'remote'|'email'|null, institution_ids: list<string>, filled: bool|null, votes: array{aligned: int, mixed: int, neutral: int, misaligned: int, unknown: int}, discussed: int}
 * @phpstan-type TenantOutcomeRow array{tenant_id: int, shortname: string, aligned: int, misaligned: int, mixed: int, neutral: int, unknown: int, discussed: int, deferred: int}
 * @phpstan-type TypeOutcomeRow array{type_id: int|null, title: string, aligned: int, misaligned: int, mixed: int, neutral: int, unknown: int, discussed: int, deferred: int}
 * @phpstan-type TimelinessCounts array{within_week: int, late: int, total: int}
 * @phpstan-type TenantTimelinessRow array{tenant_id: int, shortname: string, within_week: int, late: int, total: int}
 * @phpstan-type RequestCounts array{answered: int, resolved: int, pending: int, expired: int, total: int}
 * @phpstan-type TenantRequestRow array{tenant_id: int, shortname: string, answered: int, resolved: int, pending: int, expired: int, total: int}
 * @phpstan-type MeetingAnalytics array{
 *     institution_meeting_counts: array<string, int>,
 *     tenant_meeting_counts: array<int, int>,
 *     cell_meeting_counts: array<string, int>,
 *     total_distinct_meetings: int,
 *     joint_meetings_count: int,
 *     meetings_by_type: list<TypeMeetingRow>,
 *     format_totals: FormatCounts,
 *     formats_by_tenant: list<TenantFormatRow>,
 *     outcomes: array{totals: OutcomeCounts, by_tenant: list<TenantOutcomeRow>, by_type: list<TypeOutcomeRow>},
 *     timeliness: array{totals: TimelinessCounts, by_tenant: list<TenantTimelinessRow>},
 *     activity_requests: array{totals: RequestCounts, by_tenant: list<TenantRequestRow>}
 * }
 * @phpstan-type MeetingState array{
 *     institution_counts: array<string, int>,
 *     tenant_counts: array<int, int>,
 *     cell_counts: array<string, int>,
 *     joint_meetings: int,
 *     by_type: array<string, TypeMeetingRow>,
 *     format_totals: FormatCounts,
 *     formats_by_tenant: array<int, TenantFormatRow>,
 *     outcome_totals: OutcomeCounts,
 *     outcomes_by_tenant: array<int, TenantOutcomeRow>,
 *     outcomes_by_type: array<string, TypeOutcomeRow>,
 *     timeliness_totals: TimelinessCounts,
 *     timeliness_by_tenant: array<int, TenantTimelinessRow>
 * }
 */
class BuildStatisticsMeetingAnalytics
{
    private const int TIMELY_DAYS = 7;

    /**
     * @param  EloquentCollection<int, Institution>  $institutions
     * @param  array<string, int|null>  $institutionColumnIds
     * @param  array<int, string>  $columns
     * @param  array<int, string>  $tenantShortnames
     * @return MeetingAnalytics
     */
    public static function execute(
        EloquentCollection $institutions,
        array $institutionColumnIds,
        array $columns,
        array $tenantShortnames,
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $asOf,
        bool $includeDetails = true,
        bool $includeActivityRequests = true,
    ): array {
        $otherTitle = (string) __('visak.statistics.other_type');
        $typeTitles = self::typeTitles($institutions, $institutionColumnIds, $columns, $otherTitle);
        $meetings = self::loadMeetings($institutions->modelKeys(), $from, $to, $includeDetails);

        $state = self::emptyState($tenantShortnames, $typeTitles);
        $institutionMap = $institutions->keyBy('id');

        foreach ($meetings as $meeting) {
            self::accumulateMeeting($state, $meeting, $institutionMap, $institutionColumnIds, $includeDetails);
        }

        /** @var MeetingState $state the accumulators only add to the counters emptyState() laid out */
        $requests = $includeDetails && $includeActivityRequests
            ? self::activityRequests($institutions, $tenantShortnames, $from, $to, $asOf)
            : null;

        return [
            'institution_meeting_counts' => $state['institution_counts'],
            'tenant_meeting_counts' => $state['tenant_counts'],
            'cell_meeting_counts' => $state['cell_counts'],
            'total_distinct_meetings' => $meetings->count(),
            'joint_meetings_count' => $state['joint_meetings'],
            'meetings_by_type' => self::sortByTotalAndTitle(array_values($state['by_type'])),
            'format_totals' => $state['format_totals'],
            'formats_by_tenant' => self::sortByShortname(array_values($state['formats_by_tenant'])),
            'outcomes' => [
                'totals' => $state['outcome_totals'],
                'by_tenant' => self::sortByShortname(array_values($state['outcomes_by_tenant'])),
                'by_type' => self::sortOutcomesByVoting(array_values($state['outcomes_by_type'])),
            ],
            'timeliness' => [
                'totals' => $state['timeliness_totals'],
                'by_tenant' => self::sortByShortname(array_values($state['timeliness_by_tenant'])),
            ],
            'activity_requests' => $requests ?? ['totals' => ['answered' => 0, 'resolved' => 0, 'pending' => 0, 'expired' => 0, 'total' => 0], 'by_tenant' => []],
        ];
    }

    /**
     * @param  list<string>  $institutionIds
     * @return list<MeetingRecord>
     */
    public static function records(User $actor, array $institutionIds, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $meetings = self::loadMeetings($institutionIds, $from, $to, includeDetails: true);
        if (! $actor->isSuperAdmin()) {
            $meetings->load('tenants');
            Meeting::preloadMembershipAtMeetingTime($actor, $meetings);
        }

        $selection = array_fill_keys($institutionIds, true);
        $records = [];
        foreach ($meetings->sortBy([['start_time', 'asc'], ['id', 'asc']]) as $meeting) {
            $outcome = $meeting->outcomeSummary();
            $counts = self::outcomeCounts($outcome);
            $format = self::formatKey($meeting->type);
            $records[] = [
                'id' => $actor->can('view', $meeting) ? $meeting->id : null,
                'date' => $meeting->start_time->copy()->setTimezone('Europe/Vilnius')->toDateString(),
                'format' => $format === 'unset' ? null : $format,
                'institution_ids' => $meeting->institutions->filter(fn (Institution $institution) => isset($selection[$institution->id]))->values()->modelKeys(),
                'filled' => $outcome['completion_status'] === null ? null : $outcome['completion_status'] === 'complete',
                'votes' => [
                    'aligned' => $counts['aligned'],
                    'mixed' => $counts['mixed'],
                    'neutral' => $counts['neutral'],
                    'misaligned' => $counts['misaligned'],
                    'unknown' => $counts['unknown'],
                ],
                'discussed' => $counts['discussed'],
            ];
        }

        return $records;
    }

    /**
     * @param  list<string>  $institutionIds
     * @return EloquentCollection<int, Meeting>
     */
    private static function loadMeetings(array $institutionIds, CarbonImmutable $from, CarbonImmutable $to, bool $includeDetails): EloquentCollection
    {
        if ($institutionIds === [] || $from->gt($to)) {
            return new EloquentCollection;
        }

        $timezone = config('app.timezone');

        return Meeting::query()
            ->with('institutions:id,tenant_id')
            ->when($includeDetails, fn ($query) => $query->with([
                'institutions.types',
                'agendaItems:id,meeting_id,type,is_private,template,template_data,confirmed_at',
                'agendaItems.votes:id,agenda_item_id,decision,student_vote,student_benefit,is_main,is_consensus',
            ]))
            ->whereHas('institutions', fn ($query) => $query->whereIn('institutions.id', $institutionIds))
            ->where('meetings.start_time', '>=', $from->startOfDay()->setTimezone($timezone))
            ->where('meetings.start_time', '<', $to->startOfDay()->addDay()->setTimezone($timezone))
            ->get(['id', 'start_time', 'created_at', 'type']);
    }

    /**
     * @param  EloquentCollection<int, Institution>  $institutions
     * @param  array<string, int|null>  $institutionColumnIds
     * @param  array<int, string>  $columns
     * @return array<string, array{type_id: int|null, title: string}>
     */
    private static function typeTitles(
        EloquentCollection $institutions,
        array $institutionColumnIds,
        array $columns,
        string $otherTitle,
    ): array {
        $present = [];
        foreach ($institutions as $institution) {
            $typeId = $institutionColumnIds[$institution->id] ?? null;
            $key = self::typeKey($typeId);
            $present[$key] ??= [
                'type_id' => $typeId,
                'title' => $typeId === null ? $otherTitle : ($columns[$typeId] ?? $otherTitle),
            ];
        }

        return $present;
    }

    /**
     * @param  array<int, string>  $tenantShortnames
     * @param  array<string, array{type_id: int|null, title: string}>  $typeTitles
     * @return MeetingState
     */
    private static function emptyState(array $tenantShortnames, array $typeTitles): array
    {
        $byType = [];
        $outcomesByType = [];
        foreach ($typeTitles as $key => $meta) {
            $byType[$key] = [
                'type_id' => $meta['type_id'],
                'title' => $meta['title'],
                'total' => 0,
                'complete' => 0,
                'incomplete' => 0,
                'no_items' => 0,
                'unavailable' => 0,
                'in_person' => 0,
                'remote' => 0,
                'email' => 0,
                'unset' => 0,
            ];
            $outcomesByType[$key] = [
                'type_id' => $meta['type_id'],
                'title' => $meta['title'],
                ...self::emptyOutcome(),
            ];
        }

        $formatsByTenant = [];
        $outcomesByTenant = [];
        $timelinessByTenant = [];
        foreach ($tenantShortnames as $tenantId => $shortname) {
            $formatsByTenant[$tenantId] = [
                'tenant_id' => $tenantId,
                'shortname' => $shortname,
                'in_person' => 0,
                'remote' => 0,
                'email' => 0,
                'unset' => 0,
                'total' => 0,
            ];
            $outcomesByTenant[$tenantId] = [
                'tenant_id' => $tenantId,
                'shortname' => $shortname,
                ...self::emptyOutcome(),
            ];
            $timelinessByTenant[$tenantId] = [
                'tenant_id' => $tenantId,
                'shortname' => $shortname,
                'within_week' => 0,
                'late' => 0,
                'total' => 0,
            ];
        }

        return [
            'institution_counts' => [],
            'tenant_counts' => [],
            'cell_counts' => [],
            'joint_meetings' => 0,
            'by_type' => $byType,
            'format_totals' => self::emptyFormats(),
            'formats_by_tenant' => $formatsByTenant,
            'outcome_totals' => self::emptyOutcome(),
            'outcomes_by_tenant' => $outcomesByTenant,
            'outcomes_by_type' => $outcomesByType,
            'timeliness_totals' => ['within_week' => 0, 'late' => 0, 'total' => 0],
            'timeliness_by_tenant' => $timelinessByTenant,
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  EloquentCollection<string, Institution>  $institutionMap
     * @param  array<string, int|null>  $institutionColumnIds
     */
    private static function accumulateMeeting(
        array &$state,
        Meeting $meeting,
        EloquentCollection $institutionMap,
        array $institutionColumnIds,
        bool $includeDetails,
    ): void {
        $scopedInstitutions = $meeting->institutions->filter(fn (Institution $inst) => $institutionMap->has($inst->id));
        if ($scopedInstitutions->isEmpty()) {
            return;
        }

        if ($scopedInstitutions->count() > 1) {
            $state['joint_meetings']++;
        }

        $seenTenants = [];
        $seenTypes = [];
        $seenCells = [];

        foreach ($scopedInstitutions as $institution) {
            $instId = (string) $institution->id;
            $tenantId = (int) $institution->tenant_id;
            $typeId = $institutionColumnIds[$instId] ?? null;
            $typeKey = self::typeKey($typeId);

            $state['institution_counts'][$instId] = ($state['institution_counts'][$instId] ?? 0) + 1;
            $seenTenants[$tenantId] = true;
            $seenTypes[$typeKey] = true;
            $seenCells["{$tenantId}:{$typeKey}"] = true;
        }

        foreach (array_keys($seenCells) as $cellKey) {
            $state['cell_counts'][$cellKey] = ($state['cell_counts'][$cellKey] ?? 0) + 1;
        }

        foreach (array_keys($seenTenants) as $tenantId) {
            $state['tenant_counts'][$tenantId] = ($state['tenant_counts'][$tenantId] ?? 0) + 1;
        }

        if (! $includeDetails) {
            return;
        }

        self::accumulateMeetingDetails($state, $meeting, array_keys($seenTenants), array_keys($seenTypes));
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  list<int>  $tenantIds
     * @param  list<string>  $typeKeys
     */
    private static function accumulateMeetingDetails(array &$state, Meeting $meeting, array $tenantIds, array $typeKeys): void
    {
        $outcome = $meeting->outcomeSummary();
        $counts = self::outcomeCounts($outcome);
        $completionKey = $outcome['completion_status'] ?? 'unavailable';
        $formatKey = self::formatKey($meeting->type);
        $isTimely = $meeting->created_at->lte($meeting->start_time->copy()->addDays(self::TIMELY_DAYS));

        $state['format_totals'][$formatKey]++;
        self::addOutcome($state['outcome_totals'], $counts);
        $state['timeliness_totals']['total']++;
        $state['timeliness_totals'][$isTimely ? 'within_week' : 'late']++;

        foreach ($tenantIds as $tenantId) {
            if (isset($state['formats_by_tenant'][$tenantId])) {
                $state['formats_by_tenant'][$tenantId][$formatKey]++;
                $state['formats_by_tenant'][$tenantId]['total']++;
                self::addOutcome($state['outcomes_by_tenant'][$tenantId], $counts);
                $state['timeliness_by_tenant'][$tenantId]['total']++;
                $state['timeliness_by_tenant'][$tenantId][$isTimely ? 'within_week' : 'late']++;
            }
        }

        foreach ($typeKeys as $typeKey) {
            if (isset($state['by_type'][$typeKey])) {
                $state['by_type'][$typeKey]['total']++;
                $state['by_type'][$typeKey][$completionKey]++;
                $state['by_type'][$typeKey][$formatKey]++;
                self::addOutcome($state['outcomes_by_type'][$typeKey], $counts);
            }
        }
    }

    /**
     * @param  EloquentCollection<int, Institution>  $institutions
     * @param  array<int, string>  $tenantShortnames
     * @return array{totals: RequestCounts, by_tenant: list<TenantRequestRow>}
     */
    private static function activityRequests(
        EloquentCollection $institutions,
        array $tenantShortnames,
        CarbonImmutable $from,
        CarbonImmutable $to,
        CarbonImmutable $asOf,
    ): array {
        $totals = ['answered' => 0, 'resolved' => 0, 'pending' => 0, 'expired' => 0, 'total' => 0];
        $byTenant = [];
        foreach ($tenantShortnames as $tenantId => $shortname) {
            $byTenant[$tenantId] = [
                'tenant_id' => $tenantId,
                'shortname' => $shortname,
                'answered' => 0,
                'resolved' => 0,
                'pending' => 0,
                'expired' => 0,
                'total' => 0,
            ];
        }

        if ($institutions->isEmpty() || $from->gt($to)) {
            return ['totals' => $totals, 'by_tenant' => self::sortByShortname(array_values($byTenant))];
        }

        $timezone = config('app.timezone');
        $tenantOfInstitution = $institutions->pluck('tenant_id', 'id');
        $priority = ['pending' => 0, 'expired' => 1, 'resolved' => 2, 'answered' => 3];
        $deduped = [];

        $records = InstitutionActivityRequest::query()
            ->whereIn('institution_id', $institutions->modelKeys())
            ->where('created_at', '>=', $from->startOfDay()->setTimezone($timezone))
            ->where('created_at', '<', $to->startOfDay()->addDay()->setTimezone($timezone))
            ->get(['send_id', 'institution_id', 'answered_at', 'resolved_at', 'expires_at']);

        foreach ($records as $record) {
            $key = $record->send_id.':'.$record->institution_id;
            $status = match (true) {
                $record->answered_at !== null && $record->answered_at->lte($asOf) => 'answered',
                $record->resolved_at !== null && $record->resolved_at->lte($asOf) => 'resolved',
                $record->expires_at->lte($asOf) => 'expired',
                default => 'pending',
            };
            if (! isset($deduped[$key]) || $priority[$status] > $priority[$deduped[$key]['status']]) {
                $deduped[$key] = [
                    'status' => $status,
                    'tenant_id' => (int) $tenantOfInstitution->get($record->institution_id),
                ];
            }
        }

        foreach ($deduped as $entry) {
            $status = $entry['status'];
            $tenantId = $entry['tenant_id'];
            $totals[$status]++;
            $totals['total']++;
            if (isset($byTenant[$tenantId])) {
                $byTenant[$tenantId][$status]++;
                $byTenant[$tenantId]['total']++;
            }
        }

        return ['totals' => $totals, 'by_tenant' => self::sortByShortname(array_values($byTenant))];
    }

    /** @return OutcomeCounts */
    private static function emptyOutcome(): array
    {
        return ['aligned' => 0, 'misaligned' => 0, 'mixed' => 0, 'neutral' => 0, 'unknown' => 0, 'discussed' => 0, 'deferred' => 0];
    }

    /** @return FormatCounts */
    public static function emptyFormats(): array
    {
        return ['in_person' => 0, 'remote' => 0, 'email' => 0, 'unset' => 0];
    }

    /**
     * @param  array<string, int|string|null>  $summary
     * @return OutcomeCounts
     */
    private static function outcomeCounts(array $summary): array
    {
        $counts = self::emptyOutcome();
        foreach (array_keys($counts) as $key) {
            $counts[$key] = (int) ($summary["outcome_{$key}"] ?? 0);
        }

        return $counts;
    }

    /**
     * @param  array<string, mixed>  $target
     * @param  OutcomeCounts  $counts
     */
    private static function addOutcome(array &$target, array $counts): void
    {
        foreach ($counts as $key => $count) {
            $target[$key] += $count;
        }
    }

    /** @return 'in_person'|'remote'|'email'|'unset' */
    private static function formatKey(MeetingType|string|null $type): string
    {
        $value = $type instanceof MeetingType ? $type->value : (string) $type;

        return match ($value) {
            MeetingType::InPerson->value => 'in_person',
            MeetingType::Remote->value => 'remote',
            MeetingType::Email->value => 'email',
            default => 'unset',
        };
    }

    public static function typeKey(?int $typeId): string
    {
        return $typeId === null ? 'other' : (string) $typeId;
    }

    /**
     * @param  list<TypeMeetingRow>  $rows
     * @return list<TypeMeetingRow>
     */
    private static function sortByTotalAndTitle(array $rows): array
    {
        usort($rows, fn (array $a, array $b): int => $b['total'] <=> $a['total'] ?: strcmp($a['title'], $b['title']));

        return $rows;
    }

    /**
     * @param  list<TypeOutcomeRow>  $rows
     * @return list<TypeOutcomeRow>
     */
    private static function sortOutcomesByVoting(array $rows): array
    {
        usort($rows, function (array $a, array $b): int {
            $aTotal = $a['aligned'] + $a['misaligned'] + $a['mixed'] + $a['neutral'] + $a['unknown'];
            $bTotal = $b['aligned'] + $b['misaligned'] + $b['mixed'] + $b['neutral'] + $b['unknown'];

            return $bTotal <=> $aTotal ?: strcmp($a['title'], $b['title']);
        });

        return $rows;
    }

    /**
     * @template T of array{shortname: string, tenant_id: int}
     *
     * @param  list<T>  $rows
     * @return list<T>
     */
    private static function sortByShortname(array $rows): array
    {
        usort($rows, fn (array $a, array $b): int => strcmp($a['shortname'], $b['shortname']) ?: $a['tenant_id'] <=> $b['tenant_id']);

        return $rows;
    }
}
