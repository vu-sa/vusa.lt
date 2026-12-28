import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import type { CarriedOrnament, TreeOrnamentData } from '../live/types';
import OrnamentDialog from '../ornament/OrnamentDialog.vue';
import SeasonTree from '../SeasonTree.vue';
import TreeStage from '../TreeStage.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const ornament = (id: string, userId: string): TreeOrnamentData => ({
  id,
  user: { id: userId, name: userId },
  tenant: null,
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
  greeting: null,
  greeting_hidden: false,
  hearts: 0,
  hung_at: '2026-12-02 18:40',
});

const carriedBy = (userId: string): CarriedOrnament => ({
  user: { id: userId, name: userId },
  kind: 'straw',
  color: null,
  second_color: null,
  finish: 'plywood',
  cord: 'twine',
  border: 'straw',
  string_length: 50,
  x: 0.4,
  y: 0.5,
});

function mountStage(
  overrides: { carrying?: boolean; carried?: CarriedOrnament[]; turnable?: boolean } = {},
) {
  return mount(TreeStage, {
    props: {
      label: 'Eglutė',
      ornaments: [ornament('mine', 'me'), ornament('theirs', 'them')],
      carried: overrides.carried ?? [],
      hearted: new Set<string>(),
      meId: 'me',
      canModerate: false,
      carrying: overrides.carrying ?? false,
      turnable: overrides.turnable,
      draft: {
        kind: 'bulb',
        color: '#d94a3d',
        second_color: null,
        finish: 'plywood',
        cord: 'twine',
        border: 'straw',
        string_length: 50,
      },
      poke: null,
    },
  });
}

const hungLabels = (wrapper: ReturnType<typeof mount>) =>
  wrapper
    .findAll('[data-slot="tree-ornament"][role="button"]')
    .map((node) => node.attributes('aria-label'));

describe('TreeStage', () => {
  it('turns the tree toward the mouse only when turning is on and nothing is carried', () => {
    expect(mountStage().findComponent(SeasonTree).props('sway')).toBe(false);
    expect(mountStage({ turnable: true }).findComponent(SeasonTree).props('sway')).toBe(true);
    expect(
      mountStage({ turnable: true, carrying: true }).findComponent(SeasonTree).props('sway'),
    ).toBe(false);
  });

  it('shows every hung ornament while nobody is moving one', () => {
    expect(hungLabels(mountStage())).toHaveLength(2);
  });

  it('lifts your ornament off the tree while you carry it to a new spot', () => {
    expect(hungLabels(mountStage({ carrying: true }))).toEqual(['them — season.tree.kind_bulb']);
  });

  it('floats a heart up from an ornament when its count goes up', async () => {
    const wrapper = mountStage();
    expect(wrapper.findAll('[data-slot="floating-heart"]')).toHaveLength(0);

    await wrapper.setProps({
      ornaments: [ornament('mine', 'me'), { ...ornament('theirs', 'them'), hearts: 1 }],
    });

    expect(wrapper.findAll('[data-slot="floating-heart"]')).toHaveLength(1);
  });

  it('floats up the face of someone else who touches an ornament, never your own', async () => {
    const wrapper = mountStage();
    const members = [
      { id: 'them', name: 'Gabija Petrauskaitė', profile_photo_path: null },
      { id: 'me', name: 'Test User', profile_photo_path: null },
    ];
    await wrapper.setProps({ members, poke: { id: 'mine', direction: 1, at: 1, by: 'me' } });
    await flushPromises();
    expect(wrapper.findAll('[data-slot="floating-avatar"]')).toHaveLength(0);

    await wrapper.setProps({ poke: { id: 'mine', direction: 1, at: 2, by: 'them' } });
    await flushPromises();
    expect(wrapper.find('[data-slot="floating-avatar"]').text()).toBe('GP');
    expect(wrapper.find('[data-slot="floating-avatar"] circle').exists()).toBe(true);
  });

  it('floats the turtle plainly without a circle when an aliased member pokes an ornament', async () => {
    const wrapper = mountStage();
    await wrapper.setProps({
      poke: { id: 'mine', direction: 1, at: 3, by: 'turtle-abc', alias: true },
    });
    await flushPromises();

    const floating = wrapper.get('[data-slot="floating-avatar"]');
    const image = floating.get('[data-slot="floating-turtle"]');
    expect(image.attributes('href')).toBe('/logos/emblems/turtle-santa.svg');
    expect(image.attributes('clip-path')).toBeUndefined();
    expect(floating.find('circle').exists()).toBe(false);
  });

  it.each([
    ['touch', null],
    ['mouse', 'theirs'],
  ])(
    'a %s tap on an ornament opens its dialog only for a mouse (touch pins its card)',
    async (pointerType, opened) => {
      const wrapper = mountStage();
      const theirs = wrapper.find(
        '[data-slot="tree-ornament"][aria-label="them — season.tree.kind_bulb"]',
      );

      await theirs.trigger('pointerdown', { pointerType });
      await theirs.trigger('click');

      expect(wrapper.findComponent(OrnamentDialog).props('ornament')?.id ?? null).toBe(opened);
    },
  );

  it("lifts someone else's ornament while they carry it", () => {
    expect(hungLabels(mountStage({ carried: [carriedBy('them')] }))).toEqual([
      'season.tree.yours — season.tree.kind_bulb',
    ]);
  });

  it("shows the turtle over a carry played as the turtle, and lifts nobody's ornament", async () => {
    const turtle: CarriedOrnament = {
      ...carriedBy('turtle-abc'),
      user: { id: 'turtle-abc', name: 'season.tree.alias_name', alias: true },
    };
    const wrapper = mountStage();
    await wrapper.setProps({ carried: [turtle] });
    await new Promise((resolve) => requestAnimationFrame(resolve));
    await flushPromises();

    expect(wrapper.find('[data-slot="carried-turtle"]').exists()).toBe(true);
    expect(hungLabels(wrapper)).toHaveLength(2);
  });

  describe('carrying with the keyboard', () => {
    const control = (wrapper: ReturnType<typeof mount>) =>
      wrapper.get('[data-slot="tree-placement-control"]');

    const carryingStage = async () => {
      const wrapper = mountStage();
      await wrapper.setProps({ carrying: true });
      return wrapper;
    };

    it('moves the ornament with the arrow keys', async () => {
      const wrapper = await carryingStage();

      await control(wrapper).trigger('keydown', { key: 'ArrowLeft' });

      expect(wrapper.emitted('carry')).toHaveLength(1);
      expect(wrapper.find('[data-slot="tree-placement-status"]').text()).toBe(
        'season.tree.placement_inside',
      );
    });

    it('hangs it with Enter where it is', async () => {
      const wrapper = await carryingStage();

      await control(wrapper).trigger('keydown', { key: 'Enter' });

      expect(wrapper.emitted('hang')).toHaveLength(1);
    });

    it('cancels with Escape', async () => {
      const wrapper = await carryingStage();

      await control(wrapper).trigger('keydown', { key: 'Escape' });

      expect(wrapper.emitted('cancel')).toHaveLength(1);
    });

    it('does not hang off the tree', async () => {
      const wrapper = await carryingStage();

      for (let i = 0; i < 20; i++) {
        await control(wrapper).trigger('keydown', { key: 'ArrowLeft', shiftKey: true });
      }
      await control(wrapper).trigger('keydown', { key: 'Enter' });

      expect(wrapper.emitted('hang')).toBeUndefined();
      expect(wrapper.find('[data-slot="tree-placement-status"]').text()).toBe(
        'season.tree.placement_outside',
      );
    });
  });
});
