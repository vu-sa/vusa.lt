import { promiseTimeout, until } from '@vueuse/core';
import type { Ref } from 'vue';
import { computed, onScopeDispose, ref } from 'vue';

import type { TurtleErrand } from './turtle';

interface Leaf {
  id: number;
  /** In px from the middle of the scene, like every position here. */
  x: number;
  landed: boolean;
}

export const MAX_LEAVES = 3;

/** How far ahead of the turtle its mouth comes down, how far it may wander, and its pace per second. */
const MOUTH = 43;
const REACH = 100;
const PACE = 24;
const FALL_MS = 900;

const nextFrame = () =>
  new Promise<number>((resolve) => {
    requestAnimationFrame(resolve);
  });

/**
 * Leaves fall, and the turtle walks to each in turn, nearest first, then home. It is one trip however
 * many leaves are dropped on the way, so it stays awake and never heads two ways at once.
 */
export function useTurtleFeeding(hidden: Ref<boolean>) {
  const leaves = ref<Leaf[]>([]);
  const errand = ref<TurtleErrand>();
  const position = ref(0);
  const facing = ref<'left' | 'right'>('left');
  const eatingId = ref<number>();
  const eaten = ref(false);
  const canFeed = computed(() => leaves.value.length < MAX_LEAVES);

  let lastId = 0;
  let onTrip = false;
  let gone = false;
  onScopeDispose(() => {
    gone = true;
  });

  const walkTo = async (target: number, interrupted = () => false) => {
    if (Math.abs(target - position.value) < 1) {
      // All the way: a trip ends only exactly at home.
      position.value = target;
      return;
    }

    facing.value = target < position.value ? 'left' : 'right';
    errand.value = 'walking';

    let last = await nextFrame();
    while (!gone && position.value !== target && !interrupted()) {
      const now = await nextFrame();
      const step = (PACE * Math.min(now - last, 100)) / 1000;
      const left = target - position.value;
      position.value = Math.abs(left) <= step ? target : position.value + Math.sign(left) * step;
      last = now;
    }
    errand.value = 'pausing';
  };

  const eat = async (leaf: Leaf) => {
    let side = leaf.x < position.value ? -1 : 1;
    if (Math.abs(leaf.x - side * MOUTH) > REACH) side = -side;

    await walkTo(leaf.x - side * MOUTH);
    if (gone) return;

    facing.value = side < 0 ? 'left' : 'right';
    eaten.value = false;
    eatingId.value = leaf.id;
    errand.value = 'eating';
    await until(eaten).toBe(true, { timeout: 4000 });

    leaves.value = leaves.value.filter(({ id }) => id !== leaf.id);
    eatingId.value = undefined;
    errand.value = 'pausing';
    await promiseTimeout(200);
  };

  const nearest = () =>
    leaves.value
      .filter(({ landed }) => landed)
      .sort((a, b) => Math.abs(a.x - position.value) - Math.abs(b.x - position.value))[0];

  const trip = async () => {
    onTrip = true;
    await promiseTimeout(FALL_MS);
    if (gone) return;
    await until(hidden).toBe(false, { timeout: 4000 });
    if (gone) return;
    errand.value = 'pausing';
    await promiseTimeout(500);

    while (!gone && (leaves.value.length > 0 || position.value !== 0)) {
      const leaf = nearest();
      if (leaf) await eat(leaf);
      else if (leaves.value.length > 0) await promiseTimeout(100);
      else await walkTo(0, () => leaves.value.length > 0);
    }

    errand.value = undefined;
    onTrip = false;
  };

  /** A leaf dropped onto the turtle slides down beside it. */
  const feed = async (x: number, edge: number) => {
    if (!canFeed.value) return;

    const side = x < position.value ? -1 : 1;
    const clear = MOUTH + 10;
    const beside = Math.abs(x - position.value) < clear ? position.value + side * clear : x;
    const id = ++lastId;
    leaves.value.push({ id, x: Math.min(edge, Math.max(-edge, beside)), landed: false });
    if (!onTrip) void trip();

    await promiseTimeout(FALL_MS);
    const leaf = leaves.value.find((other) => other.id === id);
    if (leaf) leaf.landed = true;
  };

  const finish = () => {
    eaten.value = true;
  };

  return { leaves, eatingId, errand, position, facing, canFeed, feed, finish };
}
