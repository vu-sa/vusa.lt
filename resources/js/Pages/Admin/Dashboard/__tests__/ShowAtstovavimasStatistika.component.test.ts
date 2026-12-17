import { router, usePage } from '@inertiajs/vue3';
import { shallowMount } from '@vue/test-utils';
import { trans } from 'laravel-vue-i18n';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { computed, nextTick, ref } from 'vue';

import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import OverviewNumbers from '@/Components/Overview/OverviewNumbers.vue';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import OverviewChapterNav from '@/Components/Patterns/OverviewChapterNav.vue';
import RepresentativeShareBar from '@/Features/Admin/Representatives/RepresentativeShareBar.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import InstitutionStatusTrendChart from '@/Features/Admin/VisakStatistics/InstitutionStatusTrendChart.vue';
import DonutShareChart from '@/Features/Admin/VisakStatistics/DonutShareChart.vue';
import InstitutionUnitChart from '@/Features/Admin/VisakStatistics/InstitutionUnitChart.vue';
import LollipopRateChart from '@/Features/Admin/VisakStatistics/LollipopRateChart.vue';
import SegmentedBarChart from '@/Features/Admin/VisakStatistics/SegmentedBarChart.vue';
import StatisticsFilterBar from '@/Features/Admin/VisakStatistics/StatisticsFilterBar.vue';
import StatisticsPanel from '@/Features/Admin/VisakStatistics/StatisticsPanel.vue';
import StatisticsLoadState from '@/Features/Admin/VisakStatistics/StatisticsLoadState.vue';
import TenantTypeGrid from '@/Features/Admin/VisakStatistics/TenantTypeGrid.vue';
import type { StatisticsCell, StatisticsInstitution, StatisticsCoverage, StatisticsMeetings, StatisticsOverview, StatisticsTenant } from '@/Features/Admin/VisakStatistics/types';
import VerticalColumnChart from '@/Features/Admin/VisakStatistics/VerticalColumnChart.vue';
import { useStatisticsDataset } from '@/Features/Admin/VisakStatistics/useStatisticsDataset';
import { useTenantStatusHistory } from '@/Features/Admin/VisakStatistics/useTenantStatusHistory';

import ShowAtstovavimasStatistika from '../ShowAtstovavimasStatistika.vue';

vi.mock('@/Features/Admin/VisakStatistics/useTenantStatusHistory');
vi.mock('@/Features/Admin/VisakStatistics/useStatisticsDataset');

const routeName = 'dashboard.atstovavimas.statistika';
const pagePath = '/mano/dashboard/atstovavimas/statistika';
const cadence = { id: 'term', label: '2025–2026', start_date: '2025-07-01', end_date: '2026-06-30' };
const previous = { id: 'previous', label: '2024–2025', start_date: '2024-07-01', end_date: '2025-06-30' };
const period = { cadence_id: cadence.id, label: cadence.label, from: cadence.start_date, to: '2026-03-04' };
const types = [
  { id: 11, title: 'Taryba', short_name: null, per_body: false },
  { id: 12, title: 'SPK', short_name: null, per_body: true },
  { id: 13, title: 'Komisija', short_name: null, per_body: false },
];
const tenantOptions = [
  { id: '1', shortname: 'VU SA IF', type: 'padalinys' },
  { id: '2', shortname: 'VU SA FF', type: 'padalinys' },
];

