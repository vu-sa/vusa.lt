import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import SeasonTreeCard from '../SeasonTreeCard.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const card = (tree: { mineHung: boolean; locked: boolean }) =>
  mount(SeasonTreeCard, {
    props: { tree: { year: 2026, count: 12, snowCover: 0, ornaments: [], ...tree } },
  })
    .find('[data-slot="season-tree-card-action"]')
    .text();

describe('SeasonTreeCard', () => {
  it('invites you to hang yours until you have', () => {
    expect(card({ mineHung: false, locked: false })).toBe('season.card.hang');
  });

  it('offers just a look once yours is hung or the tree is closed', () => {
    expect(card({ mineHung: true, locked: false })).toBe('season.card.view');
    expect(card({ mineHung: false, locked: true })).toBe('season.card.view');
  });
});

describe('SeasonTreeCard unopened doors', () => {
  it('mentions unopened advent doors only while there are some', () => {
    const doors = (unopenedDoors: boolean) =>
      mount(SeasonTreeCard, {
        props: {
          tree: {
            year: 2026,
            count: 12,
            snowCover: 0,
            ornaments: [],
            mineHung: true,
            locked: false,
            unopenedDoors,
          },
        },
      }).find('[data-slot="season-tree-unopened-doors"]');

    expect(doors(true).text()).toContain('season.calendar.home_doors');
    expect(doors(false).exists()).toBe(false);
  });
});
