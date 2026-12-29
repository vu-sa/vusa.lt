import { describe, expect, it } from 'vite-plus/test';

import { createSkyBeat, SKY_TURN, skyHue, skySplit, nightHue } from '../quietSky';

const times = Array.from({ length: 241 }, (_, index) => (index * SKY_TURN) / 240);

describe('the sky of quiet mode', () => {
  it('wanders between blue and pink without a jump, also into the next turn', () => {
    const hues = times.map(skyHue);
    expect(Math.min(...hues)).toBeGreaterThan(200);
    expect(Math.max(...hues)).toBeLessThan(340);
    hues
      .slice(1)
      .forEach((hue, index) => expect(Math.abs(hue - (hues[index] ?? Infinity))).toBeLessThan(2));
    expect(skyHue(SKY_TURN)).toBeCloseTo(skyHue(0));
  });

  it('keeps the dark sky blue, never green or violet', () => {
    const hues = times.map(nightHue);
    expect(Math.min(...hues)).toBeGreaterThan(230);
    expect(Math.max(...hues)).toBeLessThan(265);
  });

  it('splits in two for about half a minute of every turn', () => {
    const split = times.filter((time) => skySplit(time) > 0).length / times.length;
    expect(split * SKY_TURN).toBeGreaterThan(25_000);
    expect(split * SKY_TURN).toBeLessThan(35_000);
    expect(skySplit(0)).toBe(0);
    expect(skySplit(75_000)).toBe(1);
    expect(skySplit(75_000 + SKY_TURN)).toBe(1);
  });

  it('lights both sides together as one colour, and in turns as two', () => {
    /** The peaks of each side over three beats. */
    const beats = (split: number) => {
      const light = createSkyBeat();
      return [1, 2, 3].map(() => {
        let peak = [0, 0];
        for (const nod of [0.5, 1, 0.5, 0, ...Array<number>(60).fill(0)]) {
          const [left, right] = light(nod, 34, split);
          if (nod === 1) peak = [left, right].map((side) => Math.round(side));
        }
        return peak.join();
      });
    };
    expect(beats(0)).toEqual(['1,1', '1,1', '1,1']);
    expect(beats(1)).toEqual(['0,1', '1,0', '0,1']);
  });
});
