import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, type Ref } from 'vue';

import { agendaItemStatuses } from '@/Constants/statuses';
import type { CollectionQuickFilter } from '@/Components/Collection/types';
import type { ShareSegment } from '@/Features/Admin/Representatives/RepresentativeShareBar.vue';

import type {
  ChartTone,
  DonutSegment,
  LollipopItem,
  OutcomeCounts,
  SegmentedBarRow,
  SegmentedBarSeries,
  StatisticsMeetings,
  StatisticsOverview,
  StatisticsRepresentatives,
} from './types';
import { unitLabel } from './unitLabel';

export type BreakdownMode = 'tenant' | 'type';
export type FormatMode = 'summary' | 'type' | 'tenant';
export type QualityMode = 'timeliness' | 'requests';

const votingTotal = (row: OutcomeCounts) =>
  row.aligned + row.misaligned + row.mixed + row.neutral + row.unknown;

function rateTone(pct: number): ChartTone {
  if (pct >= 80) {
    return 'success';
  }
  if (pct >= 50) {
    return 'attention';
  }

  return 'danger';
}

function repBuckets(reps: StatisticsRepresentatives): Record<string, number> {
  const active8To30 = reps.active_8_to_30_days ?? Math.max(0, reps.active_last_30_days - reps.active_last_7_days);
  const inactive30 = reps.inactive_over_30_days ?? Math.max(0, reps.total - reps.active_last_30_days - reps.never_logged_in);

  return {
    active_7: reps.active_last_7_days,
    active_8_30: active8To30,
    inactive_30: inactive30,
    never: reps.never_logged_in,
  };
}

