import { router, usePage } from '@inertiajs/vue3';
import { shallowMount } from '@vue/test-utils';
import { trans } from 'laravel-vue-i18n';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { computed, nextTick, ref } from 'vue';

import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import PageTabs from '@/Components/Patterns/PageTabs.vue';
import MeetingRhythm from '@/Components/Statistics/charts/MeetingRhythm.vue';
import RateProfile from '@/Components/Statistics/charts/RateProfile.vue';
import StateClusters from '@/Components/Statistics/charts/StateClusters.vue';
import UnitLine from '@/Components/Statistics/charts/UnitLine.vue';
import InstitutionStatusTrendChart from '@/Features/Admin/VisakStatistics/InstitutionStatusTrendChart.vue';
import InstitutionUnitChart from '@/Features/Admin/VisakStatistics/InstitutionUnitChart.vue';
import StatisticsFilterBar from '@/Features/Admin/VisakStatistics/StatisticsFilterBar.vue';
import StatisticsLoadState from '@/Features/Admin/VisakStatistics/StatisticsLoadState.vue';
import TenantTypeGrid from '@/Features/Admin/VisakStatistics/TenantTypeGrid.vue';
import TermStory from '@/Features/Admin/VisakStatistics/term/TermStory.vue';
import type {
  StatisticsCell,
  StatisticsComparison,
  StatisticsInstitution,
  StatisticsCoverage,
  StatisticsMeetings,
  StatisticsRecords,
  StatisticsTenant,
} from '@/Features/Admin/VisakStatistics/types';
import { useStatisticsDataset } from '@/Features/Admin/VisakStatistics/useStatisticsDataset';
import { useTenantStatusHistory } from '@/Features/Admin/VisakStatistics/useTenantStatusHistory';
import { createMockPage } from '@/tests/helpers/createMockPage';

import ShowAtstovavimasStatistika from '../ShowAtstovavimasStatistika.vue';

vi.mock('@/Features/Admin/VisakStatistics/useTenantStatusHistory');
vi.mock('@/Features/Admin/VisakStatistics/useStatisticsDataset');

const routeName = 'dashboard.atstovavimas.statistika';
const pagePath = '/mano/dashboard/atstovavimas/statistika';
const cadence = {
  id: 'term',
  label: '2025–2026',
  start_date: '2025-07-01',
  end_date: '2026-06-30',
};
const previous = {
  id: 'previous',
  label: '2024–2025',
  start_date: '2024-07-01',
  end_date: '2025-06-30',
};
const period = {
  cadence_id: cadence.id,
  label: cadence.label,
  from: cadence.start_date,
  to: '2026-03-04',
};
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
const committee: StatisticsInstitution = {
  ...metBody,
  id: 'committee',
  name: 'Studijų komitetas',
  type_id: 12,
  meetings_count: 3,
  duties_vacant: 0,
};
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
    cells: [
      councilCell,
      {
        ...councilCell,
        type_id: 12,
        meetings_count: 3,
        institutions_total: 2,
        no_info: 1,
        duties_vacant: 0,
      },
    ],
  },
  {
    id: 2,
    shortname: 'VU SA FF',
    meetings_count: 0,
    representatives,
    duties_total: 0,
    duties_vacant: 0,
    institutions: [],
    cells: [],
  },
];
const statistics: StatisticsCoverage & StatisticsMeetings = {
  period,
  total_meetings: 7,
  types,
  tenants,
  totals,
  meetings_by_type: [
    {
      type_id: 11,
      title: 'Taryba',
      total: 4,
      complete: 3,
      incomplete: 1,
      no_items: 0,
      unavailable: 0,
      in_person: 2,
      remote: 1,
      email: 1,
      unset: 0,
    },
    {
      type_id: 12,
      title: 'SPK',
      total: 3,
      complete: 2,
      incomplete: 0,
      no_items: 1,
      unavailable: 0,
      in_person: 1,
      remote: 1,
      email: 1,
      unset: 0,
    },
  ],
  formats_by_tenant: [
    { tenant_id: 1, shortname: 'VU SA IF', in_person: 3, remote: 2, email: 2, unset: 0, total: 7 },
  ],
  outcomes: {
    totals: {
      aligned: 10,
      misaligned: 1,
      mixed: 0,
      neutral: 0,
      unknown: 2,
      discussed: 5,
      deferred: 1,
    },
    by_tenant: [
      {
        tenant_id: 1,
        shortname: 'VU SA IF',
        aligned: 10,
        misaligned: 1,
        mixed: 0,
        neutral: 0,
        unknown: 2,
        discussed: 5,
        deferred: 1,
      },
    ],
    by_type: [
      {
        type_id: 11,
        title: 'Taryba',
        aligned: 10,
        misaligned: 1,
        mixed: 0,
        neutral: 0,
        unknown: 2,
        discussed: 5,
        deferred: 1,
      },
    ],
  },
  timeliness: {
    totals: { within_week: 5, late: 2, total: 7 },
    by_tenant: [{ tenant_id: 1, shortname: 'VU SA IF', within_week: 5, late: 2, total: 7 }],
  },
  activity_requests: {
    totals: { answered: 2, resolved: 1, pending: 1, expired: 0, total: 4 },
    by_tenant: [
      {
        tenant_id: 1,
        shortname: 'VU SA IF',
        answered: 2,
        resolved: 1,
        pending: 1,
        expired: 0,
        total: 4,
      },
    ],
  },
};

