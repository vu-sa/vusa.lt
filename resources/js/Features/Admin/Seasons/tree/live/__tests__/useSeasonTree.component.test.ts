import { router } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h, ref } from 'vue';

import type { CarriedOrnament, SeasonTreeMine, TreeOrnamentData } from '../types';
import { useSeasonTree, type SeasonTreeProps } from '../useSeasonTree';
import type { SeasonTreeChannelHandlers } from '../useSeasonTreeChannel';

const channel = vi.hoisted(() => ({
  connect: vi.fn(),
  disconnect: vi.fn(),
  whisperCarry: vi.fn(),
  whisperDrop: vi.fn(),
  whisperPoke: vi.fn(),
  handlers: {} as SeasonTreeChannelHandlers,
}));

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('../useSeasonTreeChannel', () => ({
  useSeasonTreeChannel: (_year: number, handlers: SeasonTreeChannelHandlers) => {
    channel.handlers = handlers;
    return { members: ref([]), socketId: () => '123.456', ...channel };
  },
}));

const ornament = (overrides: Partial<TreeOrnamentData> = {}): TreeOrnamentData => ({
  id: 'o1',
  user: { id: 'u1', name: 'Ieva Petraitytė' },
  tenant: 'VU SA MIF',
  kind: 'bulb',
  emblem: null,
  color: '#c82032',
  second_color: null,
  finish: 'plywood',
  cord: 'twine',
  border: 'straw',
  string_length: 50,
  x: 0.5,
  y: 0.6,
  greeting: null,
  greeting_hidden: false,
  hearts: 0,
  hung_at: '2026-12-10T12:00:00+02:00',
  ...overrides,
});

const baseMine = (overrides: Partial<SeasonTreeMine> = {}): SeasonTreeMine => ({
  ornament: null,
  allowedKinds: ['bulb'],
  allowedLooks: { finish: ['plywood'], cord: ['twine'], border: ['straw'] },
  adjustUntil: null,
  rehangAt: null,
  ...overrides,
});

const remoteCarry: CarriedOrnament = {
  kind: 'straw',
  color: null,
  second_color: null,
  finish: 'plywood',
  cord: 'twine',
  border: 'straw',
  string_length: 50,
  x: 0.4,
  y: 0.5,
  user: { id: 'u2', name: 'Gabija' },
};

function setup(overrides: Partial<SeasonTreeProps> = {}) {
  let tree!: ReturnType<typeof useSeasonTree>;
  const wrapper = mount(
    defineComponent({
      setup() {
        tree = useSeasonTree({
          year: 2026,
          locked: false,
          locksAt: '2026-12-25T00:00:00+02:00',
          ornaments: [],
          heartedIds: [],
          mine: baseMine(),
          canModerate: false,
          me: { id: 'u1', name: 'Ieva Petraitytė' },
          ...overrides,
        });
        return () => h('div');
      },
    }),
  );
  return { tree, unmount: () => wrapper.unmount() };
}

function setVisibility(state: DocumentVisibilityState) {
  Object.defineProperty(document, 'visibilityState', { configurable: true, value: state });
}