const representatives = {
  total: 5,
  active_last_30_days: 4,
  active_last_7_days: 2,
  active_8_to_30_days: 2,
  inactive_over_30_days: 0,
  never_logged_in: 1,
};
const totals = {
  meetings_count: 7,
  joint_meetings_count: 0,
  institutions_total: 3,
  met: 2,
  declared_none: 0,
  no_info: 1,
  duties_total: 4,
  duties_vacant: 1,
  representatives,
};
const metBody: StatisticsInstitution = {
  id: 'council',
  name: 'Fakulteto taryba',
  type_id: 11,
  state: 'met',
  meetings_count: 4,
  active_representatives: 1,
  duties_total: 2,
  duties_vacant: 1,
};
const committee: StatisticsInstitution = { ...metBody, id: 'committee', name: 'Studijų komitetas', type_id: 12, meetings_count: 3, duties_vacant: 0 };
const unrepresented: StatisticsInstitution = {
  ...committee,
  id: 'vacant',
  state: 'no_info',
  meetings_count: 0,
  active_representatives: 0,
  duties_total: 0,
};
const councilCell: StatisticsCell = {
  type_id: 11,
  state: 'met',
  meetings_count: 4,
  institutions_total: 1,
  met: 1,
  declared_none: 0,
  no_info: 0,
  duties_total: 2,
  duties_vacant: 1,
};
const tenants: StatisticsTenant[] = [
  {
    id: 1,
    shortname: 'VU SA IF',
    meetings_count: 7,
    representatives,
    duties_total: 4,
    duties_vacant: 1,
    institutions: [metBody, committee, unrepresented],
    cells: [councilCell, { ...councilCell, type_id: 12, meetings_count: 3, institutions_total: 2, no_info: 1, duties_vacant: 0 }],
  },
  { id: 2, shortname: 'VU SA FF', meetings_count: 0, representatives, duties_total: 0, duties_vacant: 0, institutions: [], cells: [] },
];
const statistics: StatisticsCoverage & StatisticsMeetings = {
  period,
  total_meetings: 7,
  types,
  tenants,
  totals,
  meetings_by_type: [
    { type_id: 11, title: 'Taryba', total: 4, complete: 3, incomplete: 1, no_items: 0, unavailable: 0, in_person: 2, remote: 1, email: 1, unset: 0 },
    { type_id: 12, title: 'SPK', total: 3, complete: 2, incomplete: 0, no_items: 1, unavailable: 0, in_person: 1, remote: 1, email: 1, unset: 0 },
  ],
  formats_by_tenant: [
    { tenant_id: 1, shortname: 'VU SA IF', in_person: 3, remote: 2, email: 2, unset: 0, total: 7 },
  ],
  outcomes: {
    totals: { aligned: 10, misaligned: 1, mixed: 0, neutral: 0, unknown: 2, discussed: 5, deferred: 1 },
    by_tenant: [{ tenant_id: 1, shortname: 'VU SA IF', aligned: 10, misaligned: 1, mixed: 0, neutral: 0, unknown: 2, discussed: 5, deferred: 1 }],
    by_type: [{ type_id: 11, title: 'Taryba', aligned: 10, misaligned: 1, mixed: 0, neutral: 0, unknown: 2, discussed: 5, deferred: 1 }],
  },
  timeliness: {
    totals: { within_week: 5, late: 2, total: 7 },
    by_tenant: [{ tenant_id: 1, shortname: 'VU SA IF', within_week: 5, late: 2, total: 7 }],
  },
  activity_requests: {
    totals: { answered: 2, resolved: 1, pending: 1, expired: 0, total: 4 },
    by_tenant: [{ tenant_id: 1, shortname: 'VU SA IF', answered: 2, resolved: 1, pending: 1, expired: 0, total: 4 }],
  },
  // Every unit the reader may see: the average line, unlike the selection's own 71% and 80%.
  benchmark: { timeliness: { within_week: 5, late: 5, total: 10 }, representatives: null },
};

const loadHistory = vi.fn();
const pending = ref(false);
const historyError = ref<string | null>(null);
const loadingHistory = ref(false);

function setPageQuery(query = '') {
  vi.mocked(usePage).mockReturnValue(createMockPage({}, { url: pagePath + query }));
}

type PageProps = InstanceType<typeof ShowAtstovavimasStatistika>['$props'];

function mountPage(props: Partial<PageProps> = {}, state: 'ready' | 'loading' | 'empty' = 'ready') {
  const overview: StatisticsOverview = {
    period,
    totals: state === 'empty' ? { ...totals, institutions_total: 0 } : totals,
    tenants: tenants.map(tenant => ({ ...tenant, institutions_total: tenant.institutions.length })),
    benchmark: { timeliness: null, representatives: { ...representatives, total: 10, active_last_30_days: 3 } },
  };
  vi.mocked(useStatisticsDataset).mockImplementation((group) => {
    const datasets = {
      overview,
      coverage: state === 'empty' ? { ...statistics, totals: { ...totals, institutions_total: 0 } } : statistics,
      meetings: state === 'empty' ? { ...statistics, total_meetings: 0 } : statistics,
    };
    return { data: ref(state === 'loading' ? undefined : datasets[group]) as never, failed: ref(false), retry: vi.fn() };
  });
  return shallowMount(ShowAtstovavimasStatistika, {
    props: {
      canViewStatistics: true,
      canScopeStatusHistoryByType: true,
      tenantOptions,
      selectedTenantIds: [1, 2],
      cadenceOptions: [cadence, previous],
      period,
      typeOptions: types,
      selectedTypeIds: [],
      ...props,
    },
    global: {
      renderStubDefaultSlot: true,
      stubs: {
        OverviewPage: { template: '<main><slot name="actions" /><slot /></main>' },
        StatisticsPanel: false,
        InstitutionCoveragePanels: false,
        InstitutionStatusTrendPanel: false,
        MeetingsByTypePanel: false,
        MeetingFormatsPanel: false,
        MeetingOutcomesPanel: false,
        MeetingQualityPanel: false,
        RepresentativeSeatsPanel: false,
        RepresentativeActivityPanel: false,
        StatisticsLoadState: false,
      },
    },
  });
}

