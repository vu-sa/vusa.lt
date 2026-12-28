import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h, nextTick, ref } from 'vue';

import { restingWeight } from '../../ornament/stringPhysics';
import { TREE_VIEWBOX, type Point } from '../../treeShape';
import type { CarriedOrnament } from '../types';
import { useRemoteCarries } from '../useRemoteCarries';

const carryAt = (x: number, y: number, userId = 'u2'): CarriedOrnament => ({
  user: { id: userId, name: 'Gabija' },
  kind: 'bulb',
  color: '#c82032',
  second_color: null,
  finish: 'plywood',
  cord: 'twine',
  border: 'straw',
  string_length: 50,
  x,
  y,
});

describe('useRemoteCarries', () => {
  afterEach(() => vi.useRealTimers());

  it('stops the loop once settled at the exact target and wakes again on a move without a time jump', async () => {
    vi.useFakeTimers({ toFake: ['requestAnimationFrame', 'cancelAnimationFrame'] });
    const list = ref<CarriedOrnament[]>([carryAt(0.4, 0.5)]);
    const wrapper = mount(
      defineComponent({
        setup: () =>
          useRemoteCarries(
            () => list.value,
            (point) => point,
          ),
        render: () => h('div'),
      }),
    );

    try {
      // First placement starts at rest and stops immediately after one frame.
      vi.advanceTimersToNextFrame();
      expect(vi.getTimerCount()).toBe(0);
      const initialGoal = { x: 0.4 * TREE_VIEWBOX.width, y: 0.5 * TREE_VIEWBOX.height };
      expect(wrapper.vm.shown.get('u2')?.anchor).toEqual(initialGoal);

      // Move the remote hand: the loop wakes, eases smoothly, then snaps and stops once settled.
      list.value = [carryAt(0.7, 0.5)];
      await nextTick();
      expect(vi.getTimerCount()).toBe(1);

      vi.advanceTimersToNextFrame();
      const firstStep = wrapper.vm.shown.get('u2')!.anchor.x;
      expect(firstStep).toBeGreaterThan(initialGoal.x);
      expect(firstStep).toBeLessThan(0.7 * TREE_VIEWBOX.width);
      expect(vi.getTimerCount()).toBe(1);

      vi.advanceTimersByTime(10_000);
      expect(vi.getTimerCount()).toBe(0);

      const movedGoal = { x: 0.7 * TREE_VIEWBOX.width, y: 0.5 * TREE_VIEWBOX.height };
      const rest = restingWeight(movedGoal, 50);
      expect(wrapper.vm.shown.get('u2')?.anchor).toEqual(movedGoal);
      expect(wrapper.vm.shown.get('u2')?.weight).toEqual({ x: rest.x, y: rest.y });

      // Stay stopped while nothing changes, then wake cleanly without jumping after a long pause.
      vi.advanceTimersByTime(5000);
      expect(vi.getTimerCount()).toBe(0);

      list.value = [carryAt(0.5, 0.5)];
      await nextTick();
      expect(vi.getTimerCount()).toBe(1);

      vi.advanceTimersToNextFrame();
      const afterPause = wrapper.vm.shown.get('u2')!.anchor.x;
      // One 1/60s step at FOLLOW=14 moves ~21 % of the 200-unit gap (~42 units), not a full jump.
      expect(movedGoal.x - afterPause).toBeGreaterThan(20);
      expect(movedGoal.x - afterPause).toBeLessThan(70);
    } finally {
      wrapper.unmount();
    }
  });

  it('wakes when a reactive input inside project changes while the carry itself is still', async () => {
    vi.useFakeTimers({ toFake: ['requestAnimationFrame', 'cancelAnimationFrame'] });
    const list = ref<CarriedOrnament[]>([carryAt(0.5, 0.5)]);
    const shift = ref(0);
    const project = (point: Point): Point => ({ x: point.x + shift.value, y: point.y });
    const wrapper = mount(
      defineComponent({
        setup: () => useRemoteCarries(() => list.value, project),
        render: () => h('div'),
      }),
    );

    try {
      vi.advanceTimersToNextFrame();
      expect(vi.getTimerCount()).toBe(0);

      shift.value = 60;
      await nextTick();
      expect(vi.getTimerCount()).toBe(1);

      vi.advanceTimersByTime(10_000);
      expect(vi.getTimerCount()).toBe(0);
      expect(wrapper.vm.shown.get('u2')?.anchor).toEqual({
        x: 0.5 * TREE_VIEWBOX.width + 60,
        y: 0.5 * TREE_VIEWBOX.height,
      });

      list.value = [];
      await nextTick();
      vi.advanceTimersToNextFrame();
      expect(wrapper.vm.shown.size).toBe(0);
      expect(vi.getTimerCount()).toBe(0);
    } finally {
      wrapper.unmount();
    }
  });
});