describe('useSeasonTree', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    setVisibility('visible');
  });

  afterEach(() => {
    setVisibility('visible');
    vi.useRealTimers();
  });

  it('updates mine from the save response without calling router.reload or storing mine in ornaments', async () => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-12-10T12:00:00+02:00'));

    const savedOrnament = ornament();
    const nextMine: SeasonTreeMine = {
      ornament: savedOrnament,
      allowedKinds: ['bulb', 'straw'],
      allowedLooks: { finish: ['plywood', 'gilded'], cord: ['twine'], border: ['straw'] },
      adjustUntil: '2026-12-10T12:05:00+02:00',
      rehangAt: '2026-12-11T12:00:00+02:00',
    };
    vi.mocked(fetch).mockResolvedValueOnce(
      new Response(
        JSON.stringify({
          success: true,
          data: { ...savedOrnament, mine: nextMine },
        }),
      ),
    );

    const { tree, unmount } = setup();
    const returned = await tree.hang({ x: 0.5, y: 0.6 });
    await flushPromises();

    expect(router.reload).not.toHaveBeenCalled();
    expect(tree.mine.value).toEqual(nextMine);
    expect(returned).toEqual(savedOrnament);
    expect('mine' in (returned ?? {})).toBe(false);
    expect(tree.ornaments.value).toEqual([savedOrnament]);
    expect('mine' in (tree.ornaments.value[0] ?? {})).toBe(false);
    unmount();
  });

  it('disconnects the channel, clears carries and locks only when locksAt passes', () => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-12-24T23:59:50+02:00'));

    const { tree, unmount } = setup({ locksAt: '2026-12-25T00:00:00+02:00' });
    channel.handlers.onCarry?.(remoteCarry);

    expect(channel.connect).toHaveBeenCalledTimes(1);
    expect(tree.locked.value).toBe(false);
    expect(tree.carried.size).toBe(1);

    vi.advanceTimersByTime(9999);
    expect(tree.locked.value).toBe(false);
    expect(channel.disconnect).not.toHaveBeenCalled();
    expect(tree.carried.size).toBe(1);

    vi.advanceTimersByTime(1);
    expect(tree.locked.value).toBe(true);
    expect(channel.disconnect).toHaveBeenCalledTimes(1);
    expect(tree.carried.size).toBe(0);
    unmount();
  });

  it('caps timers beyond 2^31 - 1 ms and re-arms until locksAt passes', () => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-11-20T00:00:00+02:00'));
    const locksAt = '2026-12-25T00:00:00+02:00';
    const totalMs = Date.parse(locksAt) - Date.now();
    expect(totalMs).toBeGreaterThan(2_147_483_647);

    const { tree, unmount } = setup({ locksAt });
    expect(tree.locked.value).toBe(false);

    vi.advanceTimersByTime(2_147_483_647);
    expect(tree.locked.value).toBe(false);
    expect(channel.disconnect).not.toHaveBeenCalled();

    vi.advanceTimersByTime(totalMs - 2_147_483_647);
    expect(tree.locked.value).toBe(true);
    expect(channel.disconnect).toHaveBeenCalledTimes(1);
    unmount();
  });

  it('locks when a hidden tab becomes visible past locksAt', () => {
    vi.useFakeTimers({ toFake: ['Date'] });
    vi.setSystemTime(new Date('2026-12-24T23:59:50+02:00'));
    setVisibility('hidden');

    const { tree, unmount } = setup({ locksAt: '2026-12-25T00:00:00+02:00' });
    channel.handlers.onCarry?.(remoteCarry);

    vi.setSystemTime(new Date('2026-12-25T00:01:00+02:00'));
    setVisibility('visible');
    document.dispatchEvent(new Event('visibilitychange'));

    expect(tree.locked.value).toBe(true);
    expect(channel.disconnect).toHaveBeenCalledTimes(1);
    expect(tree.carried.size).toBe(0);
    unmount();
  });

  it('cleans up the lock timer and visibility listener on unmount', () => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-12-24T23:59:50+02:00'));
    const removeSpy = vi.spyOn(document, 'removeEventListener');

    const { unmount } = setup({ locksAt: '2026-12-25T00:00:00+02:00' });
    unmount();

    expect(removeSpy).toHaveBeenCalledWith('visibilitychange', expect.any(Function));
    vi.advanceTimersByTime(60_000);
    expect(channel.disconnect).not.toHaveBeenCalled();
    removeSpy.mockRestore();
  });

  it('does not reconnect in setAsTurtle after locksAt passes', async () => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-12-24T23:59:50+02:00'));

    let resolvePref: (response: Response) => void = () => {};
    vi.mocked(fetch).mockReturnValueOnce(
      new Promise<Response>((resolve) => {
        resolvePref = resolve;
      }),
    );

    const { tree, unmount } = setup({ locksAt: '2026-12-25T00:00:00+02:00' });
    channel.connect.mockClear();
    channel.disconnect.mockClear();

    const switching = tree.setAsTurtle(true);
    vi.advanceTimersByTime(10_000);
    expect(tree.locked.value).toBe(true);
    expect(channel.disconnect).toHaveBeenCalledTimes(1);

    resolvePref(new Response(null, { status: 204 }));
    await switching;
    await flushPromises();

    expect(channel.connect).not.toHaveBeenCalled();

    // Switching again after lock must also stay disconnected.
    vi.mocked(fetch).mockResolvedValueOnce(new Response(null, { status: 204 }));
    await tree.setAsTurtle(false);
    await flushPromises();
    expect(channel.connect).not.toHaveBeenCalled();
    unmount();
  });
});
