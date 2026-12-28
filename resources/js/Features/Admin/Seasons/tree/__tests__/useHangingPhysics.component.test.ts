import { mount } from '@vue/test-utils';
import { afterEach, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { useHangingPhysics } from '../ornament/useHangingPhysics';

afterEach(() => vi.useRealTimers());

it('keeps quiet ornaments stable while a pushed ornament swings and settles', () => {
  vi.useFakeTimers({ toFake: ['requestAnimationFrame', 'cancelAnimationFrame'] });
  const hung = [
    { id: 'swing', anchor: { x: 100, y: 100 }, length: 50 },
    { id: 'left', anchor: { x: 50, y: 100 }, length: 40 },
    { id: 'right', anchor: { x: 150, y: 100 }, length: 60 },
  ];
  const wrapper = mount(
    defineComponent({
      setup: () => useHangingPhysics(() => hung),
      render: () => h('div'),
    }),
  );
  const { top, push, wake, swinging } = wrapper.vm;

  try {
    wake();
    vi.advanceTimersToNextFrame();
    const rest = top('swing');
    const quietTops = [top('left'), top('right')];
    for (const point of [rest, ...quietTops]) {
      expect(point).toBeDefined();
    }

    push('swing', 1);
    for (let frame = 0; frame < 10; frame++) {
      vi.advanceTimersToNextFrame();
      expect(top('left')).toBe(quietTops[0]);
      expect(top('right')).toBe(quietTops[1]);
    }
    expect(top('swing')?.x).not.toBe(rest?.x);
    // Only the swinging one leaves the branches' mask, which is costly to redraw every frame.
    expect([swinging('swing'), swinging('left'), swinging('right')]).toEqual([true, false, false]);

    vi.advanceTimersByTime(10_000);
    // It comes to rest where the swing ends, within the rest threshold, rather than popping onto it.
    const settled = top('swing');
    expect(Math.hypot(settled!.x - rest!.x, settled!.y - rest!.y)).toBeLessThan(0.5);
    expect(top('left')).toBe(quietTops[0]);
    expect(top('right')).toBe(quietTops[1]);
    expect(vi.getTimerCount()).toBe(0);
    expect(swinging('swing')).toBe(false);

    vi.advanceTimersToNextFrame();
    expect(top('swing')).toBe(settled);
  } finally {
    wrapper.unmount();
  }
});

it.each([0.02, 0.2])(
  'follows a tree turning %s units a frame without sticking or snapping under its tie point',
  (speed) => {
    vi.useFakeTimers({ toFake: ['requestAnimationFrame', 'cancelAnimationFrame'] });
    // Each turn hands over new placements, as the tree stage does.
    let hung = [{ id: 'turning', anchor: { x: 100, y: 100 }, length: 50 }];
    const wrapper = mount(
      defineComponent({
        setup: () => useHangingPhysics(() => hung),
        render: () => h('div'),
      }),
    );
    const { top, wake } = wrapper.vm;

    try {
      wake();
      vi.advanceTimersToNextFrame();
      const steps: number[] = [];
      const lags: number[] = [];
      let previous = top('turning')!.x;
      for (let frame = 0; frame < 240; frame++) {
        hung = [{ ...hung[0]!, anchor: { x: hung[0]!.anchor.x + speed, y: 100 } }];
        wake();
        vi.advanceTimersToNextFrame();
        const { x } = top('turning')!;
        steps.push(x - previous);
        lags.push(hung[0]!.anchor.x - x);
        previous = x;
      }
      // It moves on every frame the tree does, and is never yanked back straight under its tie point.
      expect(steps.filter((step) => step === 0)).toHaveLength(0);
      expect(lags.slice(30).filter((lag) => lag === 0)).toHaveLength(0);
    } finally {
      wrapper.unmount();
    }
  },
);

it('never jumps while a turn eases out and stops', () => {
  vi.useFakeTimers({ toFake: ['requestAnimationFrame', 'cancelAnimationFrame'] });
  let hung = [{ id: 'turning', anchor: { x: 100, y: 100 }, length: 50 }];
  const wrapper = mount(
    defineComponent({
      setup: () => useHangingPhysics(() => hung),
      render: () => h('div'),
    }),
  );
  const { top, wake } = wrapper.vm;

  try {
    wake();
    vi.advanceTimersToNextFrame();
    let previous = top('turning')!;
    const steps: number[] = [];
    // Eases from 3 units a frame down to nothing, as the tree does, then stands still until it sleeps.
    for (let frame = 0; frame < 600; frame++) {
      const speed = 3 * Math.max(0, 1 - frame / 90) ** 2;
      if (speed > 0) {
        hung = [{ ...hung[0]!, anchor: { x: hung[0]!.anchor.x + speed, y: 100 } }];
        wake();
      }
      vi.advanceTimersToNextFrame();
      const now = top('turning')!;
      steps.push(Math.hypot(now.x - previous.x, now.y - previous.y));
      previous = now;
    }
    expect(vi.getTimerCount()).toBe(0);
    // It falls asleep moving slower than the rest threshold (2 units/s); a snap onto the rest point jumps.
    const lastMove = steps.filter((step) => step > 0).at(-1) ?? 0;
    expect(lastMove).toBeLessThan(0.05);
  } finally {
    wrapper.unmount();
  }
});
