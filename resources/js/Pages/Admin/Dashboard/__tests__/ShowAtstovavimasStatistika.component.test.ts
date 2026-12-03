import { router, usePage } from '@inertiajs/vue3';
import { shallowMount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { computed, nextTick, ref } from 'vue';

import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import OverviewChart from '@/Components/Overview/OverviewChart.vue';
import OverviewNumbers from '@/Components/Overview/OverviewNumbers.vue';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';

import InstitutionStatusTrendChart from '../Components/InstitutionStatusTrendChart.vue';
import InstitutionUnitChart from '../Components/Statistics/InstitutionUnitChart.vue';
import StatisticsFilterBar from '../Components/Statistics/StatisticsFilterBar.vue';
import StatisticsSkeleton from '../Components/Statistics/StatisticsSkeleton.vue';
import StatsBarChart from '../Components/Statistics/StatsBarChart.vue';
import TenantTypeGrid from '../Components/Statistics/TenantTypeGrid.vue';
import type { StatisticsCell, StatisticsInstitution, StatisticsTenant } from '../Components/Statistics/types';
import { useTenantStatusHistory } from '../Composables/useTenantStatusHistory';
import ShowAtstovavimasStatistika from '../ShowAtstovavimasStatistika.vue';

vi.mock('../Composables/useTenantStatusHistory');

const routeName = 'dashboard.atstovavimas.statistika';
const pagePath = '/mano/dashboard/atstovavimas/statistika';
const cadence = { id: 'term', label: '2025–2026', start_date: '2025-07-01', end_date: '2026-06-30' };
const previous = { id: 'previous', label: '2024–2025', start_date: '2024-07-01', end_date: '2025-06-30' };
const period = { cadence_id: cadence.id, label: cadence.label, from: cadence.start_date, to: '2026-03-04' };
const types = [
  { id: 11, title: 'Taryba', per_body: false },
  { id: 12, title: 'SPK', per_body: true },
  { id: 13, title: 'Komisija', per_body: false },
];
const tenantOptions = [
  { id: '1', shortname: 'VU SA IF', type: 'padalinys' },
  { id: '2', shortname: 'VU SA FF', type: 'padalinys' },
];

const representatives = { total: 5, active_last_30_days: 4, active_last_7_days: 2, never_logged_in: 1 };
const totals = {
  meetings_count: 7, institutions_total: 3, met: 2, declared_none: 0, no_info: 1,
  duties_total: 4, duties_vacant: 1, representatives,
};
const metBody: StatisticsInstitution = {
  id: 'council', name: 'Fakulteto taryba', type_id: 11, state: 'met', meetings_count: 4,
  active_representatives: 1, duties_total: 2, duties_vacant: 1,
};
const committee: StatisticsInstitution = { ...metBody, id: 'committee', name: 'Studijų komitetas', type_id: 12, meetings_count: 3, duties_vacant: 0 };
const unrepresented: StatisticsInstitution = {
  ...committee, id: 'vacant', state: 'no_info', meetings_count: 0, active_representatives: 0, duties_total: 0,
};
const councilCell: StatisticsCell = {
  type_id: 11, state: 'met', meetings_count: 4, institutions_total: 1, met: 1, declared_none: 0, no_info: 0,
  duties_total: 2, duties_vacant: 1,
};
const tenants: StatisticsTenant[] = [
  {
    id: 1, shortname: 'VU SA IF', representatives, duties_total: 4, duties_vacant: 1,
    institutions: [metBody, committee, unrepresented],
    cells: [councilCell, { ...councilCell, type_id: 12, meetings_count: 3, institutions_total: 2, no_info: 1, duties_vacant: 0 }],
  },
  { id: 2, shortname: 'VU SA FF', representatives, duties_total: 0, duties_vacant: 0, institutions: [], cells: [] },
];
const statistics = { period, types, tenants, totals };

const loadHistory = vi.fn();
const pending = ref(false);
const historyError = ref<string | null>(null);
const loadingHistory = ref(false);

function setPageQuery(query = '') {
  vi.mocked(usePage).mockReturnValue(createMockPage({}, { url: pagePath + query }));
}

type PageProps = InstanceType<typeof ShowAtstovavimasStatistika>['$props'];

function mountPage(props: Partial<PageProps> = {}, deferred = false) {
  return shallowMount(ShowAtstovavimasStatistika, {
    props: {
      canViewStatistics: true,
      tenantOptions,
      selectedTenantIds: [1, 2],
      cadenceOptions: [cadence, previous],
      period,
      typeOptions: types,
      selectedTypeIds: [],
      statistics,
      ...props,
    },
    global: {
      renderStubDefaultSlot: true,
      stubs: {
        OverviewPage: { template: '<main><slot name="actions" /><slot /></main>' },
        ...(deferred ? { InertiaDeferred: { template: '<div><slot name="fallback" /></div>' } } : {}),
      },
    },
  });
}

function expectVisit(params: Record<string, string | number[]>) {
  expect(router.get).toHaveBeenLastCalledWith(`/mocked-route/${routeName}`, params, {
    preserveState: true,
    only: ['statistics', 'period', 'selectedTenantIds', 'selectedTypeIds'],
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

afterEach(() => vi.mocked(usePage).mockReset());

describe('statistics access and loading', () => {
  it('shows the access message without filters, export or a history request', () => {
    const wrapper = mountPage({ canViewStatistics: false, statistics: undefined });

    expect(wrapper.find('[data-testid="statistics-no-access"]').exists()).toBe(true);
    expect(wrapper.findComponent(StatisticsFilterBar).exists()).toBe(false);
    expect(wrapper.findComponent(InstitutionStatusTrendChart).exists()).toBe(false);
    expect(wrapper.find('[data-testid="statistics-export"]').exists()).toBe(false);
    expect(wrapper.getComponent(OverviewPage).props('lead')).toBeUndefined();
    expect(loadHistory).not.toHaveBeenCalled();
  });

  it('provides a skeleton while the statistics are deferred', () => {
    const wrapper = mountPage({ statistics: undefined }, true);

    expect(wrapper.findComponent(StatisticsSkeleton).exists()).toBe(true);
    expect(wrapper.findComponent(OverviewNumbers).exists()).toBe(false);
  });

  it('does not request history without units and reports when there are no meetings', () => {
    const wrapper = mountPage({
      selectedTenantIds: [],
      statistics: { ...statistics, tenants: [], totals: { ...totals, meetings_count: 0 } },
    });

    expect(loadHistory).not.toHaveBeenCalled();
    expect(wrapper.getComponent(EmptyState).props('title')).toBe('visak.statistics.empty_title');
    expect(wrapper.findComponent(TenantTypeGrid).exists()).toBe(false);
    expect(wrapper.getComponent(OverviewChart).props('summary')).toBe('visak.statistics.empty_title');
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

  it('adds filters from the all-units view and omits the last filter when removed', async () => {
    setPageQuery('?type_ids%5B0%5D=12');
    const wrapper = mountPage({ selectedTypeIds: [12] });
    const filters = wrapper.getComponent(StatisticsFilterBar);

    expect(filters.props('filteredTenantIds')).toEqual([]);
    expect(filters.props('canClear')).toBe(true);
    filters.vm.$emit('toggleTenant', 1);
    expectVisit({ cadence_id: 'term', tenant_ids: [1], type_ids: [12] });
    filters.vm.$emit('toggleType', 11);
    expectVisit({ cadence_id: 'term', type_ids: [12, 11] });

    await wrapper.setProps({ selectedTenantIds: [1] });
    filters.vm.$emit('toggleTenant', 1);
    expectVisit({ cadence_id: 'term', type_ids: [12] });
    filters.vm.$emit('toggleType', 12);
    expectVisit({ cadence_id: 'term', tenant_ids: [1] });
  });
});

describe('statistics charts', () => {
  it('passes period totals, represented units and per-body rows to their respective charts', () => {
    const wrapper = mountPage();

    expect(wrapper.getComponent(OverviewNumbers).props('numbers').map(({ key, value }) => [key, value]))
      .toEqual([['meetings', 7], ['institutions', 2], ['active', 4], ['vacant', 1]]);
    const grid = wrapper.getComponent(TenantTypeGrid);
    expect(grid.props('columns')).toEqual([{ id: 11, title: 'Taryba' }]);
    expect(grid.props('tenants').map(({ id }) => id)).toEqual([1]);
    expect(wrapper.find('[data-testid="tenants-without-institutions"]').exists()).toBe(true);

    const perBody = wrapper.getComponent(InstitutionUnitChart);
    expect(perBody.props('label')).toBe('SPK');
    expect(perBody.props('rows')).toEqual([{ key: '1', label: 'IF', institutions: [committee, unrepresented] }]);

    const [meetings, reps] = wrapper.findAllComponents(StatsBarChart);
    expect(meetings!.props('data')).toEqual([
      { key: '11', label: 'Taryba', value: 4 },
      { key: '12', label: 'SPK', value: 3 },
    ]);
    expect(reps!.props('data').map(({ key, value }) => [key, value]))
      .toEqual([['total', 5], ['active_30', 4], ['active_7', 2], ['never', 1]]);
    expect(wrapper.findAllComponents(OverviewChart).map(chart => chart.props('summary'))).toEqual([
      'visak.statistics.multi_summary',
      'visak.statistics.meetings_by_type_summary',
      'visak.statistics.reps.summary',
    ]);
  });

  it('summarizes meetings held by bodies with no child type', () => {
    const rootBody = { ...metBody, type_id: null };
    const wrapper = mountPage({
      statistics: {
        ...statistics,
        tenants: [{ ...tenants[0]!, cells: [], institutions: [rootBody] }],
        totals: { ...totals, meetings_count: 4 },
      },
    });

    expect(wrapper.getComponent(TenantTypeGrid).props('columns')).toEqual([{ id: null, title: 'visak.statistics.other_type' }]);
    expect(wrapper.findComponent(InstitutionUnitChart).exists()).toBe(false);
    expect(wrapper.getComponent(OverviewChart).props('summary')).toBe('visak.statistics.meetings_untyped_summary');
  });

  it('reloads history for a new chart range or unit and surfaces the request state', async () => {
    const wrapper = mountPage();
    const trend = wrapper.getComponent(InstitutionStatusTrendChart);
    expect(loadHistory).toHaveBeenLastCalledWith(['1', '2'], 90);

    trend.vm.$emit('update:days', 30);
    await nextTick();
    expect(trend.props('days')).toBe(30);
    expect(loadHistory).toHaveBeenLastCalledWith(['1', '2'], 30);

    await wrapper.setProps({ selectedTenantIds: [2] });
    expect(loadHistory).toHaveBeenLastCalledWith(['2'], 30);

    pending.value = true;
    loadingHistory.value = true;
    await nextTick();
    expect(trend.props('loading')).toBe(true);
    expect(wrapper.get('[role="status"]').text()).toBe('metrics.history.pending');

    pending.value = false;
    loadingHistory.value = false;
    historyError.value = 'Offline';
    await nextTick();
    expect(wrapper.get('[role="alert"]').text()).toBe('metrics.history.error');
    expect(wrapper.find('[role="status"]').exists()).toBe(false);
  });
});
