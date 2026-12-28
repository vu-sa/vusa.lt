import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, effectScope, nextTick, ref } from 'vue';

import {
  resetOrnamentBadges,
  useOrnamentBadges,
} from '@/Features/Admin/Seasons/avatar/useOrnamentBadges';
import type {
  AdventData,
  AllowedLooks,
  TreeOrnamentData,
} from '@/Features/Admin/Seasons/tree/live/types';
import type { SeasonTreeChannelHandlers } from '@/Features/Admin/Seasons/tree/live/useSeasonTreeChannel';
import { ORNAMENT_CATEGORIES } from '@/Features/Admin/Seasons/tree/ornament/types';
import TreeStage from '@/Features/Admin/Seasons/tree/TreeStage.vue';
import ShowSeasonTree from '@/Pages/Admin/Season/ShowSeasonTree.vue';
import { commonStubs } from '@/tests/stubs';
import { parseDate, todayIso } from '@/Utils/dateTime';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
const receiveSaved = vi.hoisted(() => vi.fn<NonNullable<SeasonTreeChannelHandlers['onSaved']>>());
const receiveCarry = vi.hoisted(() => vi.fn<NonNullable<SeasonTreeChannelHandlers['onCarry']>>());
const channelDisconnect = vi.hoisted(() => vi.fn());
const channelWhisperDrop = vi.hoisted(() => vi.fn());
const channelMembers = vi.hoisted(() => ({
  current: [] as Array<{
    id: string;
    name: string;
    profile_photo_path: string | null;
    alias?: boolean;
  }>,
}));

vi.mock('@/Features/Admin/Seasons/tree/live/useSeasonTreeChannel', () => ({
  useSeasonTreeChannel: (_year: number, handlers: SeasonTreeChannelHandlers) => ({
    members: ref(channelMembers.current),
    connect: () => {
      receiveSaved.mockImplementation((ornament) => handlers.onSaved?.(ornament));
      receiveCarry.mockImplementation((carry) => handlers.onCarry?.(carry));
    },
    disconnect: channelDisconnect,
    whisperCarry: vi.fn(),
    whisperDrop: channelWhisperDrop,
    whisperPoke: vi.fn(),
    socketId: () => '123.456',
  }),
}));

// reka-ui's Slider measures itself on mount; jsdom ships no ResizeObserver.
const SliderStub = defineComponent({
  name: 'SliderStub',
  props: ['modelValue'],
  template: '<input type="range">',
});

// Only the overlays: the rest of the shared set stubs the sky toggle's menu half-way.
const overlayStubs = Object.fromEntries(
  Object.entries(commonStubs).filter(([name]) => /^(Dialog|Tooltip)/.test(name)),
);

const ornament = (overrides: Partial<TreeOrnamentData> = {}): TreeOrnamentData => ({
  id: 'o1',
  user: { id: 'u2', name: 'Gabija Petrauskaitė' },
  tenant: 'VU SA MIF',
  kind: 'bulb',
  emblem: null,
  color: '#d94a3d',
  second_color: null,
  finish: 'plywood',
  cord: 'twine',
  border: 'straw',
  string_length: 50,
  x: 0.5,
  y: 0.6,
  greeting: 'Ramių švenčių!',
  greeting_hidden: false,
  hearts: 3,
  hung_at: '2026-12-02 18:40',
  ...overrides,
});

const EVERYONE: AllowedLooks = { finish: ['plywood'], cord: ['twine'], border: ['straw'] };

/** Door 10 is today's and shut; door 3 was opened; door 11 is tomorrow's. */
const advent = (midnight = parseDate(`${todayIso()} 00:00`)!.getTime()): AdventData => ({
  today: 10,
  doors: Array.from({ length: 24 }, (_, index) => ({
    day: index + 1,
    kind: index + 1 === 3 ? 'logo-varna' : null,
    opensAt: new Date(midnight + (index + 1 - 10) * 86_400_000).toISOString(),
    opened: index + 1 === 3,
    empty: index + 1 >= 23,
  })),
});

const basicKinds = ORNAMENT_CATEGORIES.flatMap((category) => category.kinds);

const rewards = {
  personal: { unlocked: false, green: 1, total: 2 },
  padalinys: {
    unlocked: false,
    tenant: null,
    tenants: [{ name: 'VU SA MIF', green: 15, total: 21, needed: 2 }],
  },
  tasks: { mine: false, padalinys: false },
};