const votes = { aligned: 10, misaligned: 1, mixed: 0, neutral: 0, unknown: 2 };
const none = { aligned: 0, misaligned: 0, mixed: 0, neutral: 0, unknown: 0 };
const records: StatisticsRecords = {
  period,
  meetings: [
    {
      id: 'm1',
      date: '2025-09-10',
      format: 'in_person',
      institution_ids: ['council'],
      filled: false,
      votes,
      discussed: 1,
    },
    {
      id: 'm2',
      date: '2025-10-10',
      format: 'remote',
      institution_ids: ['committee'],
      filled: true,
      votes: none,
      discussed: 0,
    },
  ],
};
const comparison: StatisticsComparison = {
  period,
  rates: { met: 67, aligned: 77, timely: 71, filled: 75, active: 80 },
  averages: { units: 15, rates: { met: 60, aligned: 70, timely: 50, filled: 70, active: null } },
  previous: {
    label: '2024–2025',
    rates: { met: 50, aligned: 60, timely: 40, filled: 70 },
    meetings_count: 5,
    units: [{ tenant_id: 1, aligned: 60, votes: 12 }],
  },
};

const loadHistory = vi.fn();
const pending = ref(false);
const historyError = ref<string | null>(null);
const loadingHistory = ref(false);

function setPageQuery(query = '') {
  vi.mocked(usePage).mockReturnValue(createMockPage({}, { url: pagePath + query }));
}

type PageProps = InstanceType<typeof ShowAtstovavimasStatistika>['$props'];

function mountPage(
  props: Partial<PageProps> = {},
  state: 'ready' | 'loading' | 'empty' = 'ready',
  meetings = records.meetings,
) {
  vi.mocked(useStatisticsDataset).mockImplementation((group) => {
    const datasets = {
      coverage:
        state === 'empty'
          ? { ...statistics, totals: { ...totals, institutions_total: 0 } }
          : {
              ...statistics,
              tenants: tenants.filter((tenant) =>
                (props.selectedTenantIds ?? [1, 2]).includes(tenant.id),
              ),
            },
      meetings: state === 'empty' ? { ...statistics, total_meetings: 0 } : statistics,
      records: { period, meetings: state === 'empty' ? [] : meetings },
      comparison,
      templates: undefined,
    };
    return {
      data: ref(state === 'loading' ? undefined : datasets[group]) as never,
      failed: ref(false),
      retry: vi.fn(),
    };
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
        PageTabs: false,
        TabStrip: false,
        StatisticsPanel: false,
        InstitutionCoveragePanels: false,
        InstitutionStatusTrendPanel: false,
        ChartPanel: false,
        VotesPanel: false,
        MeetingRhythmPanel: false,
        SeatsPanel: false,
        UnitProfilePanel: false,
        StatisticsLoadState: false,
      },
    },
  });
}

