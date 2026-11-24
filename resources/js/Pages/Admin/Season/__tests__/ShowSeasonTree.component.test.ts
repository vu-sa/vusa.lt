import { describe, expect, it, vi } from 'vitest';
import { defineComponent, ref } from 'vue';
import { mount } from '@vue/test-utils';

import { commonStubs } from '@/tests/stubs';

import ShowSeasonTree from '@/Pages/Admin/Season/ShowSeasonTree.vue';
import type { AllowedLooks, TreeOrnamentData } from '@/Features/Admin/Seasons/tree/live/types';
import { LOGO_KINDS } from '@/Features/Admin/Seasons/tree/ornament/types';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Features/Admin/Seasons/tree/live/useSeasonTreeChannel', () => ({
  useSeasonTreeChannel: () => ({
    members: ref([]),
    connect: vi.fn(),
    whisperCarry: vi.fn(),
    whisperDrop: vi.fn(),
    whisperPoke: vi.fn(),
    socketId: () => null,
  }),
}));

// reka-ui's Slider measures itself on mount; jsdom ships no ResizeObserver.
const SliderStub = defineComponent({ name: 'SliderStub', props: ['modelValue'], template: '<input type="range">' });

// Only the overlays: the rest of the shared set stubs the sky toggle's menu half-way.
const overlayStubs = Object.fromEntries(Object.entries(commonStubs).filter(([name]) => /^(Dialog|Tooltip)/.test(name)));

