import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick, ref } from 'vue';

import type { HomeFollowedInstitutions } from '@/Components/Home/types';
import ShowAtstovavimas from '@/Pages/Admin/Dashboard/ShowAtstovavimas.vue';
import type { AtstovavimasUser } from '@/Pages/Admin/Dashboard/types';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

function stubTimelineBreakpoint(matches: boolean) {
  stubGlobal('matchMedia', (query: string) => ({
    matches: matches && query === '(min-width: 48rem)',
    media: query,
    addEventListener: vi.fn(),
    removeEventListener: vi.fn(),
  }));
}

// The page orchestrates several composables and heavy Gantt/dialog children. The data
// composables are reduced to stable refs and the heavy children are stubbed: this test is about the
// personal overview's contract — every number is a link, the padalinys view is a link away for those
// who may see it, and nothing tenant-wide leaks onto this page.

const institution = (
  id: string,
  status: string | null,
  incompleteMeetings = 0,
  overrides: Record<string, unknown> = {},
) => ({
  id,
  name: `Institucija ${id}`,
  tenant: { id: '1', shortname: 'VU SA 1' },
  tracks_periodicity: status !== null,
  activity_status:
    status === null
      ? null
      : {
          status,
          requires_action: ['overdue', 'no_activity', 'approaching'].includes(status),
          priority:
            (
              {
                overdue: 50,
                no_activity: 40,
                approaching: 30,
                covered_by_upcoming_meeting: 10,
                healthy: 0,
              } as Record<string, number>
            )[status] ?? 0,
          effective_days_since_activity: 40,
        },
  incomplete_meetings_count: incompleteMeetings,
  ...overrides,
});

const institutions = ref([
  institution('1', 'overdue', 1),
  institution('2', 'healthy'),
  institution('3', 'approaching'),
]);

vi.mock('@/Pages/Admin/Dashboard/Composables/useAtstovavimasData', () => ({
  useAtstovavimasData: () => ({
    institutions,
    userGaps: ref([]),
  }),
}));

vi.mock('@/Pages/Admin/Dashboard/Composables/useTimelineFilters', () => ({
  provideTimelineFilters: () => ({
    availableTenantsUser: ref([]),
    userTenantFilter: ref(['1']),
    setUserTenantFilter: vi.fn(),
    showRelatedInstitutionsUser: ref(false),
  }),
}));

vi.mock('@/Pages/Admin/Dashboard/Composables/useAtstovavimasActions', () => ({
  useAtstovavimasActions: () => ({
    showCreateCheckIn: ref(null),
    onGapCreateMeeting: vi.fn(),
    onGapCreateCheckIn: vi.fn(),
  }),
}));

vi.mock('@/Components/Graphs/composables/useGanttSettings', () => ({
  provideGanttSettings: vi.fn(),
}));

vi.mock('@/Composables/useActionWindow', () => ({
  useActionWindow: () => ({ isOpen: ref(false), open: vi.fn() }),
}));

const startTour = vi.fn();
const startTourIfNew = vi.fn();
vi.mock('@/Composables/useProductTour', () => ({
  useProductTour: () => ({ startTour, startTourIfNew }),
}));
const provideTour = vi.fn();
vi.mock('@/Composables/useTourProvider', () => ({
  provideTour: (fn: () => void) => provideTour(fn),
}));

const marker = (name: string) => ({ name, template: `<div data-testid="${name}" />` });

const stubs = {
  ...commonStubs,
  InstitutionsNeedingAttention: {
    name: 'InstitutionsNeedingAttention',
    props: ['institutions', 'limit', 'href', 'hrefLabel', 'count', 'emptyText'],
    template: '<div data-testid="attention" />',
  },
  UpcomingMeetingsList: marker('upcoming'),
  CoordinatorCard: marker('coordinators'),
  WorkspaceSectionTiles: marker('section-tiles'),
  UserTimelineSection: marker('user-timeline'),
  TimelineGanttSkeleton: marker('timeline-skeleton'),
  TenantScopeSelector: marker('tenant-scope-selector'),
  AddCheckInDialog: marker('check-in'),
};

const baseUser = { id: '1', name: 'Lina Žilinskaitė' } as unknown as AtstovavimasUser;

function createWrapper(
  canViewTenantOverview: boolean,
  followedInstitutions?: HomeFollowedInstitutions,
  coordinators: { id: string; name: string }[] = [],
  ownInstitutionIds: string[] = institutions.value.map((row) => String(row.id)),
) {
  return mount(ShowAtstovavimas, {
    // isVisible() reads computed style, which jsdom only resolves for attached elements.
    attachTo: document.body,
    props: {
      user: baseUser,
      userInstitutions: [],
      ownInstitutionIds,
      initialMeetingsWindow: { from: '2026-05-01', to: '2026-11-30' },
      canViewTenantOverview,
      coordinators,
      upcomingMeetings: { items: [], total: 0 },
      followedInstitutions,
    },
    global: { stubs },
  });
}

let wrapper: ReturnType<typeof mount>;

beforeEach(() => {
  institutions.value = [
    institution('1', 'overdue', 1),
    institution('2', 'healthy'),
    institution('3', 'approaching'),
  ];
  stubGlobal(
    'route',
    (name: string, params?: Record<string, string>) =>
      `/mano/${name}${params ? `?${new URLSearchParams(params).toString()}` : ''}`,
  );
});

afterEach(() => {
  wrapper?.unmount();
});