function expectVisit(params: Record<string, string | number[]>) {
  expect(router.get).toHaveBeenLastCalledWith(`/mocked-route/${routeName}`, params, {
    preserveState: true,
    preserveScroll: true,
    only: ['period', 'selectedTenantIds', 'selectedTypeIds', 'canViewStatistics', 'canScopeStatusHistoryByType'],
  });
}

beforeEach(() => {
  vi.clearAllMocks();
  setPageQuery();

  pending.value = false;
  historyError.value = null;
  loadingHistory.value = false;
  vi.mocked(useTenantStatusHistory).mockReturnValue({
    load: loadHistory,
    data: computed(() => null),
    missingDates: computed(() => []),
    baselineDate: computed(() => null),
    loaded: computed(() => false),
    pending: computed(() => pending.value),
    error: computed(() => historyError.value),
    isFetching: computed(() => loadingHistory.value),
  });
});

afterEach(() => {
  vi.mocked(usePage).mockReset();
});

describe('statistics access and loading', () => {
  it('shows the access message without filters, export or a history request', () => {
    const wrapper = mountPage({ canViewStatistics: false });

    expect(wrapper.find('[data-testid="statistics-no-access"]').exists()).toBe(true);
    expect(wrapper.findComponent(StatisticsFilterBar).exists()).toBe(false);
    expect(wrapper.findComponent(InstitutionStatusTrendChart).exists()).toBe(false);
    expect(wrapper.find('[data-testid="statistics-export"]').exists()).toBe(false);
    expect(wrapper.getComponent(OverviewPage).props('lead')).toBeUndefined();
    expect(loadHistory).not.toHaveBeenCalled();
  });

  it('provides a skeleton while statistics load', () => {
    const wrapper = mountPage({}, 'loading');

    expect(wrapper.findComponent(StatisticsLoadState).exists()).toBe(true);
    expect(wrapper.findComponent(OverviewNumbers).exists()).toBe(false);
  });

  it('does not request history without units and scopes the empty state to meeting sections', () => {
    const wrapper = mountPage({ selectedTenantIds: [] }, 'empty');

    expect(loadHistory).not.toHaveBeenCalled();
    expect(wrapper.findAllComponents(EmptyState).map(state => state.props('title'))).toContain('visak.statistics.empty_title');
    expect(wrapper.findComponent(TenantTypeGrid).exists()).toBe(false);
    expect(wrapper.find('[data-testid="meetings-by-type-chart"]').exists()).toBe(false);
  });
});

