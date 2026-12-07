import { mount } from '@vue/test-utils';
import { afterEach, expect, it, vi } from 'vitest';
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
  const wrapper = mount(defineComponent({
    setup: () => useHangingPhysics(() => hung),
    render: () => h('div'),
  }));
  const { top, push, wake } = wrapper.vm;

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

    vi.advanceTimersByTime(10_000);
    const settled = top('swing');
    expect(settled).toEqual(rest);
    expect(top('left')).toBe(quietTops[0]);
    expect(top('right')).toBe(quietTops[1]);
    expect(vi.getTimerCount()).toBe(0);

    vi.advanceTimersToNextFrame();
    expect(top('swing')).toBe(settled);
  }
  finally {
    wrapper.unmount();
  }
});
