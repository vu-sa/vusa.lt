import { describe, expect, it } from 'vite-plus/test';

import { isAtRest, restingWeight, stepWeight, type Weight } from '../ornament/stringPhysics';

const anchor = { x: 500, y: 400 };

const simulate = (start: Weight, seconds: number, hand = anchor): Weight => {
  let weight = start;
  for (let t = 0; t < seconds * 60; t++) {
    weight = stepWeight(weight, hand, 50, 1 / 60);
  }
  return weight;
};

describe('ornament string', () => {
  it('hangs straight under the hand, stretched only slightly by the ornament', () => {
    const rest = restingWeight(anchor, 50);
    expect(rest.x).toBe(anchor.x);
    expect(rest.y - anchor.y).toBeGreaterThan(50);
    expect(rest.y - anchor.y).toBeLessThan(55);
  });

  it('lags behind when the hand moves sideways', () => {
    const moved = { x: anchor.x + 40, y: anchor.y };
    const weight = simulate(restingWeight(anchor, 50), 0.1, moved);
    expect(weight.x).toBeLessThan(moved.x);
  });

  it('goes slack when the hand drops, then falls back taut and settles', () => {
    const lowered = { x: anchor.x, y: anchor.y + 30 };
    const start = restingWeight(anchor, 50);
    const justAfter = stepWeight(start, lowered, 50, 1 / 60);
    expect(Math.hypot(justAfter.x - lowered.x, justAfter.y - lowered.y)).toBeLessThan(50);
    expect(isAtRest(simulate(start, 8, lowered), lowered, 50)).toBe(true);
  });

  it('never stretches past a third of its length', () => {
    const flung = { x: anchor.x + 400, y: anchor.y };
    const weight = stepWeight(restingWeight(anchor, 50), flung, 50, 1 / 60);
    expect(Math.hypot(weight.x - flung.x, weight.y - flung.y)).toBeLessThanOrEqual(
      50 * 1.33 + 0.01,
    );
  });
});
