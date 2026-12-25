import { mount } from '@vue/test-utils';
import { afterEach, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';

import RainFall from '../falling/RainFall.vue';
import SnowFall from '../falling/SnowFall.vue';

afterEach(() => {
  vi.unstubAllGlobals();
  vi.useRealTimers();
});

it.each([['snow', SnowFall], ['rain', RainFall]])('schedules %s only while the canvas has a visible size', async (_, Falling) => {
  vi.useFakeTimers({ toFake: ['requestAnimationFrame', 'cancelAnimationFrame'] });
  let resize: ResizeObserverCallback | undefined;
  vi.stubGlobal('ResizeObserver', class {
    constructor(callback: ResizeObserverCallback) {
      resize = callback;
    }

    observe() {}
    disconnect() {}
  });
  const wrapper = mount(Falling, { props: { intensity: 1 } });
  await nextTick();
  expect(vi.getTimerCount()).toBe(0);

  const measure = async (width: number, height: number) => {
    resize!([{ contentRect: new DOMRect(0, 0, width, height) } as ResizeObserverEntry], {} as ResizeObserver);
    await nextTick();
  };

  await measure(320, 200);
  expect(vi.getTimerCount()).toBe(1);
  await measure(0, 0);
  expect(vi.getTimerCount()).toBe(0);
  vi.advanceTimersToNextFrame();
  expect(vi.getTimerCount()).toBe(0);
  await measure(320, 200);
  expect(vi.getTimerCount()).toBe(1);
  wrapper.unmount();
});
