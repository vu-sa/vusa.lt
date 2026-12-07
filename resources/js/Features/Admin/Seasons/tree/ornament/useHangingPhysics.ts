import { onBeforeUnmount, shallowReactive, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';

import type { Point } from '../treeShape';

import { isAtRest, restingWeight, stepWeight, type Weight } from './stringPhysics';

export interface Hung {
  id: string;
  /** Where the string is tied, as the tree is turned right now. */
  anchor: Point;
  length: number;
}

/** A push in tree units per second, sideways; a hover brushes, a tap pushes. */
const PUSH = { brush: 140, push: 260 } as const;

/**
 * Every hung ornament is a weight on its string. Turning the tree moves the tie points, so the
 * ornaments lag and swing; a touch gives one a sideways push. The loop sleeps once all is still.
 */
export function useHangingPhysics(hung: () => Hung[]) {
  const { isReducedMotion } = useAccessibilityPreferences();
  const weights = new Map<string, Weight>();
  const tops = shallowReactive(new Map<string, Point>());
  const anchors = new Map<string, Hung>();
  const active = new Set<string>();
  let frame: number | null = null;
  let lastTime = 0;

  const stop = () => {
    if (frame !== null) {
      cancelAnimationFrame(frame);
      frame = null;
    }
    lastTime = 0;
  };

  const schedule = () => {
    if (!active.size) {
      stop();
    }
    else if (frame === null && typeof requestAnimationFrame !== 'undefined') {
      frame = requestAnimationFrame(tick);
    }
  };

  const tick = (time: number) => {
    frame = null;
    const dt = lastTime ? Math.min((time - lastTime) / 1000, 1 / 20) : 1 / 60;
    lastTime = time;
    const reducedMotion = isReducedMotion.value;

    for (const id of active) {
      const { anchor, length } = anchors.get(id)!;
      const previous = weights.get(id);
      let weight = previous && !reducedMotion ? stepWeight(previous, anchor, length, dt) : undefined;
      if (!weight || isAtRest(weight, anchor, length)) {
        weight = restingWeight(anchor, length);
        active.delete(id);
      }
      weights.set(id, weight);

      const top = tops.get(id);
      if (!top || top.x !== weight.x || top.y !== weight.y) {
        tops.set(id, { x: weight.x, y: weight.y });
      }
    }

    schedule();
  };

  /** Reconcile tie points when the tree turns or its hung ornaments change. */
  const wake = () => {
    const seen = new Set<string>();
    const reducedMotion = isReducedMotion.value;
    for (const placement of hung()) {
      const { id, anchor, length } = placement;
      seen.add(id);
      const previous = anchors.get(id);
      if (!previous || length !== previous.length || reducedMotion
        || Math.hypot(anchor.x - previous.anchor.x, anchor.y - previous.anchor.y) > 0.05) {
        active.add(id);
      }
      // Keep the last simulated anchor so small turns can accumulate enough to wake it.
      if (active.has(id)) {
        anchors.set(id, placement);
      }
    }

    for (const id of anchors.keys()) {
      if (!seen.has(id)) {
        weights.delete(id);
        anchors.delete(id);
        active.delete(id);
        tops.delete(id);
      }
    }

    schedule();
  };
  watch(isReducedMotion, wake);

  /** `direction` -1 pushes left, 1 right. */
  const push = (id: string, direction: number, strength: keyof typeof PUSH = 'push') => {
    const weight = weights.get(id);
    if (!weight || isReducedMotion.value) {
      return;
    }
    weights.set(id, { ...weight, vx: weight.vx + PUSH[strength] * Math.sign(direction || 1) });
    active.add(id);
    wake();
  };

  /** Where each ornament's string meets it right now; absent until the first frame. */
  const top = (id: string): Point | undefined => tops.get(id);

  onBeforeUnmount(stop);

  return { top, push, wake };
}
