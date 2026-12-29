import { describe, expect, it } from 'vite-plus/test';

import { createTurtleNod } from '../turtleNod';

const FRAME = 16;

/** The nod in every frame of the given bass levels, each held for some frames. */
const nodsFor = (...bass: [level: number, frames: number][]) => {
  const next = createTurtleNod();
  return bass.flatMap(([level, frames]) =>
    Array.from({ length: frames }, () => next(level, FRAME)),
  );
};
const lows = (nods: number[]) =>
  nods.filter((nod, i) => nod > 0.3 && nod > (nods[i - 1] ?? 0) && nod >= (nods[i + 1] ?? 0));

describe('createTurtleNod', () => {
  it('stays still through a steady hum, however loud, and through small flickers', () => {
    expect(Math.max(...nodsFor([0.9, 120]))).toBe(0);
    expect(Math.max(...nodsFor([0.6, 30], [0.68, 4], [0.6, 30], [0.68, 4]))).toBe(0);
  });

  it('answers a bass hit with one whole nod and comes back up', () => {
    const nods = nodsFor([0.2, 10], [0.9, 6], [0.2, 80]);
    expect(lows(nods)).toHaveLength(1);
    expect(nods.at(-1)).toBeLessThan(0.02);
  });

  it('does not twitch when hits come faster than it can nod', () => {
    const flicker = Array.from({ length: 10 }, (): [number, number][] => [
      [0.9, 3],
      [0.2, 3],
    ]).flat();
    expect(lows(nodsFor([0.2, 10], ...flicker, [0.2, 60])).length).toBeLessThanOrEqual(3);
  });
});
