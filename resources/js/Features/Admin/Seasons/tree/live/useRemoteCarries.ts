import { onBeforeUnmount, reactive, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';

import { isAtRest, restingWeight, stepWeight, type Weight } from '../ornament/stringPhysics';
import { TREE_VIEWBOX, type Point } from '../treeShape';
import type { CarriedOrnament } from './types';

export interface ShownCarry {
  carried: CarriedOrnament;
  anchor: Point;
  weight: Point;
}

/** How quickly a remote hand catches up with its last reported spot; higher is snappier. */
const FOLLOW = 14;
/** Sub-pixel in the 1000×1200 viewBox so snapping to the target is invisible. */
const ANCHOR_EPSILON = 0.1;

/**
 * Someone else's hand only arrives ~20 times a second, so it is eased toward each reported spot
 * every frame and the ornament swings on its string from there, as your own does.
 */
export function useRemoteCarries(
  carried: () => CarriedOrnament[],
  project: (rest: Point) => Point,
) {
  const { isReducedMotion } = useAccessibilityPreferences();
  const shown = reactive(new Map<string, ShownCarry>());
  const weights = new Map<string, Weight>();
  let frame: number | null = null;
  let lastTime = 0;

  const target = (carry: CarriedOrnament): Point =>
    project({ x: carry.x * TREE_VIEWBOX.width, y: carry.y * TREE_VIEWBOX.height });

  const wake = () => {
    if (frame === null && typeof requestAnimationFrame !== 'undefined') {
      frame = requestAnimationFrame(tick);
    }
  };

  const tick = (time: number) => {
    frame = null;
    const dt = lastTime ? Math.min((time - lastTime) / 1000, 1 / 20) : 1 / 60;
    lastTime = time;
    const still = isReducedMotion.value;
    const list = carried();
    const activeIds = new Set<string>();
    let moving = false;

    for (const carry of list) {
      activeIds.add(carry.user.id);
      const goal = target(carry);
      const previous = shown.get(carry.user.id);
      const ease = still ? 1 : 1 - Math.exp(-dt * FOLLOW);
      const eased = previous
        ? {
            x: previous.anchor.x + (goal.x - previous.anchor.x) * ease,
            y: previous.anchor.y + (goal.y - previous.anchor.y) * ease,
          }
        : goal;
      const anchorSettled =
        still || Math.hypot(goal.x - eased.x, goal.y - eased.y) < ANCHOR_EPSILON;
      const anchor = anchorSettled ? goal : eased;

      const stepped = still
        ? restingWeight(anchor, carry.string_length)
        : stepWeight(
            weights.get(carry.user.id) ?? restingWeight(anchor, carry.string_length),
            anchor,
            carry.string_length,
            dt,
          );
      const weightSettled =
        still || (anchorSettled && isAtRest(stepped, anchor, carry.string_length));
      const weight = weightSettled ? restingWeight(anchor, carry.string_length) : stepped;

      if (!anchorSettled || !weightSettled) {
        moving = true;
      }
      weights.set(carry.user.id, weight);
      shown.set(carry.user.id, { carried: carry, anchor, weight: { x: weight.x, y: weight.y } });
    }

    for (const id of shown.keys()) {
      if (!activeIds.has(id)) {
        shown.delete(id);
        weights.delete(id);
      }
    }

    if (moving) {
      frame = requestAnimationFrame(tick);
    } else {
      lastTime = 0;
    }
  };

  // Track both carried ornaments and reactive inputs inside project (e.g. tree rotation) without reading shown.
  watch(
    () => carried().map((carry) => [carry, target(carry)] as const),
    (list) => {
      if (list.length > 0 || shown.size > 0) {
        wake();
      }
    },
    { immediate: true, deep: true },
  );

  onBeforeUnmount(() => {
    if (frame !== null) {
      cancelAnimationFrame(frame);
      frame = null;
    }
    lastTime = 0;
  });

  return { shown };
}
