import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';

import { useSeasonTree, type SeasonTreeProps } from '../useSeasonTree';

const channel = vi.hoisted(() => ({
  whisperCarry: vi.fn(),
  whisperDrop: vi.fn(),
  whisperPoke: vi.fn(),
}));

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('../useSeasonTreeChannel', () => ({
  useSeasonTreeChannel: () => ({ members: ref([]), connect: vi.fn(), socketId: () => null, ...channel }),
}));

const props = (alias: boolean): SeasonTreeProps => ({
  year: 2026,
  locked: true,
  ornaments: [],
  heartedIds: [],
  mine: { ornament: null, allowedKinds: ['bulb'], allowedLooks: { finish: ['plywood'], cord: ['twine'], border: ['straw'] }, adjustUntil: null, rehangAt: null },
  canModerate: false,
  me: { id: 'u1', name: 'Ieva Petraitytė', alias },
});

function setup(alias: boolean) {
  let tree!: ReturnType<typeof useSeasonTree>;
  mount(defineComponent({
    setup() {
      tree = useSeasonTree(props(alias));
      return () => h('div');
    },
  }));
  return tree;
}

describe('playing as the turtle', () => {
  beforeEach(() => vi.clearAllMocks());

  it('carries and pokes as yourself by default', () => {
    const tree = setup(false);
    tree.carry({ x: 0.5, y: 0.5 });
    tree.poke('o1', 1);

    expect(channel.whisperCarry).toHaveBeenCalledWith(expect.objectContaining({ user: { id: 'u1', name: 'Ieva Petraitytė' } }));
    expect(channel.whisperPoke).toHaveBeenCalledWith('o1', 1, 'u1', false);
  });

  it('carries and pokes as the turtle under a per-visit id, never your own', () => {
    const tree = setup(true);
    tree.carry({ x: 0.5, y: 0.5 });
    tree.poke('o1', 1);
    tree.dropCarry();

    const user = channel.whisperCarry.mock.lastCall?.[0]?.user;
    expect(user).toMatchObject({ name: 'season.tree.alias_name', alias: true });
    expect(user?.id).toMatch(/^turtle-/);
    expect(channel.whisperPoke).toHaveBeenCalledWith('o1', 1, user?.id, true);
    expect(channel.whisperDrop).toHaveBeenCalledWith(user?.id);
  });

  it('switching drops the old identity\'s carry and saves the choice', async () => {
    vi.mocked(fetch).mockResolvedValueOnce(new Response(null, { status: 204 }));
    const tree = setup(false);

    await tree.setAsTurtle(true);
    await flushPromises();

    expect(channel.whisperDrop).toHaveBeenCalledWith('u1');
    expect(tree.asTurtle.value).toBe(true);
    const [, init] = vi.mocked(fetch).mock.calls.at(-1)!;
    expect(JSON.parse(String(init?.body))).toEqual({ season_tree_alias: true });
  });

  it('goes back when saving fails', async () => {
    vi.mocked(fetch).mockResolvedValueOnce(new Response(JSON.stringify({ message: 'no' }), { status: 500 }));
    const tree = setup(false);

    await tree.setAsTurtle(true);
    await flushPromises();

    expect(tree.asTurtle.value).toBe(false);
  });
});
