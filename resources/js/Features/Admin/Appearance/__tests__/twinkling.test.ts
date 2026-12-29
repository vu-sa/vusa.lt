import { expect, it } from 'vite-plus/test';

import { createTwinkling } from '../scenes/twinkling';

const lit = (stars: readonly number[]) => stars.filter((level) => level > 0.3).length;

it('lights a few stars with a hi-hat, and lets them go dark', () => {
  let turn = 0;
  const twinkle = createTwinkling(20, () => (turn++ % 20) / 20);
  expect(lit(twinkle(0.2, 33))).toBe(0);
  expect(lit(twinkle(0.9, 33))).toBe(3);
  // Too soon after the last for others.
  expect(lit(twinkle(0.9, 33))).toBe(3);
  for (let i = 0; i < 60; i++) twinkle(0, 33);
  expect(lit(twinkle(0, 33))).toBe(0);
});
