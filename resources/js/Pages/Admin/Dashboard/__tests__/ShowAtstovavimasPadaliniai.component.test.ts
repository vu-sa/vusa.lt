import { mount } from '@vue/test-utils';
import type * as VueUse from '@vueuse/core';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { computed, nextTick, ref } from 'vue';

import ShowAtstovavimasPadaliniai from '@/Pages/Admin/Dashboard/ShowAtstovavimasPadaliniai.vue';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';
import { InstitutionScope } from '@/Types/enums';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

const tenantInstitution = (id: string, priority: number) => ({
  id,
  name: `Institucija ${id}`,
  tenant_id: '1',
  types: [{ id: priority === 0 ? '11' : '12' }],
  activity_status: {
    status: 'overdue',
    requires_action: true,
    priority,
    effective_days_since_activity: 40,
  },
});

const tenantLoaded = ref(true);
const selectedTenants = ref(['1']);
const loadedTenantIds = ref(['1']);

vi.mock('@/Pages/Admin/Dashboard/Composables/useTimelineFilters', () => ({
  provideTimelineFilters: () => ({
    selectedTenantForGantt: ref(['1']),
    selectedStatsTenants: selectedTenants,
    setSelectedTenants: vi.fn(),
    setSelectedStatsTenants: vi.fn(),
    tenantInstitutionsLoading: ref(false),
    tenantInstitutionsLoaded: ref(false),
  }),
}));

vi.mock('@/Pages/Admin/Dashboard/Composables/useAtstovavimasActions', () => ({
  useAtstovavimasActions: () => ({
    showCreateCheckIn: ref(null),
    onGapCreateMeeting: vi.fn(),
    onGapCreateCheckIn: vi.fn(),
  }),
}));

vi.mock('@/Pages/Admin/Dashboard/Composables/useGanttChartData', () => ({
  useGanttChartData: () => ({
    formattedTenantInstitutions: ref([]),
    tenantMeetings: ref([]),
    tenantGaps: ref([]),
    tenantInstitutions: ref([]),
    tenantInstitutionHasActivity: ref({}),
    tenantDutyMembers: ref([]),
    tenantInactivePeriods: ref([]),
    getInstitutionPeriodicity: () => ({}),
    getTenantNames: () => ({ 1: 'VU SA 1', 2: 'VU SA 2' }),
  }),
}));

vi.mock('@/Components/Graphs/composables/useGanttSettings', () => ({
  provideGanttSettings: vi.fn(),
}));

const viewport = vi.hoisted(() => ({
  wide: { value: true },
  observers: [] as Array<(entries: Array<{ isIntersecting: boolean }>) => void>,
}));

vi.mock('@vueuse/core', async (importOriginal) => {
  const { ref: vueRef } = await import('vue');
  viewport.wide = vueRef(true);

  return {
    ...(await importOriginal<typeof VueUse>()),
    useMediaQuery: (query: string) =>
      query === '(min-width: 48rem)' ? viewport.wide : computed(() => false),
    useIntersectionObserver: (
      _target: unknown,
      callback: (entries: Array<{ isIntersecting: boolean }>) => void,
    ) => {
      viewport.observers.push(callback);
    },
  };
});

const showEverything = async () => {
  viewport.observers.forEach((callback) => callback([{ isIntersecting: true }]));
  await nextTick();
};

const ganttRowsLoad = vi.fn();
const statsLoad = vi.fn();
const metricsLoad = vi.fn();
const loadedTypeKey = ref('');

vi.mock('@/Pages/Admin/Dashboard/Composables/useTenantTimelineData', () => ({
  useTenantTimelineData: (routeName?: string) => {
    if (routeName === 'api.v1.admin.visak.repMetrics') {
      return {
        loadedResult: ref(null),
        isFetching: ref(false),
        error: ref(null),
        load: metricsLoad,
      };
    }
    if (routeName) {
      return {
        data: ref([]),
        isFetching: ref(false),
        loadedResult: ref({ tenantKey: '', data: [] }),
        load: routeName === 'api.v1.admin.visak.gantt' ? ganttRowsLoad : vi.fn(),
      };
    }

    return {
      loadedResult: computed(() => {
        if (!tenantLoaded.value) return null;

        return {
          tenantKey: [...loadedTenantIds.value].sort().join(','),
          typeKey: loadedTypeKey.value,
          data: {
            representative_activity: {
              stats: { total: 8, activeLast7Days: 2, activeLast30Days: 5, neverLoggedIn: 1 },
            },
            institutions: [
              ...Array.from({ length: 7 }, (_, i) => tenantInstitution(String(i + 1), i)),
              { ...tenantInstitution('excluded', 99), in_summary: false },
            ],
          },
        };
      }),
      isFetching: ref(false),
      error: ref(null),
      load: (ids: string[], force: boolean, typeIds: string[]) => {
        statsLoad(ids, force, typeIds);
        loadedTenantIds.value = ids;
        loadedTypeKey.value = typeIds.join(',');
      },
    };
  },
}));

