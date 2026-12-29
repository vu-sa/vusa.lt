import { afterEach, beforeEach, expect, it, vi } from 'vite-plus/test';
import { type EffectScope, effectScope, nextTick, ref, shallowRef } from 'vue';

import { useAccessibilityPreferences } from '../useAccessibilityPreferences';
import { useSteppedAnimations } from '../useSteppedAnimations';

let scope: EffectScope;
beforeEach(() => {
  vi.useFakeTimers();
  scope = effectScope();
});
afterEach(() => {
  scope.stop();
  useAccessibilityPreferences().reset();
  vi.useRealTimers();
});

const animation = (iterations: number) => ({
  playState: 'running',
  currentTime: 100,
  effect: { getComputedTiming: () => ({ iterations }) },
  pause: vi.fn(function (this: { playState: string }) {
    this.playState = 'paused';
  }),
});
const elementWith = (...animations: unknown[]) =>
  Object.assign(document.createElement('div'), {
    getAnimations: () => animations as Animation[],
  });

it('moves endless animations by hand and leaves the others to the browser', async () => {
  const endless = animation(Infinity);
  const once = animation(1);
  scope.run(() => useSteppedAnimations(shallowRef(elementWith(endless, once))));
  await vi.advanceTimersByTimeAsync(1000);

  expect(endless.pause).toHaveBeenCalledTimes(1);
  expect(endless.currentTime).toBeGreaterThan(800);
  expect(endless.currentTime).toBeLessThanOrEqual(1100);
  expect(once.pause).not.toHaveBeenCalled();
  expect(once.currentTime).toBe(100);
});

it('stands still while inactive or under reduced motion', async () => {
  const endless = animation(Infinity);
  const active = ref(false);
  scope.run(() =>
    useSteppedAnimations(shallowRef(elementWith(endless)), { active: () => active.value }),
  );
  await vi.advanceTimersByTimeAsync(500);
  expect(endless.currentTime).toBe(100);

  active.value = true;
  await vi.advanceTimersByTimeAsync(500);
  expect(endless.currentTime).toBeGreaterThan(100);

  useAccessibilityPreferences().reduceMotion.value = true;
  await nextTick();
  const stopped = endless.currentTime;
  await vi.advanceTimersByTimeAsync(500);
  expect(endless.currentTime).toBe(stopped);
});