describe('the padalinys overview', () => {
  it('is one link away for someone who may see a padalinys', () => {
    wrapper = createWrapper(true);

    expect(wrapper.find('a[href$="/dashboard.atstovavimas.padaliniai"]').exists()).toBe(true);
  });

  it('is not offered to a rep who sees no padalinys', () => {
    wrapper = createWrapper(false);

    expect(wrapper.find('a[href$="/dashboard.atstovavimas.padaliniai"]').exists()).toBe(false);
  });
});

describe('layout', () => {
  it('has no numbers strip and places the all-clear list below the timeline note on phones', async () => {
    stubTimelineBreakpoint(false);
    wrapper = createWrapper(false, { total: 0, items: [] }, [{ id: '1', name: 'Koordinatorė' }]);
    await nextTick();

    const primary = wrapper.get('[data-slot="atstovavimas-primary-section"]');
    expect(wrapper.find('[data-slot="overview-numbers"]').exists()).toBe(false);
    expect(primary.find('[data-testid="attention"]').exists()).toBe(true);
    expect(primary.find('[data-testid="upcoming"]').exists()).toBe(true);
    expect(primary.get('aside').find('[data-testid="coordinators"]').exists()).toBe(true);

    const status = wrapper.get('[data-slot="overview-status-list"]');
    const timeline = wrapper.get('[data-slot="atstovavimas-timeline-phone-note"]');
    expect(
      timeline.element.compareDocumentPosition(status.element) & Node.DOCUMENT_POSITION_FOLLOWING,
    ).toBeTruthy();
  });

  it('shows followed institutions below the timeline on wider screens', async () => {
    stubTimelineBreakpoint(true);
    wrapper = createWrapper(false, {
      total: 1,
      items: [{ id: '5', name: 'VU SA', activity_status: 'healthy' }],
    });
    await nextTick();

    const timeline = wrapper.get('[data-tour="visak-timeline"]');
    const followed = wrapper.get('[data-slot="followed-institutions"]');
    expect(
      timeline.element.compareDocumentPosition(followed.element) & Node.DOCUMENT_POSITION_FOLLOWING,
    ).toBeTruthy();
  });

  it('moves empty followed institutions into the all-clear list', () => {
    wrapper = createWrapper(false, { total: 0, items: [] });

    const status = wrapper.get('[data-slot="overview-status-list"]');
    expect(status.text()).toContain('Sekamos institucijos');
    expect(status.text()).toContain('Dar nieko neseki');
    expect(wrapper.find('[data-slot="followed-institutions"]').exists()).toBe(false);
  });

  it('leaves the section tiles to the Padaliniai overview', () => {
    wrapper = createWrapper(false);

    expect(wrapper.find('[data-testid="section-tiles"]').exists()).toBe(false);
  });

  it('carries no tenant-wide trend chart', () => {
    wrapper = createWrapper(true);

    expect(wrapper.findComponent({ name: 'InstitutionStatusTrendChart' }).exists()).toBe(false);
  });

  it('always shows all user institutions prioritized, capped to 3 with a link to mine=1 on Institutions', () => {
    institutions.value = [
      institution('non-rep', null, 0, { name: 'AAA Valdyba', tracks_periodicity: false }),
      institution('healthy', 'healthy', 0, { name: 'BBB Taryba' }),
      institution('approaching', 'approaching', 0, { name: 'CCC Komitetas' }),
      institution('overdue', 'overdue', 1, { name: 'DDD Senatas' }),
    ];

    wrapper = createWrapper(false);

    const list = wrapper.findComponent({ name: 'InstitutionsNeedingAttention' });
    expect(list.props('limit')).toBe(3);
    expect(list.props('href')).toBe('/mano/institutions.index?mine=1');
    expect(list.props('hrefLabel')).toBe('entity_actions.all:institution');
    expect(list.props('count')).toBe(4);
    expect(
      (list.props('institutions') as { id: string; status: string | null }[]).map((row) => [
        row.id,
        row.status,
      ]),
    ).toEqual([
      ['overdue', 'overdue'],
      ['approaching', 'approaching'],
      ['healthy', 'healthy'],
      ['non-rep', null],
    ]);
  });

  it('keeps untracked and healthy institutions visible even when none require action', () => {
    institutions.value = [
      institution('non-rep', null, 0, { name: 'VU SA Valdyba', tracks_periodicity: false }),
      institution('healthy', 'healthy', 0, { name: 'Senatas' }),
    ];

    wrapper = createWrapper(false);

    const primary = wrapper.get('[data-slot="atstovavimas-primary-section"]');
    expect(primary.isVisible()).toBe(true);
    const list = wrapper.findComponent({ name: 'InstitutionsNeedingAttention' });
    expect((list.props('institutions') as { id: string }[]).map((row) => row.id)).toEqual([
      'healthy',
      'non-rep',
    ]);
    expect(list.props('hrefLabel')).toBe('entity_actions.all:institution');
  });

  it('lists only institutions the user serves in now, as the mine filter does', () => {
    institutions.value = [
      institution('current', 'healthy', 0, { name: 'Senatas' }),
      institution('upcoming', 'overdue', 1, { name: 'Taryba' }),
    ];

    wrapper = createWrapper(false, undefined, [], ['current']);

    const list = wrapper.findComponent({ name: 'InstitutionsNeedingAttention' });
    expect((list.props('institutions') as { id: string }[]).map((row) => row.id)).toEqual([
      'current',
    ]);
  });
});

describe('tour', () => {
  it('registers the overview tour and starts it for someone who has not seen it', () => {
    vi.useFakeTimers();
    startTourIfNew.mockClear();

    wrapper = createWrapper(false);
    vi.advanceTimersByTime(2000);

    expect(provideTour).toHaveBeenCalledWith(startTour);
    expect(startTourIfNew).toHaveBeenCalledOnce();
    vi.useRealTimers();
  });
});
