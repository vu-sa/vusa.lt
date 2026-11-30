import { onBeforeUnmount, reactive, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';

import { restingWeight, stepWeight, type Weight } from '../ornament/stringPhysics';
import { TREE_VIEWBOX, type Point } from '../treeShape';

import type { CarriedOrnament } from './types';

export interface ShownCarry {
  carried: CarriedOrnament;
  anchor: Point;
  weight: Point;
}

/** How quickly a remote hand catches up with its last reported spot; higher is snappier. */
const FOLLOW = 14;

/**
 * Someone else's hand only arrives ~20 times a second, so it is eased toward each reported spot
 * every frame and the ornament swings on its string from there, as your own does.
 */
export function useRemoteCarries(carried: () => CarriedOrnament[], project: (rest: Point) => Point) {
  const { isReducedMotion } = useAccessibilityPreferences();
  const shown = reactive(new Map<string, ShownCarry>());
  const weights = new Map<string, Weight>();
  let frame: number | null = null;
  let lastTime = 0;

  const target = (carry: CarriedOrnament): Point => project({ x: carry.x * TREE_VIEWBOX.width, y: carry.y * TREE_VIEWBOX.height });

  const tick = (time: number) => {
    const dt = lastTime ? Math.min((time - lastTime) / 1000, 1 / 20) : 1 / 60;
    lastTime = time;
    const still = isReducedMotion.value;

    for (const carry of carried()) {
      const goal = target(carry);
      const previous = shown.get(carry.user.id);
      const ease = still ? 1 : 1 - Math.exp(-dt * FOLLOW);
      const anchor = previous
        ? { x: previous.anchor.x + (goal.x - previous.anchor.x) * ease, y: previous.anchor.y + (goal.y - previous.anchor.y) * ease }
        : goal;

      const weight = still
        ? restingWeight(anchor, carry.string_length)
        : stepWeight(weights.get(carry.user.id) ?? restingWeight(anchor, carry.string_length), anchor, carry.string_length, dt);
      weights.set(carry.user.id, weight);
      shown.set(carry.user.id, { carried: carry, anchor, weight: { x: weight.x, y: weight.y } });
    }

    for (const id of shown.keys()) {
      if (!carried().some(carry => carry.user.id === id)) {
        shown.delete(id);
        weights.delete(id);
      }
    }

    frame = !still && (shown.size > 0 || carried().length > 0) ? requestAnimationFrame(tick) : null;
    if (frame === null) {
      lastTime = 0;
    }
  };

  watch(carried, (list) => {
    if ((list.length > 0 || shown.size > 0) && frame === null && typeof requestAnimationFrame !== 'undefined') {
      frame = requestAnimationFrame(tick);
    }
  }, { immediate: true, deep: true });

  onBeforeUnmount(() => {
    if (frame !== null) {
      cancelAnimationFrame(frame);
    }
  });

  return { shown };
}
