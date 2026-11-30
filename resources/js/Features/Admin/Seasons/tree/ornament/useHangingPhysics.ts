import { onBeforeUnmount, reactive } from 'vue';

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
  const tops = reactive(new Map<string, Point>());
  const anchors = new Map<string, Point>();
  let frame: number | null = null;
  let lastTime = 0;

  const tick = (time: number) => {
    const dt = lastTime ? Math.min((time - lastTime) / 1000, 1 / 20) : 1 / 60;
    lastTime = time;
    let moving = false;
    const seen = new Set<string>();

    for (const { id, anchor, length } of hung()) {
      seen.add(id);
      const previousAnchor = anchors.get(id);
      anchors.set(id, anchor);
      const weight = isReducedMotion.value
        ? restingWeight(anchor, length)
        : stepWeight(weights.get(id) ?? restingWeight(anchor, length), anchor, length, dt);
      weights.set(id, weight);
      tops.set(id, { x: weight.x, y: weight.y });

      const anchorMoved = previousAnchor !== undefined && Math.hypot(anchor.x - previousAnchor.x, anchor.y - previousAnchor.y) > 0.05;
      if (anchorMoved || !isAtRest(weight, anchor, length)) {
        moving = true;
      }
    }

    for (const id of weights.keys()) {
      if (!seen.has(id)) {
        weights.delete(id);
        anchors.delete(id);
        tops.delete(id);
      }
    }

    frame = moving ? requestAnimationFrame(tick) : null;
    if (frame === null) {
      lastTime = 0;
    }
  };

  /** Wake the loop: the tree turned, an ornament arrived, or something was pushed. */
  const wake = () => {
    if (frame === null && typeof requestAnimationFrame !== 'undefined') {
      frame = requestAnimationFrame(tick);
    }
  };

  /** `direction` -1 pushes left, 1 right. */
  const push = (id: string, direction: number, strength: keyof typeof PUSH = 'push') => {
    const weight = weights.get(id);
    if (!weight || isReducedMotion.value) {
      return;
    }
    weights.set(id, { ...weight, vx: weight.vx + PUSH[strength] * Math.sign(direction || 1) });
    wake();
  };

  /** Where each ornament's string meets it right now; absent until the first frame. */
  const top = (id: string): Point | undefined => tops.get(id);

  onBeforeUnmount(() => {
    if (frame !== null) {
      cancelAnimationFrame(frame);
    }
  });

  return { top, push, wake };
}