vi.mock('@/Pages/Admin/Dashboard/Composables/useTenantMeetings', () => ({
  useTenantMeetings: () => ({
    meetings: ref([]),
    loadingSegments: ref([]),
    lastError: ref(null),
    retry: vi.fn(),
    isFetching: ref(false),
    ensureRange: vi.fn(),
    reset: vi.fn(),
    refresh: vi.fn(() => Promise.resolve()),
  }),
}));

vi.mock('@/Composables/useFeatureSpotlight', () => ({
  useFeatureSpotlight: () => ({ isDismissed: ref(true), dismiss: vi.fn() }),
}));

const openActionWindow = vi.fn();
vi.mock('@/Composables/useActionWindow', () => ({
  useActionWindow: () => ({ isOpen: ref(false), open: openActionWindow }),
}));

const marker = (name: string) => ({ name, template: `<div data-testid="${name}" />` });

const stubs = {
  ...commonStubs,
  InstitutionsNeedingAttention: {
    name: 'InstitutionsNeedingAttention',
    props: { institutions: Array, limit: Number, title: String, href: String },
    template: '<div data-testid="attention" />',
  },
  TenantTimelineSection: marker('tenant-timeline'),
  TimelineGanttSkeleton: marker('timeline-skeleton'),
  MultiSelect: marker('institution-type-picker'),
  TenantScopeSelector: {
    name: 'TenantScopeSelector',
    props: ['tenants', 'label'],
    template: '<div data-testid="tenant-scope-selector" />',
  },
  AddCheckInDialog: marker('check-in'),
  WorkspaceSectionTiles: marker('section-tiles'),
};

const managed = [
  { id: '1', shortname: 'VU SA 1', type: 'padalinys' },
  { id: '2', shortname: 'VU SA 2', type: 'padalinys' },
];
const everyPadalinys = [...managed, { id: '3', shortname: 'VU SA 3', type: 'padalinys' }];

function createWrapper(
  canViewTenantTasks = true,
  statsTenants = managed,
  canScopeByInstitutionType = false,
) {
  return mount(ShowAtstovavimasPadaliniai, {
    props: {
      statsTenants,
      ganttTenants: everyPadalinys,
      defaultGanttTenantIds: ['1'],
      canViewTenantTasks,
      canScopeByInstitutionType,
    },
    global: { stubs },
  });
}

let wrapper: ReturnType<typeof mount>;

beforeEach(() => {
  viewport.wide.value = true;
  viewport.observers.length = 0;
  ganttRowsLoad.mockClear();
  statsLoad.mockClear();
  metricsLoad.mockClear();
  loadedTypeKey.value = '';
  tenantLoaded.value = true;
  selectedTenants.value = ['1'];
  stubGlobal('route', (name: string, params?: Record<string, string>) =>
    name === 'institutions.index'
      ? `/mano/institutions?${new URLSearchParams(params)}`
      : `/mano/${name}`,
  );
});

afterEach(() => {
  wrapper?.unmount();
});

describe('primary section', () => {
  it('shows the attention section without a number strip', () => {
    wrapper = createWrapper();

    expect(wrapper.find('[data-slot="overview-numbers"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="attention"]').exists()).toBe(true);
  });

  it('shows a loading placeholder before the attention list arrives', () => {
    tenantLoaded.value = false;
    wrapper = createWrapper();

    expect(wrapper.find('[data-testid="attention"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="overview-numbers-skeleton"]').exists()).toBe(false);
  });
});

describe('section tiles', () => {
  it('closes the page with the ViSAK sections', () => {
    wrapper = createWrapper();

    expect(wrapper.find('[data-testid="section-tiles"]').exists()).toBe(true);
  });
});

describe('attention list', () => {
  it('passes every counted institution needing attention, highest priority first, capped at four', async () => {
    wrapper = createWrapper();

    const list = wrapper.getComponent({ name: 'InstitutionsNeedingAttention' });
    const institutions = list.props('institutions') as Array<{
      id: string;
      tenant_name: string | null;
    }>;

    expect(list.props('limit')).toBe(4);
    expect(list.props('href')).toBe('/mano/institutions?attention=1&attention_tenants=1');
    expect(institutions.map((institution) => institution.id)).toEqual([
      '7',
      '6',
      '5',
      '4',
      '3',
      '2',
      '1',
    ]);
    expect(institutions[0]!.tenant_name).toBeNull();
  });

  it('names the padalinys on each row when several are selected', async () => {
    selectedTenants.value = ['1', '2'];
    wrapper = createWrapper();
    await nextTick();

    const institutions = wrapper
      .getComponent({ name: 'InstitutionsNeedingAttention' })
      .props('institutions') as Array<{ tenant_name: string | null }>;

    expect(institutions[0]!.tenant_name).toBe('VU SA 1');
  });
});

