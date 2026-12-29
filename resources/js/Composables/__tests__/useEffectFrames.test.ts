import { afterEach, beforeEach, expect, it, vi } from 'vite-plus/test';
import { type EffectScope, effectScope } from 'vue';

import { useEffectFrames } from '../useEffectFrames';

let scope: EffectScope;
let requested = 0;

/** A 120 Hz screen: the next frame comes at the next multiple of 1000 / 120 ms. */
beforeEach(() => {
  vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] });
  scope = effectScope();
  requested = 0;
  const vsync = 1000 / 120;
  vi.stubGlobal('requestAnimationFrame', (run: FrameRequestCallback) => {
    requested++;
    const next = (Math.floor(performance.now() / vsync) + 1) * vsync;
    return setTimeout(() => run(next), next - performance.now());
  });
  vi.stubGlobal('cancelAnimationFrame', (id: number) => clearTimeout(id));
});
afterEach(() => {
  scope.stop();
  vi.unstubAllGlobals();
  vi.useRealTimers();
});

const start = (draw: Parameters<typeof useEffectFrames>[0], every?: number) => {
  const frames = scope.run(() => useEffectFrames(draw, { every }))!;
  frames.resume();
  return frames;
};

it('draws about 30 times a second without waking for every frame of the screen', () => {
  const draw = vi.fn();
  start(draw);
  vi.advanceTimersByTime(1000);

  expect(draw.mock.calls.length).toBeGreaterThanOrEqual(28);
  expect(draw.mock.calls.length).toBeLessThanOrEqual(31);
  expect(requested).toBeLessThan(40);
});

it('draws all effects in the same frames, and slow ones in a third of them', () => {
  const fast: number[] = [];
  const slow: number[] = [];
  const deltas: number[] = [];
  start(({ time }) => fast.push(time));
  start(({ time, delta }) => {
    slow.push(time);
    deltas.push(delta);
  }, 3);
  vi.advanceTimersByTime(1000);

  expect(slow.length).toBeGreaterThanOrEqual(9);
  expect(slow.length).toBeLessThanOrEqual(11);
  expect(fast).toEqual(expect.arrayContaining(slow));
  expect(deltas[0]).toBe(0);
  expect(deltas[1]).toBeGreaterThan(60);
  expect(requested).toBeLessThan(40);
});

it('wakes only for the slow effect when it is alone', () => {
  start(vi.fn(), 3);
  vi.advanceTimersByTime(1000);
  expect(requested).toBeLessThan(15);
});

it('rests once nothing is left to draw', () => {
  const draw = vi.fn();
  const { pause } = start(draw);
  start(vi.fn());
  pause();
  vi.advanceTimersByTime(200);
  expect(draw).not.toHaveBeenCalled();

  scope.stop();
  expect(vi.getTimerCount()).toBe(0);
});

it('keeps one loop when an effect starts again in its own frame', () => {
  const frames = start(() => {
    frames.pause();
    frames.resume();
  });
  vi.advanceTimersByTime(500);
  expect(vi.getTimerCount()).toBe(1);
});
