import { describe, expect, it } from 'vite-plus/test';

import { carryInterval } from '../useSeasonTreeChannel';

describe('carryInterval', () => {
  it('whispers less often as more people watch', () => {
    expect(carryInterval(1)).toBe(50);
    expect(carryInterval(50)).toBe(50);
    expect(carryInterval(51)).toBe(100);
    expect(carryInterval(150)).toBe(100);
    expect(carryInterval(400)).toBe(200);
  });
});