const ornament = (overrides: Partial<TreeOrnamentData> = {}): TreeOrnamentData => ({
  id: 'o1',
  user: { id: 'u2', name: 'Gabija Petrauskaitė' },
  tenant: 'VU SA MIF',
  kind: 'bulb',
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
const advent = () => ({
  today: 10,
  doors: Array.from({ length: 24 }, (_, index) => ({
    day: index + 1,
    kind: index + 1 === 3 ? 'logo-coins' : null,
    opensAt: new Date(Date.now() + (index + 1 - 10) * 86_400_000 - 3_600_000).toISOString(),
    opened: index + 1 === 3,
    empty: false,
  })),
});

const rewards = {
  personal: { unlocked: false, green: 1, total: 2 },
  padalinys: { unlocked: false, tenant: null, tenants: [{ name: 'VU SA MIF', green: 15, total: 21, needed: 2 }] },
};

function mountPage(overrides: Record<string, unknown> = {}) {
  return mount(ShowSeasonTree, {
    props: {
      year: 2026,
      locked: false,
      ornaments: [ornament()],
      heartedIds: [],
      mine: { ornament: null, allowedKinds: ['bulb', 'straw'], allowedLooks: EVERYONE, adjustUntil: null, rehangAt: null },
      canModerate: false,
      me: { id: 'u1', name: 'Test User' },
      locksAt: '2026-12-24 00:00',
      ...overrides,
    },
    global: { stubs: { ...overlayStubs, Slider: SliderStub } },
  });
}

describe('ShowSeasonTree', () => {
  it('stands outside the admin shell', () => {
    expect('layout' in ShowSeasonTree).toBe(true);
    expect((ShowSeasonTree as { layout?: unknown }).layout).toBeUndefined();
  });

  it('opens the whole collection from the box, customises there, and hangs from it', async () => {
    const wrapper = mountPage();
    const tile = (kind: string) => wrapper.find(`[data-slot="ornament-chooser"] button[data-kind="${kind}"]`);

    expect(wrapper.find('[data-slot="ornament-chooser"]').exists()).toBe(false);
    await wrapper.find('[data-slot="ornament-box"]').trigger('click');
    expect(wrapper.findAll('[data-slot="ornament-chooser"] button[data-kind]')).toHaveLength(8 + LOGO_KINDS.length);
    expect(wrapper.findAll('[data-category="vusa"] button[data-kind^="logo-"]')).toHaveLength(LOGO_KINDS.length);

    // Not yours yet: it stays unpicked and says where to find it.
    await tile('logo-knf').trigger('click');
    expect(tile('logo-knf').attributes('aria-disabled')).toBe('true');
    expect(wrapper.find('[data-slot="ornament-locked-note"]').text()).toContain('season.tree.locked_kind');
    expect(tile('bulb').attributes('aria-checked')).toBe('true');

    // Clicking the drawing, not just the tile edge, picks it; the customiser follows in the dialog.
    await tile('straw').find('[data-slot="tree-ornament"]').trigger('click');
    expect(wrapper.find('[data-slot="ornament-dialog"] [data-slot="ornament-customizer"]').text()).toContain('season.tree.kind_straw');
    expect(wrapper.find('[data-slot="tree-yours-kind"]').text()).toContain('season.tree.kind_bulb');

    await wrapper.find('[data-slot="ornament-dialog-hang"]').trigger('click');
    expect(wrapper.find('[data-slot="ornament-chooser"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="tree-yours"]').text()).toContain('season.tree.carrying_hint');
  });

  it('offers only the earned looks, saying exactly what a locked one still needs', async () => {
    const wrapper = mountPage({ rewards, mine: { ornament: null, allowedKinds: ['bulb', 'logo-knf'], allowedLooks: EVERYONE, adjustUntil: null, rehangAt: null } });
    await wrapper.find('[data-slot="ornament-box"]').trigger('click');
    await wrapper.find('[data-slot="ornament-chooser"] button[data-kind="logo-knf"]').trigger('click');
    const option = (look: string, value: string) => wrapper.find(`[data-look="${look}"] [data-option="${value}"]`);

    await option('finish', 'gilded').trigger('click');
    expect(option('finish', 'gilded').attributes('aria-checked')).toBe('false');
    expect(wrapper.find('[data-look="finish"] [data-slot="ornament-look-note"]').text()).toContain('season.tree.tier_personal_progress');
    expect(wrapper.find('[data-slot="ornament-rewards"] [data-tier="padalinys"]').text()).toContain('season.tree.tier_padalinys_progress');

    // A string is for every kind; a material only for the VU SA cut-outs.
    await wrapper.find('[data-slot="ornament-chooser"] button[data-kind="bulb"]').trigger('click');
    expect(wrapper.find('[data-look="finish"]').exists()).toBe(false);
    expect(option('cord', 'twine').attributes('aria-checked')).toBe('true');
  });

  it('opens today\'s door, shows what was behind it and takes it to the box', async () => {
    const fetch = vi.spyOn(globalThis, 'fetch').mockResolvedValue({
      ok: true,
      json: async () => ({ success: true, data: { day: 10, kind: 'logo-tf', opened_at: '2026-12-10T09:00:00+02:00', allowedKinds: ['bulb', 'straw', 'logo-tf'] } }),
    } as Response);
    const wrapper = mountPage({ advent: advent() });
    const door = (day: number) => wrapper.find(`[data-slot="advent-calendar"] [data-day="${day}"]`);

    expect(wrapper.find('[data-slot="advent-status"]').text()).toContain('season.calendar.today_hint');
    await wrapper.find('[data-slot="advent-open"]').trigger('click');
    expect(door(10).attributes('data-state')).toBe('ready');
    expect(door(3).attributes('data-state')).toBe('opened');
    expect(door(9).classes()).toContain('is-waiting');
    expect(door(10).classes()).toContain('is-today');

    // Tomorrow's door stays shut and says when it opens.
    await door(11).trigger('click');
    expect(door(11).attributes('data-state')).toBe('later');
    expect(wrapper.find('[data-slot="advent-detail"]').text()).toContain('season.calendar.door_opens');

    await door(10).trigger('click');
    await vi.waitFor(() => expect(door(10).attributes('data-state')).toBe('opened'));
    expect(fetch).toHaveBeenCalledWith(expect.stringContaining('seasonTree.doors.open'), expect.objectContaining({ method: 'POST' }));
    // Once the door has swung, the found ornament is shown up close in its own dialog.
    await vi.waitFor(() => expect(wrapper.find('[data-slot="advent-inspect"]').text()).toContain('season.calendar.found'), { timeout: 5000 });

    await wrapper.find('[data-slot="advent-choose"]').trigger('click');
    expect(wrapper.find('[data-slot="ornament-chooser"] button[data-kind="logo-tf"]').attributes('aria-checked')).toBe('true');
    fetch.mockRestore();
  });

  it('stands the calendar beside the tree, glowing while doors wait', () => {
    expect(mountPage({ advent: advent() }).find('[data-slot="advent-launcher"]').attributes('data-waiting')).toBe('true');

    const allOpen = advent();
    allOpen.doors = allOpen.doors.map(door => (Date.parse(door.opensAt) <= Date.now() ? { ...door, opened: true, kind: 'logo-kd' } : door));
    expect(mountPage({ advent: allOpen }).find('[data-slot="advent-launcher"]').attributes('data-waiting')).toBeUndefined();
  });

  it('opens an ornament in its dialog from the tree; "Rasti mano" only shows where yours hangs', async () => {
    const mine = ornament({ id: 'm1', user: { id: 'u1', name: 'Test User' }, greeting: null });
    const wrapper = mountPage({ ornaments: [ornament(), mine], mine: { ornament: mine, allowedKinds: ['bulb'], allowedLooks: EVERYONE, adjustUntil: null, rehangAt: null } });

    await wrapper.find('[data-slot="tree-ornament"][role="button"]').trigger('click');
    expect(wrapper.find('[data-slot="ornament-dialog-greeting"]').text()).toContain('Ramių švenčių!');

    const fresh = mountPage({ ornaments: [ornament(), mine], mine: { ornament: mine, allowedKinds: ['bulb'], allowedLooks: EVERYONE, adjustUntil: null, rehangAt: null } });
    await fresh.find('[data-slot="tree-find-mine"]').trigger('click');
    expect(fresh.find('[data-slot="ornament-dialog-view"]').exists()).toBe(false);
    expect(fresh.findAll('[data-slot="ornament-lit"]')).toHaveLength(1);
  });

  it('lights the ornament on the tree, and only that, while its history line is hovered', async () => {
    const wrapper = mountPage();
    const row = wrapper.find('[data-slot="tree-timeline"] li button');

    await row.trigger('pointerenter');
    expect(wrapper.find('[data-slot="tree-ornament"] [data-slot="ornament-lit"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="ornament-card"]').exists()).toBe(false);
    expect(row.classes().some(name => name.startsWith('hover:bg'))).toBe(false);

    await row.trigger('pointerleave');
    expect(wrapper.find('[data-slot="tree-ornament"] [data-slot="ornament-lit"]').exists()).toBe(false);
  });

  it('hearts a greeting straight from the activity list, filling the heart', async () => {
    const fetch = vi.spyOn(globalThis, 'fetch').mockResolvedValue({ ok: true, json: async () => ({ success: true, data: { id: 'o1', hearts: 4, hearted: true } }) } as Response);
    const wrapper = mountPage();
    const heart = () => wrapper.find('[data-slot="timeline-heart"]');

    expect(heart().attributes('aria-pressed')).toBe('false');
    await heart().trigger('click');
    await vi.waitFor(() => expect(heart().attributes('aria-pressed')).toBe('true'));
    expect(heart().text()).toBe('4');
    expect(heart().find('svg').classes()).toContain('fill-brand');
    fetch.mockRestore();
  });

  it('counts down to the lock under the tree, and stops once it is locked', () => {
    const soon = new Date(Date.now() + (2 * 86400 + 3 * 3600) * 1000).toISOString();

    expect(mountPage({ locksAt: soon }).find('[data-slot="tree-countdown"]').text()).toMatch(/season\.tree\.countdown.*02:5\d:\d\d/s);
    expect(mountPage({ locksAt: soon, locked: true }).find('[data-slot="tree-countdown"]').exists()).toBe(false);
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
      mine: { ornament: mine, allowedKinds: ['bulb', 'straw'], allowedLooks: EVERYONE, adjustUntil: null, rehangAt: null },
    });

    expect(wrapper.find('[data-slot="tree-yours"] textarea').exists()).toBe(false);
    expect(wrapper.find('[data-slot="tree-greeting"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="tree-find-mine"]').exists()).toBe(true);
  });

  it('hides hanging once the tree is locked but keeps the greetings', () => {
    const wrapper = mountPage({ locked: true });

    expect(wrapper.find('[data-slot="tree-yours"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="tree-timeline"]').text()).toContain('Ramių švenčių!');
  });

  it('lists every hanging newest first, with the greeting when there is one', () => {
    const wrapper = mountPage({ ornaments: [
      ornament(),
      ornament({ id: 'o2', greeting: null, user: { id: 'u3', name: 'Lukas' }, hung_at: '2026-12-05 10:00' }),
    ] });

    const entries = wrapper.findAll('[data-slot="tree-timeline"] li');
    expect(entries).toHaveLength(2);
    expect(entries[0]?.text()).toContain('Lukas');
    expect(entries[1]?.text()).toContain('Ramių švenčių!');
  });
});
