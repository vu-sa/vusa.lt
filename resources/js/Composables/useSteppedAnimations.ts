import { type Ref, watch } from 'vue';

import { useAccessibilityPreferences } from './useAccessibilityPreferences';
import { useEffectFrames } from './useEffectFrames';

/**
 * Moves the endless CSS animations inside `root` by the shared clock, about 10 times a second. Left to themselves,
 * even the smallest makes the browser put the whole page together again on every frame of the screen.
 */
export function useSteppedAnimations(
  root: Readonly<Ref<Element | null>>,
  {
    every = 3,
    active = () => true,
  }: {
    every?: number;
    /** While false they stand still, and new ones run as usual. */
    active?: () => boolean;
  } = {},
): void {
  const { isReducedMotion } = useAccessibilityPreferences();

  const { pause, resume } = useEffectFrames(
    ({ delta }) => {
      // jsdom has no Web Animations.
      for (const animation of root.value?.getAnimations?.({ subtree: true }) ?? []) {
        if (animation.effect?.getComputedTiming().iterations !== Infinity) continue;
        if (animation.playState === 'running') animation.pause();
        animation.currentTime = Number(animation.currentTime ?? 0) + delta;
      }
    },
    { every },
  );
  watch(
    () => root.value !== null && !isReducedMotion.value && active(),
    (steps) => (steps ? resume() : pause()),
    { immediate: true, flush: 'post' },
  );
}
