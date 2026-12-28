import { router, usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import ShowAdminHome from '@/Pages/Admin/ShowAdminHome.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const open = vi.fn();
vi.mock('@/Composables/useActionWindow', () => ({
  useActionWindow: () => ({ open, isOpen: { value: false } }),
}));

const startTour = vi.fn();
const startTourIfNew = vi.fn();
vi.mock('@/Composables/useProductTour', () => ({
  useProductTour: () => ({ startTour, startTourIfNew }),
}));
vi.mock('@/Composables/useTourProvider', () => ({ provideTour: vi.fn() }));
vi.mock('@/Composables/useApi', () => ({
  useApiMutation: vi.fn(() => ({ execute: vi.fn().mockResolvedValue(undefined) })),
}));

// The bands are tested on their own; here only what the page decides matters.
const stubs = {
  AttentionQueue: true,
  CreateShortcuts: true,
  QuickAccess: true,
  UpcomingMeetingsList: true,
  HomeInstitutionsSection: {
    name: 'HomeInstitutionsSection',
    props: ['institutions', 'followedTotal', 'requestsTotal'],
    emits: ['record'],
    template: '<div data-testid="home-institutions" />',
  },
  RecentlyEditedList: true,
  SiteContentLists: true,
};

const baseProps = {
  pendingInstitutionRequests: { items: [], total: 0 },
  homeInstitutions: { items: [], followedTotal: 0, requestsTotal: 0 },
  upcomingMeetingsTotal: 0,
  actionWindowLaunch: null,
  taskStats: { total: 0, overdue: 0, dueSoon: 0 },
  upcomingTasks: [],
  upcomingMeetings: [],
  heroImage: null,
  registrationForms: [],
  reservationDraft: null,
};

const mountPage = (props: Record<string, unknown> = {}) =>
  mount(ShowAdminHome, {
    props: { ...baseProps, ...props } as never,
    global: { stubs },
  });

beforeEach(() => {
  vi.clearAllMocks();
  vi.useFakeTimers({ now: new Date('2026-11-27T12:00:00Z') });
  vi.mocked(usePage).mockReturnValue(createMockPage() as ReturnType<typeof usePage>);
  window.history.replaceState({}, '', '/mano');
});

afterEach(() => vi.useRealTimers());

const { stubGlobal, restoreGlobals } = scopedGlobals();

describe('ShowAdminHome', () => {
  it('reloads the tree after enabling decorations is saved', async () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        season: { key: 'advent', year: 2026, treeLocked: false },
        auth: {
          user: {
            ui_preferences: {
              seasonal_decorations: false,
              hero_weather: false,
              hero_height: 'high',
            },
          },
        },
      }),
    );
    let resolveSave: (response: Response) => void = () => {};
    vi.mocked(fetch).mockReturnValueOnce(
      new Promise<Response>((resolve) => {
        resolveSave = resolve;
      }),
    );
    const wrapper = mount(
      defineComponent({
        setup() {
          const { setSeasonalDecorations } = createUIPreferencesProvider();
          return () =>
            h('div', [
              h('button', { onClick: () => setSeasonalDecorations(true) }),
              h(ShowAdminHome, baseProps),
            ]);
        },
      }),
      { global: { stubs: { ...stubs, SeasonalAnchor: true } } },
    );

    expect(wrapper.findComponent({ name: 'HomeHero' }).props('height')).toBe('high');
    await wrapper.get('button').trigger('click');
    expect(router.reload).not.toHaveBeenCalled();

    resolveSave(new Response(null, { status: 204 }));
    await flushPromises();
    expect(router.reload).toHaveBeenCalledExactlyOnceWith({ only: ['seasonTree'] });
    wrapper.unmount();
  });

  describe.each([
    ['desktop', true, 'hero'],
    ['phone', false, 'row'],
  ])('the countdown before the season on %s', (_, desktop, variant) => {
    const countdownSlots = async (seasonalDecorations: boolean) => {
      stubGlobal('matchMedia', (query: string) => ({
        matches: desktop && query === '(min-width: 48rem)',
        media: query,
        onchange: null,
        addListener: vi.fn(),
        removeListener: vi.fn(),
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
        dispatchEvent: vi.fn(),
      }));
      vi.mocked(usePage).mockReturnValue(
        createMockPage({
          season: null,
          auth: { user: { ui_preferences: { seasonal_decorations: seasonalDecorations } } },
        }),
      );

      const wrapper = mount(
        defineComponent({
          setup() {
            createUIPreferencesProvider();
            return () =>
              h(ShowAdminHome, {
                ...baseProps,
                seasonCountdown: { startsAt: '2026-12-01T00:00:00+02:00' },
              });
          },
        }),
        { global: { stubs } },
      );
      await vi.dynamicImportSettled();
      await flushPromises();
      const slots = wrapper
        .findAll('[role="timer"]')
        .map((timer) =>
          timer.element
            .closest('[data-slot="season-countdown-hero"], [data-slot="season-countdown-row"]')
            ?.getAttribute('data-slot'),
        );
      wrapper.unmount();
      return slots;
    };

    afterEach(restoreGlobals);

    it('shows once, while no season is active yet', async () => {
      expect(await countdownSlots(true)).toEqual([`season-countdown-${variant}`]);
    });

    it('stays hidden for someone who switched the decorations off', async () => {
      expect(await countdownSlots(false)).toEqual([]);
    });
  });

  it('keeps own pending requests in the primary section even without representation access', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({ auth: { can: { create: { meeting: false } } } }) as ReturnType<
        typeof usePage
      >,
    );
    const requestRow = { id: 'inst-1', name: 'MIF taryba', activity_request: { id: 'req-1' } };
    const wrapper = mountPage({
      pendingInstitutionRequests: { items: [requestRow], total: 1 },
      homeInstitutions: { items: [requestRow], followedTotal: 0, requestsTotal: 1 },
    });
    const primary = wrapper.get('[data-slot="home-primary-section"]');
    expect(
      primary.element.firstElementChild?.querySelector('[data-testid="home-institutions"]'),
    ).not.toBeNull();
  });

  it('keeps the work in one main column and quick actions at the top of one sidebar', () => {
    const wrapper = mountPage({
      upcomingMeetings: [{ id: '1', title: 'Meeting' }],
      upcomingTasks: [{ id: 'task-1' }],
      taskStats: { total: 1, overdue: 0, dueSoon: 0 },
    });
    const primary = wrapper.get('[data-slot="home-primary-section"]');
    const main = primary.element.firstElementChild as HTMLElement;
    const sidebar = primary.get('[data-slot="home-sidebar"]');

    expect(primary.classes()).toContain('lg:grid-cols-[1.65fr_1fr]');
    expect(main.firstElementChild).toBe(wrapper.get('attention-queue-stub').element);
    for (const selector of ['[data-testid="home-institutions"]', 'upcoming-meetings-list-stub']) {
      expect(main.querySelector(selector)).not.toBeNull();
    }
    expect(sidebar.element.firstElementChild).toBe(sidebar.get('create-shortcuts-stub').element);
    expect(wrapper.get('[data-slot="home-destinations-section"]').element.nextElementSibling).toBe(
      wrapper.get('site-content-lists-stub').element,
    );
    expect(wrapper.find('[data-slot="home-secondary-section"]').exists()).toBe(false);
  });

  it('shows recently edited records below QuickAccess when present', () => {
    const wrapper = mountPage({
      recentlyEdited: [{ id: 'b' }],
    });
    expect(wrapper.find('recently-edited-list-stub').exists()).toBe(true);
    expect(wrapper.get('[data-slot="home-destinations-section"]').element.nextElementSibling).toBe(
      wrapper.get('recently-edited-list-stub').element,
    );
  });

  it('lets institutions and quick actions share the full row when tasks collapse', () => {
    const primary = mountPage().find('[data-slot="home-primary-section"]');

    expect(primary.classes()).toContain('lg:grid-cols-[1.65fr_1fr]');
    expect(
      primary.element.firstElementChild?.querySelector('[data-testid="home-institutions"]'),
    ).not.toBeNull();
    expect(primary.find('aside').find('create-shortcuts-stub').exists()).toBe(true);
  });

  it('keeps tasks beside quick actions without a gap when institutions are unavailable', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        auth: { can: { create: { meeting: false }, index: { meeting: false } } },
      }) as ReturnType<typeof usePage>,
    );

    const primary = mountPage({
      upcomingTasks: [{ id: 'task-1' }],
      taskStats: { total: 1, overdue: 0, dueSoon: 0 },
    }).find('[data-slot="home-primary-section"]');

    expect(primary.classes()).toContain('lg:grid-cols-[1.65fr_1fr]');
    expect(primary.element.firstElementChild?.querySelector('attention-queue-stub')).not.toBeNull();
    expect(primary.find('[data-testid="home-institutions"]').exists()).toBe(false);
    expect(primary.find('aside').find('create-shortcuts-stub').exists()).toBe(true);
  });

  it('spans the destination tiles across the full width under the grid', () => {
    const wrapper = mountPage({
      reservationDraft: { name: null, count: 2, start_time: null, end_time: null },
    });

    expect(wrapper.get('[data-slot="home-primary-section"]').element.nextElementSibling).toBe(
      wrapper.get('[data-slot="home-destinations-section"]').element,
    );
    expect(wrapper.findAll('quick-access-stub')).toHaveLength(1);
    expect(wrapper.findComponent({ name: 'QuickAccess' }).props('columns')).toBe(4);
  });

  it('shows the first three upcoming tasks and counts all remaining open tasks', () => {
    const upcomingTasks = Array.from({ length: 5 }, (_, index) => ({ id: String(index + 1) }));
    const queue = mountPage({
      upcomingTasks,
      taskStats: { total: 7, overdue: 0, dueSoon: 5 },
    }).findComponent({ name: 'AttentionQueue' });

    expect(queue.props('tasks')).toEqual(upcomingTasks.slice(0, 3));
    expect(queue.props('stats')).toMatchObject({ total: 7 });
  });

  it('opens the meetings collection, not the workspace overview, from „Visi posėdžiai“', () => {
    const wrapper = mountPage({});

    expect(wrapper.findComponent({ name: 'UpcomingMeetingsList' }).props('href')).toContain(
      'meetings.index',
    );
  });

  it('hands an unfinished reservation to the quick actions instead of giving it a section', () => {
    const reservationDraft = { name: null, count: 2, start_time: null, end_time: null };
    const wrapper = mountPage({ reservationDraft });

    expect(wrapper.findComponent({ name: 'CreateShortcuts' }).props('reservationDraft')).toEqual(
      reservationDraft,
    );
    expect(wrapper.find('[data-slot="reservation-draft-summary"]').exists()).toBe(false);
  });

  it('starts the welcome tour for someone who has not seen it', () => {
    mountPage();
    vi.advanceTimersByTime(5000);

    expect(startTourIfNew).toHaveBeenCalledOnce();
  });

  it('leaves the tour for later when the page opens straight into the ActionWindow', () => {
    mountPage({
      actionWindowLaunch: {
        flow: 'check-in',
        institution: { id: 'abc', name: 'VU MIF', isInternal: true },
      },
    });
    vi.advanceTimersByTime(5000);

    expect(startTourIfNew).not.toHaveBeenCalled();
  });

  it('opens the window on the requested flow with the institution filled in, then cleans the URL', () => {
    window.history.replaceState({}, '', '/mano?window=check-in&institution=abc');

    mountPage({
      actionWindowLaunch: {
        flow: 'check-in',
        institution: { id: 'abc', name: 'VU MIF', isInternal: true },
      },
    });

    expect(open).toHaveBeenCalledWith({
      flow: 'check-in',
      institution: { id: 'abc', name: 'VU MIF', isInternal: true },
    });
    expect(window.location.search).toBe('');
  });

  it('asks whether there was a meeting when recording activity for a lagging institution', () => {
    const wrapper = mountPage();

    wrapper
      .findComponent({ name: 'HomeInstitutionsSection' })
      .vm.$emit('record', { id: 'abc', name: 'VU MIF' });

    expect(open).toHaveBeenCalledWith({
      flow: 'institution.report',
      institution: { id: 'abc', name: 'VU MIF' },
    });
  });

  it('opens nothing when the URL asked for nothing it may honour', () => {
    mountPage({ actionWindowLaunch: null });

    expect(open).not.toHaveBeenCalled();
  });

  it('greets the rep with "Labas" in the hero and hands it the institution image', () => {
    const heroImage = { url: '/uploads/institution.jpg', focalPoint: '40% 30%' };
    const hero = mountPage({ heroImage }).findComponent({ name: 'HomeHero' });

    expect(hero.props('greeting')).toMatch(/^Labas(, .+)?$/);
    expect(hero.props('image')).toEqual(heroImage);
  });

  it('passes the registration forms the server allows on to quick access', () => {
    const registrationForms = [{ key: 'member', href: '/mano/forms/1' }];

    expect(
      mountPage({ registrationForms })
        .findComponent({ name: 'QuickAccess' })
        .props('registrationForms'),
    ).toEqual(registrationForms);
  });
});
