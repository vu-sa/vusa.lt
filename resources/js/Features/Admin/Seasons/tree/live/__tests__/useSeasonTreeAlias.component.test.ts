import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h, ref } from 'vue';

import { useSeasonTree, type SeasonTreeProps } from '../useSeasonTree';

const channel = vi.hoisted(() => ({
  connect: vi.fn(),
  disconnect: vi.fn(),
  whisperCarry: vi.fn(),
  whisperDrop: vi.fn(),
  whisperPoke: vi.fn(),
}));

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('../useSeasonTreeChannel', () => ({
  useSeasonTreeChannel: () => ({ members: ref([]), socketId: () => null, ...channel }),
}));

const props = (alias: boolean, locked = true): SeasonTreeProps => ({
  year: 2026,
  locked,
  ornaments: [],
  heartedIds: [],
  mine: {
    ornament: null,
    allowedKinds: ['bulb'],
    allowedLooks: { finish: ['plywood'], cord: ['twine'], border: ['straw'] },
    adjustUntil: null,
    rehangAt: null,
  },
  canModerate: false,
  me: { id: 'u1', name: 'Ieva Petraitytė', alias },
});

function setup(alias: boolean, locked = true) {
  let tree!: ReturnType<typeof useSeasonTree>;
  mount(
    defineComponent({
      setup() {
        tree = useSeasonTree(props(alias, locked));
        return () => h('div');
      },
    }),
  );
  return tree;
}

describe('playing as the turtle', () => {
  beforeEach(() => vi.clearAllMocks());

  it('carries and pokes as yourself by default', () => {
    const tree = setup(false);
    tree.carry({ x: 0.5, y: 0.5 });
    tree.poke('o1', 1);

    expect(channel.whisperCarry).toHaveBeenCalledWith(
      expect.objectContaining({ user: { id: 'u1', name: 'Ieva Petraitytė' } }),
    );
    expect(channel.whisperPoke).toHaveBeenCalledWith('o1', 1, 'u1', false);
  });

  it('carries and pokes as the turtle under a per-visit id, never your own', () => {
    const tree = setup(true);
    tree.carry({ x: 0.5, y: 0.5 });
    tree.poke('o1', 1);
    tree.dropCarry();

    const user = channel.whisperCarry.mock.lastCall?.[0]?.user;
    expect(user).toMatchObject({ name: 'season.tree.alias_name', alias: true });
    expect(user?.id).toMatch(/^turtle-[\da-f-]{36}$/);
    expect(channel.whisperPoke).toHaveBeenCalledWith('o1', 1, user?.id, true);
    expect(channel.whisperDrop).toHaveBeenCalledWith(user?.id);
  });

  it("switching drops the old identity's carry, saves the choice and rejoins the live presence channel", async () => {
    vi.mocked(fetch).mockResolvedValueOnce(new Response(null, { status: 204 }));
    const tree = setup(false, false);
    channel.connect.mockClear();
    channel.disconnect.mockClear();

    await tree.setAsTurtle(true);
    await flushPromises();

    expect(channel.whisperDrop).toHaveBeenCalledWith('u1');
    expect(tree.asTurtle.value).toBe(true);
    const [, init] = vi.mocked(fetch).mock.calls.at(-1)!;
    expect(JSON.parse(String(init?.body))).toEqual({ season_tree_alias: true });
    expect(channel.disconnect).toHaveBeenCalledTimes(1);
    expect(channel.connect).toHaveBeenCalledTimes(1);
  });

  it('goes back without rejoining when saving fails', async () => {
    vi.mocked(fetch).mockResolvedValueOnce(
      new Response(JSON.stringify({ message: 'no' }), { status: 500 }),
    );
    const tree = setup(false, false);
    channel.connect.mockClear();
    channel.disconnect.mockClear();

    await tree.setAsTurtle(true);
    await flushPromises();

    expect(tree.asTurtle.value).toBe(false);
    expect(channel.disconnect).not.toHaveBeenCalled();
    expect(channel.connect).not.toHaveBeenCalled();
  });

  it('suspends live interactions while changing the signed identity', async () => {
    vi.mocked(fetch).mockResolvedValueOnce(new Response(null, { status: 204 }));
    const tree = setup(false, false);

    const switching = tree.setAsTurtle(true);
    tree.carry({ x: 0.5, y: 0.5 });
    tree.poke('o1', 1);

    expect(channel.whisperCarry).not.toHaveBeenCalled();
    expect(channel.whisperPoke).not.toHaveBeenCalled();

    await switching;
    tree.poke('o1', 1);
    expect(channel.whisperPoke).toHaveBeenCalledWith(
      'o1',
      1,
      expect.stringMatching(/^turtle-/),
      true,
    );
  });
});
