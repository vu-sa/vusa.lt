import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import type { SeasonRewardsData } from '../live/types';
import OrnamentLooks from '../panel/OrnamentLooks.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const mountLooks = (overrides: Partial<SeasonRewardsData> = {}) => {
  const rewards: SeasonRewardsData = {
    personal: { unlocked: false, green: 1, total: 2 },
    padalinys: {
      unlocked: false,
      tenant: null,
      tenants: [{ name: 'VU SA MIF', green: 15, total: 21, needed: 2 }],
    },
    tasks: { mine: true, padalinys: true },
    ...overrides,
  };
  return mount(OrnamentLooks, {
    props: {
      kind: 'bulb',
      color: null,
      allowed: { finish: ['plywood'], cord: ['twine'], border: ['straw'] },
      rewards,
      finish: 'plywood',
      cord: 'twine',
    },
  });
};

const linkedTiers = (overrides: Partial<SeasonRewardsData> = {}) =>
  mountLooks(overrides)
    .findAll('[data-slot="ornament-rewards"] [data-tasks-link]')
    .map((link) => link.attributes('data-tasks-link'));

describe('tasks behind a locked look', () => {
  it('links each locked tier to its task list', () => {
    expect(linkedTiers()).toEqual(['personal', 'padalinys']);
  });

  it('links only to lists that would show the viewer something', () => {
    expect(linkedTiers({ tasks: { mine: false, padalinys: true } })).toEqual(['padalinys']);
    expect(linkedTiers({ tasks: { mine: true, padalinys: false } })).toEqual(['personal']);
  });

  it('drops the personal link when every institution is up to date', () => {
    expect(linkedTiers({ personal: { unlocked: false, green: 2, total: 2 } })).toEqual([
      'padalinys',
    ]);
  });

  it('links from the note of a tapped locked look too, only underlined', async () => {
    const wrapper = mountLooks();
    expect(wrapper.find('[data-slot="ornament-look-note"] [data-tasks-link]').exists()).toBe(false);

    await wrapper.get('[data-look="cord"] [data-option="ribbon"]').trigger('click');
    const link = wrapper.get(
      '[data-look="cord"] [data-slot="ornament-look-note"] [data-tasks-link="personal"]',
    );

    expect(wrapper.get('[data-look="cord"] [data-slot="ornament-look-note"]').text()).toMatch(
      /\S season\.tree\.tier_personal_tasks$/,
    );
    expect(link.classes()).toContain('underline');
    expect(link.classes()).not.toContain('text-brand');
  });

  it('drops the link once the tier is unlocked', () => {
    expect(linkedTiers({ personal: { unlocked: true, green: 2, total: 2 } })).toEqual([
      'padalinys',
    ]);
  });
});