describe('statistics filters', () => {
  it('starts on the whole term and keeps the selected types when switching semesters', () => {
    const wrapper = mountPage({ selectedTenantIds: [2], selectedTypeIds: [11] });
    const filters = wrapper.getComponent(StatisticsFilterBar);

    expect(filters.props('part')).toBe('whole');
    expect(filters.props('canClear')).toBe(false);
    expect(filters.props('tenants')).toEqual([{ id: 1, shortname: 'VU SA IF' }, { id: 2, shortname: 'VU SA FF' }]);

    filters.vm.$emit('part', 'autumn');
    expectVisit({ cadence_id: 'term', from: '2025-07-01', to: '2026-01-31', tenant_ids: [2], type_ids: [11] });

    filters.vm.$emit('part', 'spring');
    expectVisit({ cadence_id: 'term', from: '2026-02-01', to: '2026-06-30', tenant_ids: [2], type_ids: [11] });
  });

  it.each([
    ['autumn', '2025-07-01', '2026-01-31'],
    ['spring', '2026-02-01', '2026-06-30'],
  ])('restores the requested %s range and uses it for export', (part, from, to) => {
    setPageQuery(`?from=${from}&to=${to}`);
    const wrapper = mountPage({ selectedTenantIds: [2], selectedTypeIds: [12] });
    const filters = wrapper.getComponent(StatisticsFilterBar);

    expect(filters.props('part')).toBe(part);
    expect(filters.props('canClear')).toBe(true);
    const exportUrl = new URL(wrapper.get('[data-testid="statistics-export"]').attributes('href') ?? '', 'https://www.vusa.test');
    expect(exportUrl.pathname).toBe(`/mocked-route/${routeName}.export`);
    expect(Object.fromEntries(exportUrl.searchParams)).toEqual({ cadence_id: 'term', from, to, tenant_ids: '2', type_ids: '12' });

    filters.vm.$emit('part', 'whole');
    expectVisit({ cadence_id: 'term', tenant_ids: [2], type_ids: [12] });
    filters.vm.$emit('cadence', previous.id);
    expectVisit({ cadence_id: 'previous', tenant_ids: [2], type_ids: [12] });
    filters.vm.$emit('clear');
    expectVisit({});
  });

  it('leaves the date range alone when there is no selected term', () => {
    const wrapper = mountPage({ period: { ...period, cadence_id: null } });

    wrapper.getComponent(StatisticsFilterBar).vm.$emit('part', 'spring');
    expect(router.get).not.toHaveBeenCalled();
  });

  it('narrows from everything ticked and drops a filter that comes back to all or none', async () => {
    setPageQuery('?type_ids%5B0%5D=12');
    const wrapper = mountPage({ selectedTypeIds: [12] });
    const filters = wrapper.getComponent(StatisticsFilterBar);

    expect(filters.props('filteredTenantIds')).toEqual([]);
    expect(filters.props('canClear')).toBe(true);
    filters.vm.$emit('toggleTenant', 1);
    expectVisit({ cadence_id: 'term', tenant_ids: [2], type_ids: [12] });
    filters.vm.$emit('toggleType', 11);
    expectVisit({ cadence_id: 'term', type_ids: [12, 11] });

    await wrapper.setProps({ selectedTenantIds: [1] });
    filters.vm.$emit('toggleTenant', 1);
    expectVisit({ cadence_id: 'term', type_ids: [12] });
    filters.vm.$emit('toggleType', 12);
    expectVisit({ cadence_id: 'term', tenant_ids: [1] });
    filters.vm.$emit('allTenants');
    expectVisit({ cadence_id: 'term', type_ids: [12] });

    await wrapper.setProps({ selectedTypeIds: [] });
    filters.vm.$emit('toggleType', 13);
    expectVisit({ cadence_id: 'term', tenant_ids: [1], type_ids: [11, 12] });
  });
});

describe('statistics navigation', () => {
  it('renders jump links and chapter anchors before the data arrives', () => {
    const wrapper = mountPage({}, 'loading');
    const chapters = wrapper.getComponent(OverviewChapterNav).props('chapters');
    const ids = chapters.map(chapter => chapter.id);

    expect(ids).toEqual(['aprepties', 'posedziai', 'zmones', 'tendencija']);
    for (const chapter of chapters) {
      expect(wrapper.find(`#${chapter.id}`).exists()).toBe(true);
      expect(wrapper.get(`#${chapter.id}-heading`).text()).toBe(chapter.label);
    }
  });

  it('sums up the filters scrolled out of view, naming only what narrows', () => {
    setPageQuery('?cadence_id=term&from=2025-07-01&to=2026-01-31&type_ids%5B0%5D=12');
    const wrapper = mountPage({ selectedTenantIds: [1], selectedTypeIds: [12] });

    const count = (label: string) => trans('visak.statistics.filters_summary_count', { label, count: '1' });

    expect((wrapper.vm as unknown as { filterSummary: string }).filterSummary)
      .toBe([cadence.label, trans('visak.statistics.part.autumn'), count(trans('Padaliniai')), count(trans('visak.statistics.types_filter'))].join(' · '));
  });
});

