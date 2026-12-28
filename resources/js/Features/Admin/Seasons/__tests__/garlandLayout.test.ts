import { describe, expect, it } from 'vite-plus/test';

import { garlandLayout } from '../advent/garlandLayout';

describe('garlandLayout', () => {
  it('hangs one ornament under every swag across the whole width', () => {
    const { ornaments } = garlandLayout(1500);

    expect(ornaments).toHaveLength(10);
    expect(ornaments[0]!.x).toBe(75);
    expect(ornaments.at(-1)!.x).toBe(1425);
  });

  it('stays shallow enough to fit the page top padding', () => {
    const { ornaments, lights } = garlandLayout(820);

    expect(Math.max(...ornaments.map((o) => o.y), ...lights.map((l) => l.y))).toBeLessThanOrEqual(
      6,
    );
  });

  it('draws nothing before the bar has a width', () => {
    expect(garlandLayout(0).ornaments).toEqual([]);
  });
});