export function useMeetingStatisticsCharts(statistics: Ref<StatisticsMeetings | undefined>) {
  const totalMeetings = computed(() => statistics.value?.total_meetings ?? 0);

  // --- Meetings by type (stacked by completion) ---
  const completionSeries = computed<SegmentedBarSeries[]>(() => [
    { key: 'complete', label: $t('visak.statistics.completion.complete'), tone: 'success' },
    { key: 'incomplete', label: $t('visak.statistics.completion.incomplete'), tone: 'attention' },
    { key: 'no_items', label: $t('visak.statistics.completion.no_items'), tone: 'neutral' },
    ...(statistics.value?.meetings_by_type.some(row => row.unavailable > 0) ? [{ key: 'unavailable', label: $t('visak.statistics.completion.unavailable'), tone: 'cat-6' as const }] : []),
  ]);

  const meetingsByTypeRows = computed<SegmentedBarRow[]>(() => (statistics.value?.meetings_by_type ?? []).map(row => ({
    key: row.type_id === null ? 'other' : String(row.type_id),
    label: row.title,
    values: { complete: row.complete, incomplete: row.incomplete, no_items: row.no_items, unavailable: row.unavailable },
    figure: String(row.total),
  })));

  const meetingsByTypeTotals = computed<SegmentedBarRow | null>(() => {
    const rows = statistics.value?.meetings_by_type ?? [];
    if (rows.length <= 1) {
      return null;
    }

    return {
      key: 'total',
      label: $t('visak.statistics.total'),
      values: {
        complete: rows.reduce((sum, row) => sum + row.complete, 0),
        incomplete: rows.reduce((sum, row) => sum + row.incomplete, 0),
        no_items: rows.reduce((sum, row) => sum + row.no_items, 0),
        unavailable: rows.reduce((sum, row) => sum + row.unavailable, 0),
      },
      figure: String(totalMeetings.value),
    };
  });

  const meetingsByTypeSummary = computed(() => {
    const rows = statistics.value?.meetings_by_type ?? [];
    if (totalMeetings.value === 0) {
      return $t('visak.statistics.empty_title');
    }
    const top = rows[0];
    const complete = rows.reduce((sum, row) => sum + row.complete, 0);
    const incomplete = rows.reduce((sum, row) => sum + row.incomplete, 0);
    const noItems = rows.reduce((sum, row) => sum + row.no_items, 0);

    return top && top.total > 0
      ? $t('visak.statistics.meetings_by_type_summary', {
          total: String(totalMeetings.value),
          complete: String(complete),
          incomplete: String(incomplete),
          no_items: String(noItems),
          type: top.title,
          count: String(top.total),
        })
      : $t('visak.statistics.meetings_untyped_summary', { total: String(totalMeetings.value) });
  });

  const meetingsHeadline = computed(() => String(totalMeetings.value));

  // --- Voting outcomes ---
  const outcomeMode = ref<BreakdownMode>('tenant');
  const outcomeModeFilters = computed<CollectionQuickFilter[]>(() => [
    { id: 'tenant', label: $t('visak.statistics.toggle.by_tenant'), active: outcomeMode.value === 'tenant' },
    { id: 'type', label: $t('visak.statistics.toggle.by_type'), active: outcomeMode.value === 'type' },
  ]);

  const outcomeSeries = computed<SegmentedBarSeries[]>(() => [
    { key: 'aligned', label: $t('visak.statistics.outcomes.aligned'), tone: 'success' },
    { key: 'misaligned', label: $t('visak.statistics.outcomes.misaligned'), tone: 'danger' },
    { key: 'mixed', label: $t(agendaItemStatuses.mixed.label), tone: 'info' },
    { key: 'neutral', label: $t(agendaItemStatuses.neutral_decided.label), tone: 'neutral' },
    { key: 'unknown', label: $t('visak.statistics.outcomes.unknown'), tone: 'attention' },
  ]);

  const hasVotingOutcomes = computed(() => {
    const totals = statistics.value?.outcomes.totals;
    return totals ? votingTotal(totals) > 0 : false;
  });

  const outcomeRows = computed<SegmentedBarRow[]>(() => {
    const outcomes = statistics.value?.outcomes;
    if (!outcomes) {
      return [];
    }
    if (outcomeMode.value === 'tenant') {
      return [...outcomes.by_tenant]
        .filter(row => votingTotal(row) > 0)
        .sort((a, b) => votingTotal(b) - votingTotal(a))
        .map(row => ({
          key: String(row.tenant_id),
          label: unitLabel(row.shortname),
          values: { aligned: row.aligned, misaligned: row.misaligned, mixed: row.mixed, neutral: row.neutral, unknown: row.unknown },
          note: $t('visak.statistics.outcomes.row_note', { discussed: String(row.discussed), deferred: String(row.deferred) }),
        }));
    }

    return outcomes.by_type
      .filter(row => votingTotal(row) > 0)
      .map(row => ({
        key: row.type_id === null ? 'other' : String(row.type_id),
        label: row.title,
        values: { aligned: row.aligned, misaligned: row.misaligned, mixed: row.mixed, neutral: row.neutral, unknown: row.unknown },
        note: $t('visak.statistics.outcomes.row_note', { discussed: String(row.discussed), deferred: String(row.deferred) }),
      }));
  });

  const outcomeTotalsRow = computed<SegmentedBarRow | null>(() => {
    const totals = statistics.value?.outcomes.totals;
    if (!totals || outcomeRows.value.length <= 1) {
      return null;
    }

    return {
      key: 'total',
      label: $t('visak.statistics.total'),
      values: { aligned: totals.aligned, misaligned: totals.misaligned, mixed: totals.mixed, neutral: totals.neutral, unknown: totals.unknown },
      note: $t('visak.statistics.outcomes.row_note', { discussed: String(totals.discussed), deferred: String(totals.deferred) }),
    };
  });

  const outcomesSummary = computed(() => {
    const totals = statistics.value?.outcomes.totals;
    if (!totals) {
      return '';
    }

    return $t('visak.statistics.outcomes.summary', {
      voting: String(votingTotal(totals)),
      aligned: String(totals.aligned),
      misaligned: String(totals.misaligned),
      unknown: String(totals.unknown),
      mixed: String(totals.mixed),
      neutral: String(totals.neutral),
      discussed: String(totals.discussed),
      deferred: String(totals.deferred),
    });
  });

  const outcomesHeadline = computed(() => {
    const totals = statistics.value?.outcomes.totals;
    const total = totals ? votingTotal(totals) : 0;
    if (!totals || total === 0) {
      return undefined;
    }

    return `${Math.round((totals.aligned / total) * 100)}%`;
  });

  const outcomesHeadlineTone = computed<ChartTone | undefined>(() => {
    const totals = statistics.value?.outcomes.totals;
    const total = totals ? votingTotal(totals) : 0;
    if (!totals || total === 0) {
      return undefined;
    }

    return rateTone(Math.round((totals.aligned / total) * 100));
  });

  const outcomesFootnote = computed(() => {
    const totals = statistics.value?.outcomes.totals;
    if (!totals || (totals.discussed === 0 && totals.deferred === 0)) {
      return undefined;
    }

    return $t('visak.statistics.outcomes.row_note', {
      discussed: String(totals.discussed),
      deferred: String(totals.deferred),
    });
  });

  // --- Meeting formats (categorical --cat-* tokens) ---
  const formatMode = ref<FormatMode>('summary');
  const formatModeFilters = computed<CollectionQuickFilter[]>(() => [
    { id: 'summary', label: $t('visak.statistics.toggle.summary'), active: formatMode.value === 'summary' },
    { id: 'type', label: $t('visak.statistics.toggle.by_type'), active: formatMode.value === 'type' },
    { id: 'tenant', label: $t('visak.statistics.toggle.by_tenant'), active: formatMode.value === 'tenant' },
  ]);

  const hasUnsetFormat = computed(() => (statistics.value?.formats_by_tenant ?? []).some(row => row.unset > 0));

  const formatSeries = computed<SegmentedBarSeries[]>(() => [
    { key: 'in_person', label: $t('visak.statistics.formats.in_person'), tone: 'cat-1' },
    { key: 'remote', label: $t('visak.statistics.formats.remote'), tone: 'cat-3' },
    { key: 'email', label: $t('visak.statistics.formats.email'), tone: 'cat-6' },
    ...(hasUnsetFormat.value ? [{ key: 'unset', label: $t('visak.statistics.formats.unset'), tone: 'neutral' as const }] : []),
  ]);

  const formatRows = computed<SegmentedBarRow[]>(() => {
    const payload = statistics.value;
    if (!payload) {
      return [];
    }
    if (formatMode.value === 'type') {
      return payload.meetings_by_type
        .filter(row => row.total > 0)
        .map(row => ({
          key: row.type_id === null ? 'other' : String(row.type_id),
          label: row.title,
          values: { in_person: row.in_person, remote: row.remote, email: row.email, unset: row.unset },
          figure: String(row.total),
        }));
    }

    return [...payload.formats_by_tenant]
      .filter(row => row.total > 0)
      .sort((a, b) => b.total - a.total)
      .map(row => ({
        key: String(row.tenant_id),
        label: unitLabel(row.shortname),
        values: { in_person: row.in_person, remote: row.remote, email: row.email, unset: row.unset },
        figure: String(row.total),
      }));
  });

  const formatTotals = computed(() => {
    const rows = statistics.value?.formats_by_tenant ?? [];
    return {
      in_person: rows.reduce((sum, row) => sum + row.in_person, 0),
      remote: rows.reduce((sum, row) => sum + row.remote, 0),
      email: rows.reduce((sum, row) => sum + row.email, 0),
      unset: rows.reduce((sum, row) => sum + row.unset, 0),
    };
  });

  const formatDonutSegments = computed<DonutSegment[]>(() => [
    { key: 'in_person', label: $t('visak.statistics.formats.in_person'), value: formatTotals.value.in_person, tone: 'cat-1' },
    { key: 'remote', label: $t('visak.statistics.formats.remote'), value: formatTotals.value.remote, tone: 'cat-3' },
    { key: 'email', label: $t('visak.statistics.formats.email'), value: formatTotals.value.email, tone: 'cat-6' },
    ...(hasUnsetFormat.value
      ? [{ key: 'unset', label: $t('visak.statistics.formats.unset'), value: formatTotals.value.unset, tone: 'neutral' as const }]
      : []),
  ]);

  const formatTotalsRow = computed<SegmentedBarRow | null>(() => {
    if (formatRows.value.length <= 1) {
      return null;
    }

    return {
      key: 'total',
      label: $t('visak.statistics.total'),
      values: { ...formatTotals.value },
      figure: String(totalMeetings.value),
    };
  });

  const formatsSummary = computed(() => $t('visak.statistics.formats.summary', {
    in_person: String(formatTotals.value.in_person),
    remote: String(formatTotals.value.remote),
    email: String(formatTotals.value.email),
  }));

  // --- Quality: Recording timeliness & activity requests ---
  const qualityMode = ref<QualityMode>('timeliness');
  const hasActivityRequests = computed(() => (statistics.value?.activity_requests.totals.total ?? 0) > 0);
  const qualityModeFilters = computed<CollectionQuickFilter[]>(() => [
    { id: 'timeliness', label: $t('visak.statistics.toggle.timeliness'), active: qualityMode.value === 'timeliness' },
    { id: 'requests', label: $t('visak.statistics.toggle.requests'), active: qualityMode.value === 'requests' },
  ]);

  const timelinessSeries = computed<SegmentedBarSeries[]>(() => [
    { key: 'within_week', label: $t('visak.statistics.quality.within_week'), tone: 'success' },
    { key: 'late', label: $t('visak.statistics.quality.late'), tone: 'attention' },
  ]);

  const requestSeries = computed<SegmentedBarSeries[]>(() => [
    { key: 'answered', label: $t('visak.statistics.quality.requests_answered'), tone: 'success' },
    { key: 'resolved', label: $t('visak.statistics.quality.requests_resolved'), tone: 'info' },
    { key: 'pending', label: $t('visak.statistics.quality.requests_pending'), tone: 'attention' },
    { key: 'expired', label: $t('visak.statistics.quality.requests_expired'), tone: 'danger' },
  ]);

  const qualitySeries = computed(() => (qualityMode.value === 'timeliness' ? timelinessSeries.value : requestSeries.value));

  const timelinessAveragePct = computed<number | null>(() => {
    const totals = statistics.value?.timeliness.totals;
    if (!totals || totals.total === 0) {
      return null;
    }

    return Math.round((totals.within_week / totals.total) * 100);
  });

  const timelinessBenchmarkPct = computed<number | null>(() => {
    const totals = statistics.value?.benchmark?.timeliness;
    return totals && totals.total > 0 ? Math.round((totals.within_week / totals.total) * 100) : null;
  });

  const timelinessLollipopItems = computed<LollipopItem[]>(() => [...(statistics.value?.timeliness.by_tenant ?? [])]
    .filter(row => row.total > 0)
    .sort((a, b) => (b.within_week / b.total) - (a.within_week / a.total) || b.total - a.total)
    .map((row) => {
      const pct = Math.round((row.within_week / row.total) * 100);
      const latePct = 100 - pct;

      return {
        key: String(row.tenant_id),
        label: unitLabel(row.shortname),
        pct,
        numerator: row.within_week,
        denominator: row.total,
        tone: rateTone(pct),
        entries: [
          {
            key: 'within_week',
            label: $t('visak.statistics.quality.within_week'),
            tone: 'success',
            value: row.within_week,
            detail: ` (${pct}%)`,
          },
          {
            key: 'late',
            label: $t('visak.statistics.quality.late'),
            tone: 'attention',
            value: row.late,
            detail: ` (${latePct}%)`,
          },
        ],
      };
    }));

  const qualityRows = computed<SegmentedBarRow[]>(() => {
    const payload = statistics.value;
    if (!payload) {
      return [];
    }
    if (qualityMode.value === 'timeliness') {
      return [...payload.timeliness.by_tenant]
        .filter(row => row.total > 0)
        .sort((a, b) => (b.within_week / b.total) - (a.within_week / a.total) || b.total - a.total)
        .map(row => ({
          key: String(row.tenant_id),
          label: unitLabel(row.shortname),
          values: { within_week: row.within_week, late: row.late },
          figure: `${Math.round((row.within_week / row.total) * 100)}%`,
        }));
    }

    return [...payload.activity_requests.by_tenant]
      .filter(row => row.total > 0)
      .sort((a, b) => b.total - a.total)
      .map(row => ({
        key: String(row.tenant_id),
        label: unitLabel(row.shortname),
        values: { answered: row.answered, resolved: row.resolved, pending: row.pending, expired: row.expired },
        figure: String(row.total),
      }));
  });

  const qualityTotalsRow = computed<SegmentedBarRow | null>((): SegmentedBarRow | null => {
    const payload = statistics.value;
    if (!payload || qualityRows.value.length <= 1) {
      return null;
    }
    if (qualityMode.value === 'timeliness') {
      const { within_week: withinWeek, late, total } = payload.timeliness.totals;
      return {
        key: 'total',
        label: $t('visak.statistics.total'),
        values: { within_week: withinWeek, late },
        figure: total > 0 ? `${Math.round((withinWeek / total) * 100)}%` : '0%',
      };
    }
    const { answered, resolved, pending, expired, total } = payload.activity_requests.totals;

    return {
      key: 'total',
      label: $t('visak.statistics.total'),
      values: { answered, resolved, pending, expired },
      figure: String(total),
    };
  });

  const qualitySummary = computed(() => {
    const payload = statistics.value;
    if (!payload) {
      return '';
    }
    if (qualityMode.value === 'timeliness') {
      const { within_week: withinWeek, total } = payload.timeliness.totals;
      const pct = total > 0 ? Math.round((withinWeek / total) * 100) : 0;
      return $t('visak.statistics.quality.timeliness_summary', {
        within_week: String(withinWeek),
        total: String(total),
        pct: String(pct),
      });
    }
    const { answered, resolved, expired, total } = payload.activity_requests.totals;

    return $t('visak.statistics.quality.requests_summary', {
      total: String(total),
      answered: String(answered),
      resolved: String(resolved),
      expired: String(expired),
    });
  });

  const qualityHeadline = computed(() => {
    const payload = statistics.value;
    if (!payload) {
      return undefined;
    }
    if (qualityMode.value === 'timeliness') {
      return timelinessAveragePct.value !== null ? `${timelinessAveragePct.value}%` : undefined;
    }

    return hasActivityRequests.value ? String(payload.activity_requests.totals.total) : undefined;
  });

  const qualityHeadlineTone = computed<ChartTone | undefined>(() => {
    if (qualityMode.value !== 'timeliness' || timelinessAveragePct.value === null) {
      return undefined;
    }

    return rateTone(timelinessAveragePct.value);
  });

  return {
    totalMeetings,
    completionSeries,
    meetingsByTypeRows,
    meetingsByTypeTotals,
    meetingsByTypeSummary,
    meetingsHeadline,
    outcomeMode,
    outcomeModeFilters,
    outcomeSeries,
    hasVotingOutcomes,
    outcomeRows,
    outcomeTotalsRow,
    outcomesSummary,
    outcomesHeadline,
    outcomesHeadlineTone,
    outcomesFootnote,
    formatMode,
    formatModeFilters,
    formatSeries,
    formatRows,
    formatDonutSegments,
    formatTotalsRow,
    formatsSummary,
    qualityMode,
    hasActivityRequests,
    qualityModeFilters,
    qualitySeries,
    qualityRows,
    qualityTotalsRow,
    qualitySummary,
    qualityHeadline,
    qualityHeadlineTone,
    timelinessAveragePct,
    timelinessBenchmarkPct,
    timelinessLollipopItems,
  };
}