describe('statistics charts', () => {
  it('passes reconciled data, collapsible SPK, filter-aware KPI links, and varied dashboard charts', async () => {
    const wrapper = mountPage({ selectedTenantIds: [1] });

    const numbers = wrapper.getComponent(OverviewNumbers).props('numbers');
    expect(numbers.map(({ key, value }) => [key, value]))
      .toEqual([['meetings', 7], ['institutions', 2], ['active', 4], ['coverage', 3]]);
    expect(new URL(numbers[0]?.href ?? '', 'https://www.vusa.test').searchParams.get('tenant_shortnames')).toBe('VU SA IF');
    expect(new URL(numbers[1]?.href ?? '', 'https://www.vusa.test').searchParams.get('tenant_shortname')).toBe('VU SA IF');

    const grid = wrapper.getComponent(TenantTypeGrid);
    expect(grid.props('viewMode')).toBe('summed');
    expect(grid.props('colorMode')).toBe('period');
    expect(grid.props('columns')).toEqual([
      { id: 11, title: 'Taryba', shortName: null, perBody: false },
      { id: 12, title: 'SPK', shortName: null, perBody: true },
    ]);
    expect(grid.props('tenants').map(({ id }) => id)).toEqual([1]);
    expect(wrapper.find('[data-testid="tenants-without-institutions"]').exists()).toBe(true);

    // Per-body SPK panel starts collapsed and expands when jumped to from the matrix popover.
    expect(wrapper.findComponent(InstitutionUnitChart).exists()).toBe(false);
    grid.vm.$emit('jumpMulti', '12');
    await nextTick();
    const perBody = wrapper.getComponent(InstitutionUnitChart);
    expect(perBody.props('label')).toBe('SPK');
    expect(perBody.props('rows')).toEqual([{ key: '1', label: 'IF', institutions: [committee, unrepresented] }]);

    // Varied chart mix: horizontal bar (meetings_by_type), donut (formats), vertical columns (outcomes, seats, reps), lollipop (timeliness), share bar (reps).
    expect(wrapper.findAllComponents(SegmentedBarChart)).toHaveLength(1);
    expect(wrapper.findComponent(DonutShareChart).exists()).toBe(true);
    expect(wrapper.findComponent(LollipopRateChart).exists()).toBe(true);
    expect(wrapper.findAllComponents(VerticalColumnChart)).toHaveLength(3);
    expect(wrapper.findComponent(RepresentativeShareBar).exists()).toBe(true);
    expect(wrapper.find('[data-testid="reps-live-note"]').exists()).toBe(true);

    const panelsWithSummary = wrapper.findAllComponents(StatisticsPanel).filter(panel => Boolean(panel.props('summary')));
    expect(panelsWithSummary.length).toBeGreaterThanOrEqual(8);
    // The summaries are for screen readers; the charts print the same figures.
    expect(wrapper.findAll('[data-testid="chart-summary"]').every(caption => caption.classes('sr-only'))).toBe(true);

    // A narrowed selection is measured against every unit's average, not its own.
    expect(wrapper.getComponent(LollipopRateChart).props('averagePct')).toBe(50);
    expect(wrapper.findAllComponents(VerticalColumnChart).find(chart => chart.props('mode') === 'normalized')?.props('referenceValue')).toBe(30);
  });

  it('reloads history with selectedTypeIds when allowed and shows a note when unit-scoped', async () => {
    const wrapper = mountPage({ selectedTypeIds: [12], canScopeStatusHistoryByType: true });
    await nextTick();
    const trend = wrapper.getComponent(InstitutionStatusTrendChart);
    expect(loadHistory).toHaveBeenLastCalledWith(['1', '2'], 90, false, ['12']);
    expect(wrapper.find('[data-testid="trend-all-types-note"]').exists()).toBe(false);

    trend.vm.$emit('update:days', 30);
    await nextTick();
    expect(trend.props('days')).toBe(30);
    expect(loadHistory).toHaveBeenLastCalledWith(['1', '2'], 30, false, ['12']);

    await wrapper.setProps({ canScopeStatusHistoryByType: false });
    expect(loadHistory).toHaveBeenLastCalledWith(['1', '2'], 30, false, []);
    expect(wrapper.find('[data-testid="trend-all-types-note"]').exists()).toBe(true);

    pending.value = true;
    loadingHistory.value = true;
    await nextTick();
    expect(trend.props('loading')).toBe(true);
    expect(wrapper.get('[role="status"]').text()).toBe('metrics.history.pending');

    pending.value = false;
    loadingHistory.value = false;
    historyError.value = 'Offline';
    await nextTick();
    expect(wrapper.get('[role="alert"]').text()).toBe('common.request_failed');
    expect(wrapper.find('[role="status"]').exists()).toBe(false);
  });
});
