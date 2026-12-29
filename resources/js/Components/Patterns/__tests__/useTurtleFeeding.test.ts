import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, ref, watch } from 'vue';

import { MAX_LEAVES, useTurtleFeeding } from '../useTurtleFeeding';

const EDGE = 130;

describe('useTurtleFeeding', () => {
  let scope: ReturnType<typeof effectScope>;
  let turtle: ReturnType<typeof useTurtleFeeding>;

  beforeEach(() => {
    vi.useFakeTimers();
    scope = effectScope();
    scope.run(() => {
      turtle = useTurtleFeeding(ref(false));
      watch(turtle.errand, (errand) => errand === 'eating' && turtle.finish(), { flush: 'post' });
    });
  });

  afterEach(() => {
    scope.stop();
    vi.useRealTimers();
  });

  const waitUntil = async (reached: () => boolean) => {
    for (let waited = 0; waited < 60_000 && !reached(); waited += 50)
      await vi.advanceTimersByTimeAsync(50);
    expect(reached()).toBe(true);
  };

  it('eats every leaf and is home, facing the way it walked back', async () => {
    void turtle.feed(-100, EDGE);
    void turtle.feed(110, EDGE);
    void turtle.feed(-80, EDGE);

    await waitUntil(() => turtle.leaves.value.length === 0);
    await waitUntil(() => turtle.errand.value === undefined);

    expect(turtle.position.value).toBe(0);
    expect(turtle.facing.value).toBe('left');
  });

  it('stays facing right after coming home from the left', async () => {
    void turtle.feed(-110, EDGE);
    await waitUntil(() => turtle.errand.value !== undefined);
    await waitUntil(() => turtle.errand.value === undefined);

    expect(turtle.position.value).toBe(0);
    expect(turtle.facing.value).toBe('right');
  });

  it('gets home from less than a pixel away', async () => {
    void turtle.feed(-110, EDGE);
    await waitUntil(() => turtle.leaves.value.length === 0);
    // The mouth is 43 px ahead, so this meal ends half a pixel from home.
    void turtle.feed(43.5, EDGE);
    await waitUntil(() => turtle.errand.value === undefined);

    expect(turtle.leaves.value).toHaveLength(0);
    expect(turtle.position.value).toBe(0);
  });

  it('takes no more than three leaves at a time', () => {
    for (let i = 0; i <= MAX_LEAVES; i++) void turtle.feed(-100, EDGE);

    expect(turtle.leaves.value).toHaveLength(MAX_LEAVES);
    expect(turtle.canFeed.value).toBe(false);
  });

  it('faces the way it walks when a leaf lands behind it right after a meal', async () => {
    void turtle.feed(-110, EDGE);
    await waitUntil(() => turtle.leaves.value.length === 0);

    void turtle.feed(110, EDGE);
    let before = turtle.position.value;
    while (turtle.leaves.value.length > 0) {
      await vi.advanceTimersByTimeAsync(50);
      const moved = turtle.position.value - before;
      if (moved > 0) expect(turtle.facing.value).toBe('right');
      expect(moved).toBeGreaterThanOrEqual(0);
      before = turtle.position.value;
    }
  });

  it('stays busy from the first step until it is home, so it cannot doze off between', async () => {
    void turtle.feed(-110, EDGE);
    await waitUntil(() => turtle.errand.value !== undefined);

    const errands: unknown[] = [];
    scope.run(() => watch(turtle.errand, (errand) => errands.push(errand), { flush: 'sync' }));
    await waitUntil(() => turtle.errand.value === undefined);

    expect(errands.indexOf(undefined)).toBe(errands.length - 1);
    expect(turtle.position.value).toBe(0);
  });
});
