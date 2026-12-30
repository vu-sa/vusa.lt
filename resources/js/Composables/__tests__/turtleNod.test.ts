import { describe, expect, it } from 'vite-plus/test';

import type { Beat } from '../beatTracker';
import { createTurtleNod, type TurtleNod } from '../turtleNod';

const FRAME = 1000 / 30;

/** Every frame of `seconds`, with the time of each. */
const follow = (seconds: number, beatAt: (now: number) => Beat | null) => {
  const next = createTurtleNod();
  return Array.from({ length: seconds * 30 }, (_, i): TurtleNod & { now: number } => {
    const now = i * FRAME;
    return { now, ...next(beatAt(now), now, FRAME) };
  });
};
const clear = (bpm: number, at = 130) => ({ period: 60_000 / bpm, at, confidence: 1 });
const lows = (frames: (TurtleNod & { now: number })[]) =>
  frames
    .filter(
      ({ nod }, i) =>
        nod > 0.6 && nod >= (frames[i - 1]?.nod ?? 1) && nod > (frames[i + 1]?.nod ?? 1),
    )
    .map(({ now }) => now);

describe('createTurtleNod', () => {
  it('is lowest on the beat', () => {
    const beat = clear(120);
    const found = lows(follow(20, () => beat).filter(({ now }) => now > 5000));
    expect(found.length).toBeGreaterThanOrEqual(28);
    for (const now of found) {
      const off = (now - beat.at) / beat.period;
      expect(Math.abs(off - Math.round(off)) * beat.period).toBeLessThanOrEqual(FRAME);
    }
  });

  it('takes every second beat of a fast song, and no other when it slows a little', () => {
    expect(lows(follow(20, () => clear(174)).slice(150)).length).toBeCloseTo((15 * 87) / 60, -1);
    const wavering = follow(20, (now) => clear(now < 5000 ? 145 : 137)).slice(300);
    expect(lows(wavering).length).toBeLessThanOrEqual(12);
    expect(lows(follow(20, () => clear(137)).slice(300)).length).toBeGreaterThanOrEqual(21);
  });

  it('only sways without a clear beat, and never lights then', () => {
    for (const beat of [null, { ...clear(120), confidence: 0.2 }]) {
      const frames = follow(20, () => beat);
      expect(Math.max(...frames.map(({ nod }) => nod))).toBeLessThan(0.35);
      expect(Math.max(...frames.map(({ nod }) => nod))).toBeGreaterThan(0.2);
      expect(Math.max(...frames.map(({ light }) => light))).toBe(0);
    }
  });

  it('keeps nodding through a moment of doubt', () => {
    const frames = follow(20, (now) => ({ ...clear(120), confidence: now < 5000 ? 1 : 0.4 }));
    expect(lows(frames.slice(300)).length).toBeGreaterThanOrEqual(18);
  });

  it('never jerks when the beat turns out to be elsewhere', () => {
    const frames = follow(20, (now) => clear(120, now < 8000 ? 130 : 330));
    const steps = frames.slice(1).map(({ nod }, i) => Math.abs(nod - frames[i]!.nod));
    expect(Math.max(...steps)).toBeLessThan(0.45);
  });

  it('flashes with each nod and is dark again before the next, under three times a second', () => {
    for (const bpm of [72, 120, 139, 174]) {
      const frames = follow(20, () => clear(bpm)).slice(300);
      const lights = frames.map(({ light }) => light);
      expect(Math.max(...lights)).toBeGreaterThan(0.8);
      expect(Math.min(...lights)).toBeLessThan(0.25);
      const flashes = lights.filter((light, i) => light > 0.5 && (lights[i - 1] ?? 1) <= 0.5);
      expect(flashes.length / 10).toBeLessThan(3);
      expect(flashes.length).toBeGreaterThan(10);
    }
  });

  it('waits for a clear beat, then keeps to it when it gets less clear', () => {
    const next = createTurtleNod();
    const nodsAt = (confidence: number) => next({ period: 500, at: 0, confidence }, 0, 16).nodding;
    expect([0.5, 0.8, 0.4, 0.2, 0.5].map(nodsAt)).toEqual([false, true, true, false, false]);
  });
});