export function usePeopleStatisticsCharts(statistics: Ref<StatisticsOverview | undefined>) {
  const gridTenants = computed(() => statistics.value?.tenants.filter(tenant => tenant.institutions_total > 0) ?? []);

  // --- Seats & Representative activity ---
  const seatSeries = computed<SegmentedBarSeries[]>(() => [
    { key: 'filled', label: $t('visak.statistics.seats.filled'), tone: 'success' },
    { key: 'vacant', label: $t('visak.statistics.seats.vacant'), tone: 'danger' },
  ]);

  const seatRows = computed<SegmentedBarRow[]>(() => [...gridTenants.value]
    .filter(tenant => tenant.duties_total > 0)
    .sort((a, b) => b.duties_vacant - a.duties_vacant || b.duties_total - a.duties_total)
    .map((tenant) => {
      const filled = Math.max(0, tenant.duties_total - tenant.duties_vacant);

      return {
        key: String(tenant.id),
        label: unitLabel(tenant.shortname),
        values: { filled, vacant: tenant.duties_vacant },
        figure: `${filled} / ${tenant.duties_total}`,
        badge: tenant.duties_vacant > 0 ? `-${tenant.duties_vacant}` : `${filled}`,
        badgeTone: tenant.duties_vacant > 0 ? 'danger' as const : undefined,
      };
    }));

  const seatTotalsRow = computed<SegmentedBarRow | null>(() => {
    const totals = statistics.value?.totals;
    if (!totals || seatRows.value.length <= 1) {
      return null;
    }
    const filled = Math.max(0, totals.duties_total - totals.duties_vacant);

    return {
      key: 'total',
      label: $t('visak.statistics.total'),
      values: { filled, vacant: totals.duties_vacant },
      figure: `${filled} / ${totals.duties_total}`,
    };
  });

  const seatsSummary = computed(() => {
    const totals = statistics.value?.totals;
    if (!totals) {
      return '';
    }
    const filled = Math.max(0, totals.duties_total - totals.duties_vacant);
    const pct = totals.duties_total > 0 ? Math.round((filled / totals.duties_total) * 100) : 0;

    return $t('visak.statistics.seats.summary', {
      filled: String(filled),
      total: String(totals.duties_total),
      pct: String(pct),
      vacant: String(totals.duties_vacant),
    });
  });

  const seatsHeadline = computed(() => {
    const totals = statistics.value?.totals;
    if (!totals || totals.duties_total === 0) {
      return undefined;
    }
    const filled = Math.max(0, totals.duties_total - totals.duties_vacant);

    return `${Math.round((filled / totals.duties_total) * 100)}%`;
  });

  const seatsHeadlineTone = computed<ChartTone | undefined>(() => {
    const totals = statistics.value?.totals;
    if (!totals || totals.duties_total === 0) {
      return undefined;
    }
    const filled = Math.max(0, totals.duties_total - totals.duties_vacant);

    return rateTone(Math.round((filled / totals.duties_total) * 100));
  });

  const representativeSeries = computed<SegmentedBarSeries[]>(() => [
    { key: 'active_7', label: $t('visak.statistics.reps.active_7'), tone: 'success' },
    { key: 'active_8_30', label: $t('visak.statistics.reps.active_8_30'), tone: 'info' },
    { key: 'inactive_30', label: $t('visak.statistics.reps.inactive_30'), tone: 'attention' },
    { key: 'never', label: $t('visak.statistics.reps.never'), tone: 'neutral' },
  ]);

  const representativeRows = computed<SegmentedBarRow[]>(() => [...gridTenants.value]
    .filter(tenant => tenant.representatives.total > 0)
    .sort((a, b) => {
      const aRate = a.representatives.active_last_30_days / a.representatives.total;
      const bRate = b.representatives.active_last_30_days / b.representatives.total;
      return bRate - aRate || b.representatives.total - a.representatives.total;
    })
    .map(tenant => ({
      key: String(tenant.id),
      label: unitLabel(tenant.shortname),
      values: repBuckets(tenant.representatives),
      figure: `${Math.round((tenant.representatives.active_last_30_days / tenant.representatives.total) * 100)}% (${tenant.representatives.total})`,
    })));

  const representativeTotalsRow = computed<SegmentedBarRow | null>(() => {
    const totals = statistics.value?.totals.representatives;
    if (!totals || representativeRows.value.length <= 1) {
      return null;
    }

    return {
      key: 'total',
      label: $t('visak.statistics.total'),
      values: repBuckets(totals),
      figure: String(totals.total),
    };
  });

  const representativeShareSegments = computed<ShareSegment[]>(() => {
    const totals = statistics.value?.totals.representatives;
    if (!totals || totals.total === 0) {
      return [];
    }
    const buckets = repBuckets(totals);

    return [
      { key: 'active_7', label: $t('visak.statistics.reps.active_7'), value: buckets.active_7 ?? 0, tone: 'success' },
      { key: 'active_8_30', label: $t('visak.statistics.reps.active_8_30'), value: buckets.active_8_30 ?? 0, tone: 'info' },
      { key: 'inactive_30', label: $t('visak.statistics.reps.inactive_30'), value: buckets.inactive_30 ?? 0, tone: 'attention' },
      { key: 'never', label: $t('visak.statistics.reps.never'), value: buckets.never ?? 0, tone: 'neutral' },
    ];
  });

  const representativesAverageActive30Pct = computed<number | null>(() => {
    const totals = statistics.value?.totals.representatives;
    if (!totals || totals.total === 0) {
      return null;
    }

    return Math.round((totals.active_last_30_days / totals.total) * 100);
  });

  const representativesBenchmarkPct = computed<number | null>(() => {
    const totals = statistics.value?.benchmark?.representatives;
    return totals && totals.total > 0 ? Math.round((totals.active_last_30_days / totals.total) * 100) : null;
  });

  const representativesHeadline = computed(() => (
    representativesAverageActive30Pct.value !== null ? `${representativesAverageActive30Pct.value}%` : undefined
  ));

  const representativesHeadlineTone = computed<ChartTone | undefined>(() => (
    representativesAverageActive30Pct.value !== null ? rateTone(representativesAverageActive30Pct.value) : undefined
  ));

  function representativesSummary(representatives: StatisticsRepresentatives): string {
    const buckets = repBuckets(representatives);

    return $t('visak.statistics.reps.summary', {
      total: String(representatives.total),
      active_7: String(buckets.active_7),
      active_8_30: String(buckets.active_8_30),
      inactive_30: String(buckets.inactive_30),
      never: String(buckets.never),
    });
  }

  return {
    seatSeries,
    seatRows,
    seatTotalsRow,
    seatsSummary,
    seatsHeadline,
    seatsHeadlineTone,
    representativeSeries,
    representativeRows,
    representativeTotalsRow,
    representativeShareSegments,
    representativesAverageActive30Pct,
    representativesBenchmarkPct,
    representativesHeadline,
    representativesHeadlineTone,
    representativesSummary,
  };
}
