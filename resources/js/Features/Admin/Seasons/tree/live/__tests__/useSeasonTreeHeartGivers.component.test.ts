import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h, ref } from 'vue';

import type { TreeOrnamentData } from '../types';
import { useSeasonTree } from '../useSeasonTree';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('../useSeasonTreeChannel', () => ({
  useSeasonTreeChannel: () => ({
    members: ref([]),
    socketId: () => null,
    connect: vi.fn(),
    disconnect: vi.fn(),
  }),
}));

const ornament = { id: 'o1', user: { id: 'u2', name: 'Ona' }, hearts: 2 } as TreeOrnamentData;

function setup() {
  let tree!: ReturnType<typeof useSeasonTree>;
  mount(
    defineComponent({
      setup() {
        tree = useSeasonTree({
          year: 2026,
          locked: true,
          ornaments: [ornament],
          heartedIds: [],
          mine: {
            ornament: null,
            allowedKinds: ['bulb'],
            allowedLooks: { finish: ['plywood'], cord: ['twine'], border: ['straw'] },
            adjustUntil: null,
            rehangAt: null,
          },
          canModerate: false,
          me: { id: 'u1', name: 'Ieva' },
        });
        return () => h('div');
      },
    }),
  );
  return tree;
}

const respond = (users: { id: string; name: string }[]) =>
  new Response(JSON.stringify({ success: true, data: { id: 'o1', users } }));

describe('who left hearts', () => {
  afterEach(() => vi.restoreAllMocks());

  it('asks once per heart count, so hovering again costs nothing until someone hearts it', async () => {
    const request = vi
      .spyOn(globalThis, 'fetch')
      .mockImplementation(async () => respond([{ id: 'u3', name: 'Jonas' }]));
    const tree = setup();

    expect(await tree.heartGivers('o1')).toEqual([{ id: 'u3', name: 'Jonas' }]);
    await tree.heartGivers('o1');
    expect(request).toHaveBeenCalledTimes(1);
    expect(request).toHaveBeenCalledWith(
      expect.stringContaining('seasonTree.ornaments.hearts'),
      expect.objectContaining({ method: 'GET' }),
    );

    request.mockImplementation(async (url) =>
      /ornaments\.heart\b(?!s)/.test(String(url))
        ? new Response(
            JSON.stringify({ success: true, data: { id: 'o1', hearts: 3, hearted: true } }),
          )
        : respond([
            { id: 'u1', name: 'Ieva' },
            { id: 'u3', name: 'Jonas' },
          ]),
    );
    await tree.toggleHeart('o1');
    expect(tree.ornaments.value[0]?.hearts).toBe(3);
    expect(await tree.heartGivers('o1')).toHaveLength(2);
    expect(request).toHaveBeenCalledTimes(3);
  });
});
