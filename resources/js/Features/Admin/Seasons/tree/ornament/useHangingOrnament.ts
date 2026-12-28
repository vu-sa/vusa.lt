import { polygonContains } from 'd3';
import { onBeforeUnmount, ref, watch, type Ref } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';

import { TREE_VIEWBOX, treeOutline, type Point } from '../treeShape';
import { STRING_LENGTH, isAtRest, restingWeight, stepWeight, type Weight } from './stringPhysics';

const IDLE_SPIN = 0.35;

/**
 * Carry an ornament on a slightly elastic string under the pointer and hang it where the user clicks
 * inside the tree. `layer` is the element ornaments are drawn in, so placement follows its parallax.
 */
export function useHangingOrnament(
  layer: Ref<SVGGraphicsElement | null>,
  /** Maps a point seen on the (possibly turned) tree to where it rests; identity by default. */
  toRest: (seen: Point) => Point = (seen) => seen,
) {
  const { isReducedMotion } = useAccessibilityPreferences();
  const outline = treeOutline().map(({ x, y }): [number, number] => [
    x * TREE_VIEWBOX.width,
    y * TREE_VIEWBOX.height,
  ]);

  const anchor = ref<Point | null>(null);
  const weight = ref<Point | null>(null);
  const length = ref<number>(STRING_LENGTH.default);
  const carrying = ref(false);
  /** Where the ornament rests on the tree when it faces front — what would be stored. */
  const placed = ref<Point | null>(null);
  const spin = ref(0.4);

  let state: Weight | null = null;
  let frame: number | null = null;
  let lastTime = 0;

  const toTree = (event: PointerEvent | MouseEvent): Point | null => {
    const matrix = layer.value?.getScreenCTM()?.inverse();
    if (!matrix) {
      return null;
    }
    const point = new DOMPoint(event.clientX, event.clientY).matrixTransform(matrix);
    return { x: point.x, y: point.y };
  };

  const stop = () => {
    if (frame !== null) {
      cancelAnimationFrame(frame);
      frame = null;
    }
    lastTime = 0;
  };

  const tick = (time: number) => {
    frame = null;
    const point = anchor.value;
    if (!point) {
      stop();
      return;
    }

    const dt = lastTime ? (time - lastTime) / 1000 : 1 / 60;
    lastTime = time;

    if (isReducedMotion.value || !state) {
      state = restingWeight(point, length.value);
    } else {
      state = stepWeight(state, point, length.value, dt);
      spin.value += (IDLE_SPIN + state.vx * 0.004) * dt;
    }
    weight.value = { x: state.x, y: state.y };

    if (isReducedMotion.value || (!carrying.value && isAtRest(state, point, length.value))) {
      stop();
      return;
    }
    frame = requestAnimationFrame(tick);
  };

  const run = () => {
    if (anchor.value && frame === null && typeof requestAnimationFrame !== 'undefined') {
      frame = requestAnimationFrame(tick);
    }
  };

  // A longer or shorter string drops or lifts the ornament, which bounces on it.
  watch(length, run);

  const pickUp = () => {
    carrying.value = true;
    placed.value = null;
    run();
  };

  /** Stops carrying without hanging, e.g. when the user cancels. */
  const putDown = () => {
    stop();
    carrying.value = false;
    anchor.value = null;
    weight.value = null;
    state = null;
  };

  const onPointerMove = (event: PointerEvent) => {
    if (carrying.value) {
      anchor.value = toTree(event);
      run();
    }
  };

  const inside = (point: Point | null) =>
    point !== null && polygonContains(outline, [point.x, point.y]);

  /** Moves the hand to a point in tree units, e.g. from the keyboard. */
  const moveTo = (point: Point) => {
    if (carrying.value) {
      anchor.value = point;
      run();
    }
  };

  /** Hangs the ornament where the hand is now, if that is on the tree. */
  const hangHere = (): Point | null => hangAt(anchor.value);

  /** Hangs the ornament if the hand is over the tree; returns where, or null. */
  const hang = (event: PointerEvent | MouseEvent): Point | null => hangAt(toTree(event));

  const hangAt = (point: Point | null): Point | null => {
    if (!carrying.value || !point || !inside(point)) {
      return null;
    }
    anchor.value = point;
    placed.value = toRest(point);
    carrying.value = false;
    run();
    return point;
  };

  onBeforeUnmount(stop);

  return {
    anchor,
    weight,
    length,
    carrying,
    placed,
    spin,
    pickUp,
    putDown,
    onPointerMove,
    moveTo,
    hang,
    hangHere,
    inside,
  };
}
