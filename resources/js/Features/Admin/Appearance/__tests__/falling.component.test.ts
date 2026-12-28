import { mount } from '@vue/test-utils';
import { afterEach, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import RainFall from '../falling/RainFall.vue';
import SnowFall from '../falling/SnowFall.vue';

afterEach(() => {
  vi.unstubAllGlobals();
  vi.useRealTimers();
});

it.each([
  ['snow', SnowFall],
  ['rain', RainFall],
])('schedules %s only while the canvas has a visible size', async (_, Falling) => {
  vi.useFakeTimers({ toFake: ['requestAnimationFrame', 'cancelAnimationFrame'] });
  let resize: ResizeObserverCallback | undefined;
  vi.stubGlobal(
    'ResizeObserver',
    class {
      constructor(callback: ResizeObserverCallback) {
        resize = callback;
      }

      observe() {}
      disconnect() {}
    },
  );
  const wrapper = mount(Falling, { props: { intensity: 1 } });
  await nextTick();
  expect(vi.getTimerCount()).toBe(0);

  const measure = async (width: number, height: number) => {
    resize!(
      [{ contentRect: new DOMRect(0, 0, width, height) } as ResizeObserverEntry],
      {} as ResizeObserver,
    );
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

it('paints at most 30 times a second, with several canvases on the same frames', async () => {
  vi.useFakeTimers({ toFake: ['requestAnimationFrame', 'cancelAnimationFrame'] });
  const resizes: ResizeObserverCallback[] = [];
  vi.stubGlobal(
    'ResizeObserver',
    class {
      constructor(callback: ResizeObserverCallback) {
        resizes.push(callback);
      }

      observe() {}
      disconnect() {}
    },
  );
  let frame = 0;
  const painted = new Map<unknown, number[]>();
  const getContext = vi
    .spyOn(HTMLCanvasElement.prototype, 'getContext')
    .mockImplementation(function (this: HTMLCanvasElement) {
      return {
        setTransform() {},
        clearRect: () => painted.set(this, [...(painted.get(this) ?? []), frame]),
        beginPath() {},
        arc() {},
        fill() {},
      } as unknown as CanvasRenderingContext2D;
    } as never);

  const wrappers = [
    mount(SnowFall, { props: { intensity: 1 } }),
    mount(SnowFall, { props: { intensity: 1 } }),
  ];
  await nextTick();
  resizes.forEach((resize) =>
    resize(
      [{ contentRect: new DOMRect(0, 0, 320, 200) } as ResizeObserverEntry],
      {} as ResizeObserver,
    ),
  );
  await nextTick();
  // The fake clock runs at 60 frames a second.
  for (frame = 0; frame < 60; frame++) vi.advanceTimersToNextFrame();

  const [first, second] = [...painted.values()];
  expect(first!.length).toBeGreaterThan(25);
  expect(first!.length).toBeLessThanOrEqual(32);
  expect(second).toEqual(first);

  wrappers.forEach((wrapper) => wrapper.unmount());
  getContext.mockRestore();
});