function expectVisit(params: Record<string, string | number[]>) {
  expect(router.get).toHaveBeenLastCalledWith(`/mocked-route/${routeName}`, params, {
    preserveState: true,
    preserveScroll: true,
    only: [
      'period',
      'selectedTenantIds',
      'selectedTypeIds',
      'canViewStatistics',
      'canScopeStatusHistoryByType',
    ],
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
  });

  it('does not request history without units and scopes the empty state to meeting sections', () => {
    const wrapper = mountPage({ selectedTenantIds: [] }, 'empty');

    expect(loadHistory).not.toHaveBeenCalled();
    expect(wrapper.findComponent(TenantTypeGrid).exists()).toBe(false);

    setPageQuery('?view=posedziai');
    const meetings = mountPage({ selectedTenantIds: [] }, 'empty');
    expect(meetings.findAllComponents(EmptyState).map((state) => state.props('title'))).toContain(
      'visak.statistics.empty_title',
    );
    expect(meetings.find('[data-testid="votes-panel"]').exists()).toBe(false);
  });
});

describe('statistics filters', () => {
  it('starts on the whole term and keeps the selected types when switching semesters', () => {
    const wrapper = mountPage({ selectedTenantIds: [2], selectedTypeIds: [11] });
    const filters = wrapper.getComponent(StatisticsFilterBar);

    expect(filters.props('part')).toBe('whole');
    expect(filters.props('canClear')).toBe(false);
    expect(filters.props('tenants')).toEqual([
      { id: 1, shortname: 'VU SA IF' },
      { id: 2, shortname: 'VU SA FF' },
    ]);

    filters.vm.$emit('part', 'autumn');
    expectVisit({
      cadence_id: 'term',
      from: '2025-07-01',
      to: '2026-01-31',
      tenant_ids: [2],
      type_ids: [11],
    });

    filters.vm.$emit('part', 'spring');
    expectVisit({
      cadence_id: 'term',
      from: '2026-02-01',
      to: '2026-06-30',
      tenant_ids: [2],
      type_ids: [11],
    });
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
    const exportUrl = new URL(
      wrapper.get('[data-testid="statistics-export"]').attributes('href') ?? '',
      'https://www.vusa.test',
    );
    expect(exportUrl.pathname).toBe(`/mocked-route/${routeName}.export`);
    expect(Object.fromEntries(exportUrl.searchParams)).toEqual({
      cadence_id: 'term',
      from,
      to,
      tenant_ids: '2',
      type_ids: '12',
    });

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

  it('applies ticked units and types at once and drops a filter that comes back to all or none', async () => {
    setPageQuery('?type_ids%5B0%5D=12');
    const wrapper = mountPage({ selectedTypeIds: [12] });
    const filters = wrapper.getComponent(StatisticsFilterBar);

    expect(filters.props('filteredTenantIds')).toEqual([]);
    expect(filters.props('canClear')).toBe(true);
    filters.vm.$emit('tenants', [2]);
    expectVisit({ cadence_id: 'term', tenant_ids: [2], type_ids: [12] });
    filters.vm.$emit('types', [12, 11]);
    expectVisit({ cadence_id: 'term', type_ids: [12, 11] });

    const visits = vi.mocked(router.get).mock.calls.length;
    filters.vm.$emit('tenants', []);
    filters.vm.$emit('types', [12]);
    expect(router.get).toHaveBeenCalledTimes(visits);

    await wrapper.setProps({ selectedTenantIds: [1] });
    filters.vm.$emit('tenants', [1, 2]);
    expectVisit({ cadence_id: 'term', type_ids: [12] });
    filters.vm.$emit('types', []);
    expectVisit({ cadence_id: 'term', tenant_ids: [1] });
  });
});

describe('statistics navigation', () => {
  it('keeps the tab in the address and opens links to the former chapters', () => {
    const wrapper = mountPage();
    const tabs = wrapper.getComponent(PageTabs);
    expect(tabs.props()).toMatchObject({ modelValue: 'apzvalga' });

    tabs.vm.$emit('update:modelValue', 'atstovai');
    expect(router.push).toHaveBeenLastCalledWith({
      url: `${pagePath}?view=atstovai`,
      preserveState: true,
      preserveScroll: true,
    });

    window.location.hash = '#zmones';
    mountPage();
    expect(router.replace).toHaveBeenLastCalledWith({
      url: `${pagePath}?view=atstovai`,
      preserveState: true,
      preserveScroll: true,
    });
    window.location.hash = '';
  });

  it('asks only for what the open tab shows', () => {
    setPageQuery('?view=atstovai');
    mountPage();
    const needed = Object.fromEntries(
      vi
        .mocked(useStatisticsDataset)
        .mock.calls.map(([group, , enabled]) => [group, enabled.value]),
    );

    expect(needed).toEqual({
      coverage: true,
      meetings: false,
      records: false,
      comparison: false,
      templates: false,
    });
  });

  it('asks for template statistics only once a type is picked', () => {
    const wanted = () =>
      vi
        .mocked(useStatisticsDataset)
        .mock.calls.filter(([group]) => group === 'templates')
        .at(-1)![2].value;

    mountPage();
    expect(wanted()).toBe(false);
    mountPage({ selectedTypeIds: [11] });
    expect(wanted()).toBe(true);
  });

  it('sums up the filters scrolled out of view, naming only what narrows', () => {
    setPageQuery('?cadence_id=term&from=2025-07-01&to=2026-01-31&type_ids%5B0%5D=12');
    const wrapper = mountPage({ selectedTenantIds: [1], selectedTypeIds: [12] });

    const count = (label: string) =>
      trans('visak.statistics.filters_summary_count', { label, count: '1' });

    expect((wrapper.vm as unknown as { filterSummary: string }).filterSummary).toBe(
      [
        cadence.label,
        trans('visak.statistics.part.autumn'),
        count(trans('Padaliniai')),
        count(trans('visak.statistics.types_filter')),
      ].join(' · '),
    );
  });
});

describe('statistics charts', () => {
  it('compares several units and filters to the one picked', async () => {
    const wrapper = mountPage();

    expect(wrapper.findComponent(RateProfile).exists()).toBe(false);

    const grid = wrapper.getComponent(TenantTypeGrid);
    expect(grid.props('columns').map(({ id, perBody }) => [id, perBody])).toEqual([
      [11, false],
      [12, true],
    ]);
    expect(wrapper.find('[data-testid="tenants-without-institutions"]').exists()).toBe(true);

    // The per-body panel starts open, and a jump from the grid opens it again once collapsed.
    expect(wrapper.findComponent(InstitutionUnitChart).exists()).toBe(true);
    await wrapper
      .get('[data-multi-type="12"] [data-slot="statistics-panel-toggle"]')
      .trigger('click');
    expect(wrapper.findComponent(InstitutionUnitChart).exists()).toBe(false);
    grid.vm.$emit('jumpMulti', '12');
    await nextTick();
    expect(wrapper.getComponent(InstitutionUnitChart).props('rows')).toEqual([
      { key: '1', label: 'IF', institutions: [committee, unrepresented] },
    ]);

    setPageQuery('?view=posedziai');
    const line = mountPage().getComponent(UnitLine);
    expect(line.props('units')).toEqual([{ key: '1', label: 'IF', value: 77 }]);
    expect(line.props('average')).toBe(70);
    line.vm.$emit('select', '1');
    expectVisit({ cadence_id: 'term', tenant_ids: [1], view: 'posedziai' });
  });

  it('reads one unit by its institutions, beside the average and its last term', () => {
    const wrapper = mountPage({ selectedTenantIds: [1] });

    expect(wrapper.findComponent(TenantTypeGrid).exists()).toBe(false);
    expect(wrapper.findComponent(UnitLine).exists()).toBe(false);
    expect(
      wrapper
        .getComponent(RateProfile)
        .props('rates')
        .map(({ key, value, before, average }) => [key, value, before, average]),
    ).toEqual([
      ['met', 67, 50, 60],
      ['aligned', 77, 60, 70],
      ['filled', 75, 70, 70],
      ['active', 80, null, null],
    ]);

    setPageQuery('?view=posedziai');
    const meetings = mountPage({ selectedTenantIds: [1] });
    expect(
      meetings
        .getComponent(MeetingRhythm)
        .props('rows')
        .map(({ key }) => key),
    ).toEqual(['council', 'committee', 'vacant']);
    expect(
      meetings
        .getComponent(StateClusters)
        .props('groups')
        .map(({ key, figure }) => [key, figure]),
    ).toEqual([['council', '10 / 13']]);

    const fill = new URL(
      meetings.get('[data-testid="votes-open"]').attributes('href') ?? '',
      'https://www.vusa.test',
    );
    expect(Object.fromEntries(fill.searchParams)).toEqual({
      completion_status: 'incomplete',
      tenant_shortnames: 'VU SA IF',
    });
  });

  it('gives counts instead of a percentage when there are fewer than ten votes', () => {
    const few = [{ ...records.meetings[0]!, votes: { ...none, aligned: 3, unknown: 4 } }];

    const aligned = mountPage({ selectedTenantIds: [1] }, 'ready', few)
      .getComponent(RateProfile)
      .props('rates')[1];
    expect(aligned?.value).toBeNull();
    expect(aligned?.instead).toBe('3 / 7');

    setPageQuery('?view=posedziai');
    const many = mountPage({}, 'ready', few);
    expect(many.findComponent(UnitLine).exists()).toBe(false);
    expect(many.get('[data-testid="votes-panel"]').text()).toContain('3 / 7');
  });

  it('tells the term from the same filters in its own tab, which filtering keeps', async () => {
    setPageQuery('?view=eiga');
    const wrapper = mountPage({ selectedTenantIds: [1] });
    const story = wrapper.getComponent(TermStory);

    expect(story.props()).toMatchObject({
      name: 'VU SA IF',
      single: true,
      average: 70,
      tenantIds: [1],
      records: records.meetings,
    });
    expect(wrapper.findComponent(RateProfile).exists()).toBe(false);

    wrapper.getComponent(StatisticsFilterBar).vm.$emit('part', 'autumn');
    expect(vi.mocked(router.get).mock.lastCall?.[1]).toMatchObject({ view: 'eiga' });

    story.vm.$emit('close');
    expect(router.push).toHaveBeenLastCalledWith({
      url: pagePath,
      preserveState: true,
      preserveScroll: true,
    });
  });

  it('follows the page period in the status history and notes when types cannot narrow it', async () => {
    const wrapper = mountPage({ selectedTypeIds: [12], canScopeStatusHistoryByType: true });
    await nextTick();
    const trend = wrapper.getComponent(InstitutionStatusTrendChart);
    expect(loadHistory).toHaveBeenLastCalledWith(['1', '2'], period.from, period.to, false, ['12']);
    expect(wrapper.find('[data-testid="trend-all-types-note"]').exists()).toBe(false);

    await wrapper.setProps({ period: { ...period, to: '2026-01-31' } });
    expect(loadHistory).toHaveBeenLastCalledWith(['1', '2'], period.from, '2026-01-31', false, [
      '12',
    ]);

    await wrapper.setProps({ canScopeStatusHistoryByType: false });
    expect(loadHistory).toHaveBeenLastCalledWith(['1', '2'], period.from, '2026-01-31', false, []);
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