describe('representative indicators', () => {
  it('places the activity meter beside attention and lazily loads the metrics below the timeline', async () => {
    wrapper = createWrapper();

    await nextTick();
    const primary = wrapper.get('[data-slot="atstovavimas-tenant-primary-section"]');
    expect(
      primary
        .get('[data-slot="representative-activity"]')
        .findAll('[data-legend]')
        .map((legend) => [legend.attributes('data-legend'), legend.get('span').text()]),
    ).toEqual([
      ['week', '2'],
      ['month', '3'],
      ['stale', '2'],
      ['never', '1'],
    ]);
    expect(wrapper.find('[data-testid="counted-scopes-note"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="atstovavimas-statistics-link"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="atstovavimas-representatives-link"]').exists()).toBe(false);
    expect(
      wrapper
        .get('[data-testid="timeline-skeleton"]')
        .element.closest('section')
        ?.nextElementSibling?.getAttribute('data-slot'),
    ).toBe('representative-metrics');
    expect(metricsLoad).not.toHaveBeenCalled();

    await showEverything();
    expect(metricsLoad).toHaveBeenCalledWith(['1'], false, []);
  });
});

describe('scopes', () => {
  it('opens a request with the current statistics tenants and VU scope', async () => {
    selectedTenants.value = ['1', '2'];
    wrapper = createWrapper();
    await nextTick();
    const attention = wrapper.getComponent({ name: 'InstitutionsNeedingAttention' });
    attention.vm.$emit('ask', attention.props('institutions'));
    await nextTick();
    expect(openActionWindow).toHaveBeenLastCalledWith(
      expect.objectContaining({
        flow: 'activity.request',
        activityRequestFilters: {
          tenantIds: ['1', '2'],
          governanceScope: InstitutionScope.University,
        },
      }),
    );
  });
  it('scopes the header selector to the managed padaliniai and names it as the statistics scope', () => {
    wrapper = createWrapper();

    const selector = wrapper.getComponent({ name: 'TenantScopeSelector' });
    expect(selector.props('tenants')).toEqual(managed);
    expect(selector.props('label')).toBe('visak.tenant_scope.stats_label');
  });

  it('combines unit and institution type filters for both indicator requests', async () => {
    wrapper = createWrapper(true, managed, true);

    expect(wrapper.find('[data-testid="tenant-scope-selector"]').exists()).toBe(true);
    await showEverything();
    wrapper
      .getComponent({ name: 'institution-type-picker' })
      .vm.$emit('update:modelValue', [{ id: '12', label: 'Taryba' }]);
    await nextTick();

    const list = wrapper.getComponent({ name: 'InstitutionsNeedingAttention' });
    expect(
      (list.props('institutions') as Array<{ id: string }>).map((institution) => institution.id),
    ).toEqual(['7', '6', '5', '4', '3', '2']);
    expect(list.props('href')).toBe(
      '/mano/institutions?attention=1&attention_tenants=1&attention_types=12',
    );
    expect(statsLoad).toHaveBeenLastCalledWith(['1'], false, ['12']);
    expect(metricsLoad).toHaveBeenLastCalledWith(['1'], false, ['12']);
  });

  it('gives a viewer who manages no padalinys only the timeline', async () => {
    wrapper = createWrapper(true, []);
    await showEverything();

    expect(wrapper.find('[data-testid="tenant-scope-selector"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="overview-numbers"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="atstovavimas-tenant-primary-section"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="section-tiles"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('visak.tenant_overview.lead_public');
    expect(ganttRowsLoad).toHaveBeenCalledWith(['1']);
  });
});

describe('timeline loading', () => {
  it('holds the Gantt requests until the timeline is near the viewport', async () => {
    wrapper = createWrapper();
    expect(ganttRowsLoad).not.toHaveBeenCalled();

    await showEverything();

    expect(ganttRowsLoad).toHaveBeenCalledWith(['1']);
  });

  it('never requests the Gantt on a phone, where it is not drawn', async () => {
    viewport.wide.value = false;
    wrapper = createWrapper();

    await showEverything();

    expect(ganttRowsLoad).not.toHaveBeenCalled();
  });
});
