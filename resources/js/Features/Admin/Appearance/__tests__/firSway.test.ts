import { describe, expect, it } from 'vite-plus/test';

import { swayReach, tipShift } from '../scenes/firSway';

const times = Array.from({ length: 1200 }, (_, index) => index * 100);
const reach = (depth: number, wind: number) =>
  Math.max(...times.map((time) => Math.abs(tipShift(depth, 0, time, wind))));

describe('the sway of the firs', () => {
  it('follows the wind between a breath and a gentle limit', () => {
    expect(swayReach(0)).toBeGreaterThan(0);
    expect(swayReach(5)).toBeGreaterThan(swayReach(1));
    expect(swayReach(40)).toBe(swayReach(12));
  });

  it('is largest in the nearest row and leaves the farthest still', () => {
    expect(reach(1, 5)).toBeGreaterThan(reach(2, 5));
    expect(reach(2, 5)).toBeGreaterThan(0);
    expect(reach(3, 5)).toBe(0);
  });

  it('waits for the firs to step forward, then never jumps', () => {
    expect(tipShift(1, 0, 11_000, 12)).toBe(0);
    times.slice(1).forEach((time, index) => {
      const step = tipShift(1, 1, time, 12) - tipShift(1, 1, times[index] ?? 0, 12);
      expect(Math.abs(step)).toBeLessThan(0.25);
    });
  });
});