function mountPage(overrides: Record<string, unknown> = {}) {
  return mount(ShowSeasonTree, {
    props: {
      year: 2026,
      locked: false,
      ornaments: [ornament()],
      emblems: {
        'logo-turtle': {
          name: 'Klėja',
          description: 'A turtle in a Santa hat.',
          hung: 'hung Klėja',
        },
        'logo-varna': {
          name: 'FsF crow',
          description: 'A crow with a red bow tie.',
          hung: 'hung the crow',
        },
      },
      heartedIds: [],
      mine: {
        ornament: null,
        allowedKinds: basicKinds,
        allowedLooks: EVERYONE,
        adjustUntil: null,
        rehangAt: null,
      },
      canModerate: false,
      me: { id: 'u1', name: 'Test User' },
      locksAt: new Date(Date.now() + 10 * 86_400_000).toISOString(),
      weather: null,
      ...overrides,
    },
    global: { stubs: { ...overlayStubs, Slider: SliderStub } },
  });
}

describe('ShowSeasonTree', () => {
  afterEach(() => {
    vi.restoreAllMocks();
    receiveSaved.mockReset();
    receiveCarry.mockReset();
    channelDisconnect.mockClear();
    channelWhisperDrop.mockClear();
    channelMembers.current = [];
    resetOrnamentBadges();
    vi.useRealTimers();
  });

  it('offers the email picture only to a moderator of an open tree', () => {
    const offered = (props: Record<string, unknown>) =>
      mountPage(props).find('[data-slot="tree-picture-button"]').exists();

    expect(offered({ canModerate: true })).toBe(true);
    expect(offered({ canModerate: true, locked: true })).toBe(false);
    expect(offered({ canModerate: false })).toBe(false);
  });

  it('stands outside the admin shell', () => {
    expect('layout' in ShowSeasonTree).toBe(true);
    expect((ShowSeasonTree as { layout?: unknown }).layout).toBeUndefined();
  });

  it('shows the historic ornament only after its door opens, with dates for shut doors', async () => {
    // Which doors are still shut depends on the clock, so it stands on the calendar's own day.
    const midnight = Date.parse('2026-12-10T00:00:00+02:00');
    vi.useFakeTimers({ toFake: ['Date'], now: midnight });
    const wrapper = mountPage({
      advent: advent(midnight),
      mine: {
        ornament: null,
        allowedKinds: [...basicKinds, 'logo-varna'],
        allowedLooks: EVERYONE,
        adjustUntil: null,
        rehangAt: null,
      },
    });
    const tile = (kind: string) =>
      wrapper.find(`[data-slot="ornament-chooser"] button[data-kind="${kind}"]`);

    expect(wrapper.find('[data-slot="ornament-chooser"]').exists()).toBe(false);
    await wrapper.get('[data-slot="ornament-box"]').trigger('click');
    expect(wrapper.findAll('[data-category="classic"] button[data-kind]')).toHaveLength(8);
    const vusa = wrapper.get('[data-category="vusa"]');
    expect(vusa.findAll('button[data-kind]')).toHaveLength(21);
    expect(vusa.find('button[data-kind="logo-coins"]').exists()).toBe(true);
    expect(vusa.find('button[data-kind="logo-kendo"]').exists()).toBe(true);
    expect(wrapper.find('[data-category="clubs"]').exists()).toBe(false);
    expect(tile('logo-ff-lempute').exists()).toBe(false);

    const historic = wrapper.get('[data-category="historic"]');
    expect(
      historic.findAll('button[data-kind]').map((option) => option.attributes('data-kind')),
    ).toEqual(['logo-varna']);
    expect(historic.findAll('time')).toHaveLength(21);
    expect(historic.get('time[datetime="2026-12-14T22:00:00.000Z"]').attributes('aria-label')).toBe(
      'gruodžio 15 d.',
    );
    expect(historic.text()).toContain('season.tree.coming_soon');
    expect(tile('bulb').attributes('aria-pressed')).toBe('true');

    await tile('logo-varna').trigger('click');
    expect(tile('logo-varna').attributes('aria-pressed')).toBe('true');
    expect(tile('logo-varna').attributes('aria-label')).toBe('FsF crow');
    expect(wrapper.get('[data-slot="ornament-customizer"]').text()).toContain(
      'A crow with a red bow tie.',
    );

    // Clicking the drawing, not just the tile edge, picks it; the customiser follows in the dialog.
    await tile('straw').find('[data-slot="tree-ornament"]').trigger('click');
    expect(
      wrapper.find('[data-slot="ornament-dialog"] [data-slot="ornament-customizer"]').text(),
    ).toContain('season.tree.kind_straw');
    expect(wrapper.find('[data-slot="tree-yours-kind"]').text()).toContain('season.tree.kind_bulb');

    await wrapper.find('[data-slot="ornament-dialog-hang"]').trigger('click');
    expect(wrapper.find('[data-slot="ornament-chooser"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="tree-yours"]').text()).toContain('season.tree.carrying_hint');

    // Phones are left with the hint and the way back; cancelling brings the selection and the rest back.
    const header = () => wrapper.get('[data-slot="tree-header"]').classes();
    expect(header()).toContain('max-md:hidden');
    await wrapper.get('[data-slot="tree-cancel"]').trigger('click');
    expect(header()).not.toContain('max-md:hidden');
    expect(wrapper.find('[data-slot="ornament-box"]').exists()).toBe(true);
  });

  it('lets you pick your already-hung historic logo with its door still shut', async () => {
    const mine = ornament({ kind: 'logo-knf', color: null, user: { id: 'u1', name: 'Test User' } });
    const wrapper = mountPage({
      advent: advent(),
      ornaments: [mine],
      mine: {
        ornament: mine,
        allowedKinds: [...basicKinds, 'logo-knf', 'logo-varna'],
        allowedLooks: EVERYONE,
        adjustUntil: null,
        rehangAt: null,
      },
    });

    await wrapper.get('[data-slot="ornament-box"]').trigger('click');
    const historic = wrapper.get('[data-category="historic"]');
    const tile = historic.get('button[data-kind="logo-knf"]');
    await historic.get('button[data-kind="logo-varna"]').trigger('click');
    await tile.trigger('click');

    expect(tile.attributes('aria-pressed')).toBe('true');
    expect(historic.findAll('time')).toHaveLength(21);
    wrapper.unmount();
  });

  it('names a logo hung live when its text was absent from the page', async () => {
    const wrapper = mountPage();
    receiveSaved({
      ...ornament({
        id: 'live',
        kind: 'logo-uki',
        color: null,
        emblem: { name: 'VU SA UKI', description: 'UKI logo', hung: 'hung the VU SA UKI sign' },
      }),
      emblem_locales: {
        lt: { name: 'VU SA UKI', description: 'UKI ženklas', hung: 'pakabino VU SA UKI ženklą' },
      },
    });
    await nextTick();

    expect(wrapper.get('[data-slot="tree-timeline"]').text()).toContain(
      'pakabino VU SA UKI ženklą',
    );
    await wrapper
      .get('[data-slot="tree-ornament"][data-kind="logo-uki"][role="button"]')
      .trigger('click');
    expect(wrapper.get('[data-slot="ornament-dialog-view"]').text()).toContain('VU SA UKI');
    wrapper.unmount();
  });

  it('updates the shared badge from the saved ornament look', async () => {
    const scope = effectScope();
    let resolveStale: (response: Response) => void = () => {};
    const stalePromise = new Promise<Response>((resolve) => {
      resolveStale = resolve;
    });
    const saved = ornament({
      kind: 'bulb-vusa',
      color: '#bb061e',
      user: { id: 'u1', name: 'Test User' },
    });
    vi.spyOn(globalThis, 'fetch')
      .mockReturnValueOnce(stalePromise)
      .mockResolvedValueOnce(new Response(JSON.stringify({ success: true, data: saved })));
    const badges = scope.run(() => useOrnamentBadges(ref(true)))!;
    const wrapper = mountPage();

    wrapper.getComponent(TreeStage).vm.$emit('hang', { x: saved.x, y: saved.y });
    await flushPromises();

    expect(badges.value.u1).toEqual({
      kind: 'bulb-vusa',
      color: '#bb061e',
      second_color: null,
      finish: 'plywood',
    });

    resolveStale(new Response(JSON.stringify({ success: true, data: {} })));
    await flushPromises();
    expect(badges.value.u1?.color).toBe('#bb061e');
    scope.stop();
    wrapper.unmount();
  });

  it('offers only the earned looks, saying exactly what a locked one still needs', async () => {
    const wrapper = mountPage({
      rewards,
      mine: {
        ornament: null,
        allowedKinds: ['bulb', 'logo-coins'],
        allowedLooks: EVERYONE,
        adjustUntil: null,
        rehangAt: null,
      },
    });
    await wrapper.find('[data-slot="ornament-box"]').trigger('click');
    expect(wrapper.find('[data-category="historic"]').exists()).toBe(false);
    await wrapper
      .get('[data-slot="ornament-chooser"] button[data-kind="logo-coins"]')
      .trigger('click');
    const option = (look: string, value: string) =>
      wrapper.find(`[data-look="${look}"] [data-option="${value}"]`);

    await option('finish', 'gilded').trigger('click');
    expect(option('finish', 'gilded').attributes('aria-pressed')).toBe('false');
    expect(wrapper.find('[data-look="finish"] [data-slot="ornament-look-note"]').text()).toContain(
      'season.tree.tier_personal_progress',
    );
    expect(wrapper.find('[data-slot="ornament-rewards"] [data-tier="padalinys"]').text()).toContain(
      'season.tree.tier_padalinys_progress',
    );

    // A string is for every kind; a material only for the VU SA cut-outs.
    await wrapper.find('[data-slot="ornament-chooser"] button[data-kind="bulb"]').trigger('click');
    expect(wrapper.find('[data-look="finish"]').exists()).toBe(false);
    expect(option('cord', 'twine').attributes('aria-pressed')).toBe('true');
  });

  it('hides unreachable personal looks when the viewer has no counted representation duties', async () => {
    const noPersonal = {
      personal: { unlocked: false, green: 0, total: 0 },
      padalinys: {
        unlocked: false,
        tenant: null,
        tenants: [{ name: 'VU SA MIF', green: 15, total: 21, needed: 2 }],
      },
      tasks: { mine: false, padalinys: false },
    };
    const wrapper = mountPage({
      rewards: noPersonal,
      mine: {
        ornament: null,
        allowedKinds: ['bulb', 'logo-coins'],
        allowedLooks: EVERYONE,
        adjustUntil: null,
        rehangAt: null,
      },
    });
    await wrapper.find('[data-slot="ornament-box"]').trigger('click');
    await wrapper
      .get('[data-slot="ornament-chooser"] button[data-kind="logo-coins"]')
      .trigger('click');

    expect(wrapper.find('[data-look="finish"] [data-option="gilded"]').exists()).toBe(false);
    expect(wrapper.find('[data-look="finish"] [data-option="stained-glass"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="ornament-rewards"] [data-tier="personal"]').exists()).toBe(
      false,
    );
    expect(wrapper.find('[data-slot="ornament-rewards"] [data-tier="padalinys"]').exists()).toBe(
      true,
    );
    wrapper.unmount();
  });

  it("opens today's door, shows what was behind it and takes it to the box", async () => {
    const fetch = vi.spyOn(globalThis, 'fetch').mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: {
          day: 10,
          kind: 'logo-ff',
          emblem: { name: 'FF SA robot', description: 'A little robot.', hung: 'hung the robot' },
          opened_at: '2026-12-10T09:00:00+02:00',
          allowedKinds: [...basicKinds, 'logo-varna', 'logo-ff'],
        },
      }),
    } as Response);
    const wrapper = mountPage({ advent: advent() });
    const door = (day: number) => wrapper.find(`[data-slot="advent-calendar"] [data-day="${day}"]`);

    expect(wrapper.find('[data-slot="advent-status"]').text()).toContain(
      'season.calendar.today_hint',
    );
    await wrapper.find('[data-slot="advent-open"]').trigger('click');
    expect(door(10).attributes('data-state')).toBe('ready');
    expect(door(3).attributes('data-state')).toBe('opened');
    expect(door(9).classes()).toContain('is-waiting');
    expect(door(10).classes()).toContain('is-today');

    // Tomorrow's door stays shut and says when it opens.
    await door(11).trigger('click');
    expect(door(11).attributes('data-state')).toBe('later');
    expect(wrapper.find('[data-slot="advent-detail"]').text()).toContain(
      'season.calendar.door_opens',
    );

    await door(10).trigger('click');
    await vi.waitFor(() => expect(door(10).attributes('data-state')).toBe('opened'));
    expect(fetch).toHaveBeenCalledWith(
      expect.stringContaining('seasonTree.doors.open'),
      expect.objectContaining({
        method: 'POST',
        headers: expect.objectContaining({ 'X-Socket-ID': '123.456' }),
      }),
    );
    // Once the door has swung, the found ornament is shown up close in its own dialog.
    await vi.waitFor(
      () =>
        expect(wrapper.find('[data-slot="advent-inspect"]').text()).toContain(
          'season.calendar.found',
        ),
      { timeout: 5000 },
    );
    expect(wrapper.get('[data-slot="advent-inspect"]').text()).toContain('A little robot.');
    expect(wrapper.get('[data-slot="advent-inspect"]').text()).not.toContain(
      'season.calendar.in_box',
    );

    await wrapper.find('[data-slot="advent-choose"]').trigger('click');
    const found = wrapper.get('[data-slot="ornament-chooser"] button[data-kind="logo-ff"]');
    expect(found.attributes('aria-pressed')).toBe('true');
    expect(found.attributes('aria-label')).toBe('FF SA robot');
    fetch.mockRestore();
  });

  it('stands the calendar beside the tree, glowing while doors wait', () => {
    expect(
      mountPage({ advent: advent() })
        .find('[data-slot="advent-launcher"]')
        .attributes('data-waiting'),
    ).toBe('true');

    const allOpen = advent();
    allOpen.doors = allOpen.doors.map((door) =>
      Date.parse(door.opensAt) <= Date.now() ? { ...door, opened: true, kind: 'logo-ff' } : door,
    );
    expect(
      mountPage({ advent: allOpen })
        .find('[data-slot="advent-launcher"]')
        .attributes('data-waiting'),
    ).toBeUndefined();
  });

  it('opens up the next advent door at Vilnius midnight without a reload', async () => {
    vi.useFakeTimers({ toFake: ['Date', 'setInterval', 'clearInterval'] });
    vi.setSystemTime(new Date('2026-12-10T23:59:50+02:00'));
    const wrapper = mountPage({ advent: advent(Date.parse('2026-12-10T00:00:00+02:00')) });
    await wrapper.get('[data-slot="advent-open"]').trigger('click');
    const tomorrow = wrapper.get('[data-slot="advent-calendar"] [data-day="11"]');
    expect(tomorrow.attributes('data-state')).toBe('later');

    vi.advanceTimersByTime(15_000);
    await nextTick();

    expect(tomorrow.attributes('data-state')).toBe('ready');
    expect(tomorrow.classes()).toContain('is-today');
    wrapper.unmount();
  });

  it('updates hanging controls through the adjust and cooldown boundaries', async () => {
    vi.useFakeTimers({ toFake: ['Date', 'setInterval', 'clearInterval'] });
    vi.setSystemTime(new Date('2026-12-10T12:00:00+02:00'));
    const mine = ornament({ user: { id: 'u1', name: 'Test User' } });
    const wrapper = mountPage({
      ornaments: [mine],
      mine: {
        ornament: mine,
        allowedKinds: ['bulb'],
        allowedLooks: EVERYONE,
        adjustUntil: '2026-12-10T12:00:10+02:00',
        rehangAt: '2026-12-10T12:00:25+02:00',
      },
    });

    expect(wrapper.find('[data-slot="tree-hang"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('season.tree.adjust_until');
    vi.advanceTimersByTime(15_000);
    await nextTick();
    expect(wrapper.find('[data-slot="tree-hang"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('season.tree.rehang_at');
    vi.advanceTimersByTime(15_000);
    await nextTick();
    expect(wrapper.find('[data-slot="tree-hang"]').exists()).toBe(true);
    wrapper.unmount();
  });

  it('opens an ornament in its dialog from the tree; "Rasti mano" only shows where yours hangs', async () => {
    const mine = ornament({ id: 'm1', user: { id: 'u1', name: 'Test User' }, greeting: null });
    const wrapper = mountPage({
      ornaments: [ornament(), mine],
      mine: {
        ornament: mine,
        allowedKinds: ['bulb'],
        allowedLooks: EVERYONE,
        adjustUntil: null,
        rehangAt: null,
      },
    });

    await wrapper.find('[data-slot="tree-ornament"][role="button"]').trigger('click');
    expect(wrapper.find('[data-slot="ornament-dialog-greeting"]').text()).toContain(
      'Ramių švenčių!',
    );

    const fresh = mountPage({
      ornaments: [ornament(), mine],
      mine: {
        ornament: mine,
        allowedKinds: ['bulb'],
        allowedLooks: EVERYONE,
        adjustUntil: null,
        rehangAt: null,
      },
    });
    await fresh.find('[data-slot="tree-find-mine"]').trigger('click');
    expect(fresh.find('[data-slot="ornament-dialog-view"]').exists()).toBe(false);
    expect(fresh.findAll('[data-slot="ornament-lit"]')).toHaveLength(1);
  });

  it('lights the ornament on the tree, and only that, while its history line is hovered', async () => {
    const wrapper = mountPage();
    const row = wrapper.find('[data-slot="tree-timeline"] li button');

    await row.trigger('pointerenter');
    expect(wrapper.find('[data-slot="tree-ornament"] [data-slot="ornament-lit"]').exists()).toBe(
      true,
    );
    expect(wrapper.find('[data-slot="ornament-card"]').exists()).toBe(false);
    expect(row.classes().some((name) => name.startsWith('hover:bg'))).toBe(false);

    await row.trigger('pointerleave');
    expect(wrapper.find('[data-slot="tree-ornament"] [data-slot="ornament-lit"]').exists()).toBe(
      false,
    );
  });

  it('hearts a greeting straight from the activity list, filling the heart', async () => {
    const fetch = vi.spyOn(globalThis, 'fetch').mockResolvedValue({
      ok: true,
      json: async () => ({ success: true, data: { id: 'o1', hearts: 4, hearted: true } }),
    } as Response);
    const wrapper = mountPage();
    const heart = () => wrapper.find('[data-slot="timeline-heart"]');

    expect(heart().attributes('aria-pressed')).toBe('false');
    expect(heart().classes()).toContain('pointer-coarse:min-w-11');
    await heart().trigger('click');
    await vi.waitFor(() => expect(heart().attributes('aria-pressed')).toBe('true'));
    expect(heart().get('.tabular-nums').text()).toBe('4');
    expect(heart().get('.sr-only').text()).toBe('season.tree.heart_remove');
    expect(heart().find('svg').classes()).toContain('fill-brand');
    fetch.mockRestore();
  });

  it('counts down to the lock under the tree, and stops once it is locked', () => {
    const soon = new Date(Date.now() + (2 * 86400 + 3 * 3600) * 1000).toISOString();

    expect(mountPage({ locksAt: soon }).find('[data-slot="tree-countdown"]').text()).toMatch(
      /season\.tree\.countdown.*02:5\d:\d\d/s,
    );
    expect(
      mountPage({ locksAt: soon, locked: true }).find('[data-slot="tree-countdown"]').exists(),
    ).toBe(false);
  });

  it('shows only the closing date until the last week', () => {
    const later = new Date(Date.now() + 12 * 86400 * 1000).toISOString();
    const text = mountPage({ locksAt: later }).find('[data-slot="tree-countdown"]').text();

    expect(text).toContain('season.tree.closes_on');
    expect(text).not.toMatch(/\d\d:\d\d:\d\d/);
  });

  it('keeps the greeting on the ornament: the panel only finds yours', () => {
    const mine = ornament({ id: 'm1', user: { id: 'u1', name: 'Test User' }, greeting: null });
    const wrapper = mountPage({
      ornaments: [ornament(), mine],
      mine: {
        ornament: mine,
        allowedKinds: ['bulb', 'straw'],
        allowedLooks: EVERYONE,
        adjustUntil: null,
        rehangAt: null,
      },
    });

    expect(wrapper.find('[data-slot="tree-yours"] textarea').exists()).toBe(false);
    expect(wrapper.find('[data-slot="tree-greeting"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="tree-find-mine"]').exists()).toBe(true);
  });

  it('shows a rejected greeting inside the dialog and confirms only a successful save', async () => {
    // No hearts, so opening the dialog asks for nobody and the mocked responses stay the save's.
    const mine = ornament({ user: { id: 'u1', name: 'Test User' }, greeting: null, hearts: 0 });
    const greeting = 'Gražių švenčių!';
    const request = vi
      .spyOn(globalThis, 'fetch')
      .mockResolvedValueOnce(
        new Response(JSON.stringify({ errors: { greeting: ['Greeting declined'] } }), {
          status: 422,
        }),
      )
      .mockResolvedValueOnce(
        new Response(JSON.stringify({ success: true, data: { ...mine, greeting } })),
      );
    const wrapper = mountPage({
      ornaments: [mine],
      mine: {
        ornament: mine,
        allowedKinds: ['bulb'],
        allowedLooks: EVERYONE,
        adjustUntil: null,
        rehangAt: null,
      },
    });
    await wrapper.get('[data-slot="tree-ornament"][role="button"]').trigger('click');
    const form = wrapper.get('[data-slot="ornament-greeting-form"]');
    await form.get('textarea').setValue(greeting);
    await form.trigger('submit');
    await flushPromises();

    expect(form.get('[role="alert"]').text()).toBe('Greeting declined');
    expect(form.find('[role="status"]').exists()).toBe(false);
    expect(
      wrapper.get('[data-slot="ornament-greeting-save"]').attributes('disabled'),
    ).toBeUndefined();

    await form.trigger('submit');
    await flushPromises();
    expect(request).toHaveBeenCalledTimes(2);
    expect(form.find('[role="alert"]').exists()).toBe(false);
    expect(form.get('[role="status"]').text()).toBe('common.saved');
    await form.get('textarea').setValue('A new draft');
    expect(form.find('[role="status"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('lets a moderator hide a greeting on a locked tree', async () => {
    const archived = ornament({ hearts: 0 });
    const request = vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      new Response(
        JSON.stringify({
          success: true,
          data: {
            ...archived,
            greeting: null,
            greeting_original: archived.greeting,
            greeting_hidden: true,
          },
        }),
      ),
    );
    const wrapper = mountPage({
      year: 2025,
      locked: true,
      canModerate: true,
      ornaments: [archived],
    });
    await wrapper.get('[data-slot="tree-ornament"][role="button"]').trigger('click');
    const moderate = wrapper.get('[data-slot="ornament-moderate"]');
    await moderate.trigger('click');
    await flushPromises();

    expect(request).toHaveBeenCalledWith(
      expect.stringContaining('seasonTree.ornaments.hideGreeting'),
      expect.objectContaining({ method: 'POST' }),
    );
    expect(moderate.text()).toBe('season.tree.show_greeting');
    expect(wrapper.get('[data-slot="ornament-dialog-greeting"]').text()).toContain(
      archived.greeting,
    );
    wrapper.unmount();
  });

  it('hides hanging once the tree is locked but keeps the greetings', () => {
    const wrapper = mountPage({ locked: true });

    expect(wrapper.find('[data-slot="tree-yours"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="tree-timeline"]').text()).toContain('Ramių švenčių!');
  });

  it('lists every hanging newest first, with the greeting when there is one', () => {
    const wrapper = mountPage({
      ornaments: [
        ornament(),
        ornament({
          id: 'o2',
          greeting: null,
          user: { id: 'u3', name: 'Lukas' },
          hung_at: '2026-12-05 10:00',
        }),
      ],
    });

    const entries = wrapper.findAll('[data-slot="tree-timeline"] li');
    expect(entries).toHaveLength(2);
    expect(entries[0]?.text()).toContain('Lukas');
    expect(entries[1]?.text()).toContain('Ramių švenčių!');
  });

  it('renders aliased watchers as a plain turtle without a circular avatar and keeps the turtle toggle compact below the history with a tooltip', () => {
    channelMembers.current = [
      {
        id: 'turtle-abc',
        name: 'Vėžliukas',
        profile_photo_path: '/logos/emblems/turtle-santa.svg',
        alias: true,
      },
    ];
    const wrapper = mountPage();
    const watchers = wrapper.get('[data-slot="tree-watchers"]');
    const turtleImg = watchers.get('[data-slot="tree-watcher-turtle"]');

    expect(watchers.text()).toContain('season.tree.watching');
    expect(turtleImg.attributes('src')).toBe('/logos/emblems/turtle-santa.svg');
    expect(turtleImg.attributes('alt')).toBe('season.tree.alias_name');
    expect(watchers.find('[data-slot="avatar"]').exists()).toBe(false);

    const panel = wrapper.get('[data-slot="tree-panel"]');
    const timeline = panel.get('[data-slot="tree-timeline"]').element;
    const turtleControl = panel.get('[data-slot="tree-turtle"]').element;
    expect(
      timeline.compareDocumentPosition(turtleControl) & Node.DOCUMENT_POSITION_FOLLOWING,
    ).toBeTruthy();
    expect(panel.get('[data-slot="tree-turtle-hint"]').attributes('aria-label')).toBe(
      'season.tree.alias_hint',
    );
    expect(panel.get('[data-slot="tree-back"]').classes()).not.toContain('-ml-2.5');
    wrapper.unmount();
  });

  it('offers the Pride rainbow bauble swatch and hides the second colour while selected', async () => {
    const wrapper = mountPage();
    await wrapper.get('[data-slot="ornament-box"]').trigger('click');

    expect(wrapper.find('[data-slot="bulb-second-color"]').exists()).toBe(true);
    const rainbowSwatch = wrapper.get('[data-slot="bulb-colors"] button[data-swatch="rainbow"]');
    await rainbowSwatch.trigger('click');

    expect(rainbowSwatch.attributes('aria-pressed')).toBe('true');
    expect(wrapper.find('[data-slot="bulb-second-color"]').exists()).toBe(false);
    expect(
      wrapper
        .find('[data-slot="ornament-customizer-preview"] [data-slot="rainbow-bulb-gradient"]')
        .exists(),
    ).toBe(true);
    wrapper.unmount();
  });

  it('locks controls, disconnects the channel and ends an active carry when locksAt passes', async () => {
    vi.useFakeTimers({
      toFake: ['Date', 'setTimeout', 'clearTimeout', 'setInterval', 'clearInterval'],
    });
    vi.setSystemTime(new Date('2026-12-24T23:59:50+02:00'));

    const mine = ornament({
      id: 'm1',
      user: { id: 'u1', name: 'Test User' },
      greeting: 'Labas',
      hearts: 0,
    });
    const wrapper = mountPage({
      canModerate: true,
      locksAt: '2026-12-25T00:00:00+02:00',
      ornaments: [ornament(), mine],
      mine: {
        ornament: mine,
        allowedKinds: ['bulb'],
        allowedLooks: EVERYONE,
        adjustUntil: null,
        rehangAt: null,
      },
    });

    receiveCarry({
      kind: 'straw',
      color: null,
      second_color: null,
      finish: 'plywood',
      cord: 'twine',
      border: 'straw',
      string_length: 50,
      x: 0.4,
      y: 0.5,
      user: { id: 'u2', name: 'Gabija Petrauskaitė' },
    });
    await wrapper.get('[data-slot="tree-hang"]').trigger('click');
    await nextTick();

    // Still open just before locksAt.
    vi.advanceTimersByTime(9000);
    await nextTick();
    expect(channelDisconnect).not.toHaveBeenCalled();
    expect(wrapper.find('[data-slot="season-tree-status"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="tree-countdown"]').exists()).toBe(true);
    expect(wrapper.getComponent(TreeStage).props('carrying')).toBe(true);
    expect(wrapper.getComponent(TreeStage).props('carried')).toHaveLength(1);
    expect(wrapper.find('[data-slot="tree-turtle"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="timeline-heart"]').exists()).toBe(true);

    // At locksAt: drop active carry, disconnect channel, clear others' carries and lock every control.
    vi.advanceTimersByTime(1000);
    await nextTick();
    expect(channelWhisperDrop).toHaveBeenCalledWith('u1');
    expect(channelDisconnect).toHaveBeenCalledTimes(1);
    expect(wrapper.getComponent(TreeStage).props('carrying')).toBe(false);
    expect(wrapper.getComponent(TreeStage).props('carried')).toHaveLength(0);
    expect(wrapper.getComponent(TreeStage).props('canGreet')).toBe(false);
    expect(wrapper.find('[data-slot="season-tree-status"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="tree-countdown"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="tree-picture-button"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="tree-hang"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="tree-turtle"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="timeline-heart"]').exists()).toBe(false);
    wrapper.unmount();
  });
});
