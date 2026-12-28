import { describe, expect, it } from 'vite-plus/test';

import { firSnow as firSnowClumps, firTiers, threadCoverTier } from '../firGeometry';
import { TREE_VIEWBOX, treeOutline, treeShape } from '../treeShape';

/** One path per layer, as the geometry checks read it. */
const firSnow = (...args: Parameters<typeof firSnowClumps>): Map<number, string> =>
  new Map(
    [...firSnowClumps(...args)].map(([index, clumps]) => [
      index,
      clumps.map((clump) => clump.d).join(' '),
    ]),
  );

const numbersIn = (path: string): number[] => (path.match(/-?\d+(\.\d+)?/g) ?? []).map(Number);

describe('tree geometry', () => {
  const shape = treeShape();

  it('draws the same fir for the same seed', () => {
    expect(firTiers(shape, 7)).toEqual(firTiers(shape, 7));
    expect(firTiers(shape, 7)).not.toEqual(firTiers(shape, 8));
  });

  it('keeps every fir tier inside the viewBox', () => {
    for (const tier of firTiers(shape)) {
      const values = numbersIn(tier.path);
      const xs = values.filter((_, i) => i % 2 === 0);
      const ys = values.filter((_, i) => i % 2 === 1);

      expect(Math.min(...xs)).toBeGreaterThanOrEqual(0);
      expect(Math.max(...xs)).toBeLessThanOrEqual(TREE_VIEWBOX.width);
      expect(Math.min(...ys)).toBeGreaterThanOrEqual(0);
      expect(Math.max(...ys)).toBeLessThanOrEqual(TREE_VIEWBOX.height);
    }
  });

  it('gives a symmetric outline normalised to 0–1', () => {
    const outline = treeOutline(shape);

    for (const point of outline) {
      expect(point.x).toBeGreaterThanOrEqual(0);
      expect(point.x).toBeLessThanOrEqual(1);
      expect(point.y).toBeGreaterThanOrEqual(0);
      expect(point.y).toBeLessThanOrEqual(1);
    }

    const xs = outline.map((point) => point.x);
    expect(Math.min(...xs) + Math.max(...xs)).toBeCloseTo(1, 5);
  });
});

describe('firSnow', () => {
  const shape = treeShape();
  const tiers = firTiers(shape);
  const ys = (path: string) =>
    [...path.matchAll(/(-?[\d.]+) (-?[\d.]+)/g)].map((match) => Number(match[2]));

  it('settles only where the sky reaches: never under the overhang of the layer above', () => {
    const snow = firSnow(shape, tiers, 1);

    for (const tier of shape.tiers.slice(1)) {
      const above = shape.tiers[tier.index - 1]!;
      expect(Math.min(...ys(snow.get(tier.index)!))).toBeGreaterThanOrEqual(above.bottomY);
    }
  });

  it('has no snow before the season starts', () => {
    expect(firSnow(shape, tiers, 0).size).toBe(0);
  });

  it('never turns into hairlines near the outline, however the tree is turned', () => {
    for (let rotation = 0; rotation < 1.2; rotation += 0.013) {
      for (const [index, path] of firSnow(shape, firTiers(shape, 2026, rotation), 1)) {
        // The crown's cap is a peak by design; only the clumps on branch ends are checked.
        const clumps = path.split('M ').slice(1);
        for (const clump of index === 0 ? clumps.slice(0, -1) : clumps) {
          const points = [...clump.matchAll(/(-?[\d.]+) (-?[\d.]+)/g)].map(
            (match) => [Number(match[1]), Number(match[2])] as const,
          );
          const width = Math.max(...points.map(([x]) => x)) - Math.min(...points.map(([x]) => x));
          const tall =
            Math.max(...points.map(([, y]) => y)) - Math.min(...points.map(([, y]) => y));
          expect(width, `layer ${index}, turned ${rotation.toFixed(3)}`).toBeGreaterThanOrEqual(
            tall * 0.5,
          );
        }
      }
    }
  });

  it('belongs to the branches, so it turns with the tree', () => {
    expect(firSnow(shape, firTiers(shape, 2026, 0.4), 0.8).get(3)).not.toBe(
      firSnow(shape, tiers, 0.8).get(3),
    );
  });

  it('settles branch by branch: early in the season only some branches carry any', () => {
    const snowy = (cover: number) =>
      tiers.flatMap((tier) => tier.tips.slice(1, -1)).filter((tip) => cover > tip.snow * 0.55)
        .length;
    const all = tiers.reduce((sum, tier) => sum + tier.tips.length - 2, 0);

    expect(snowy(0.15)).toBeGreaterThan(0);
    expect(snowy(0.15)).toBeLessThan(all / 2);
    expect(snowy(1)).toBe(all);
  });
});

it('the crown snow grows continuously from no coverage', () => {
  const shape = treeShape();
  const path = firSnow(shape, firTiers(shape), 0.000001).get(0)!;
  const ys = [...path.matchAll(/(-?[\d.]+) (-?[\d.]+)/g)].map((match) => Number(match[2]));
  expect(Math.max(...ys) - Math.min(...ys)).toBeLessThan(1);
});

it('wraps each clump round its own branch tip, never hanging far below it, wherever the tree has turned', () => {
  const shape = treeShape();
  for (const rotation of [0, 0.3, 1.1, 2.6, 4]) {
    const tiers = firTiers(shape, 2026, rotation);
    const snow = firSnow(shape, tiers, 0.8);
    for (const tier of tiers) {
      const tips = tier.edge.filter((_, k) => k % 2 === 0);
      const clumps = snow.get(tier.index)!.split('M ').slice(1);
      for (const clump of tier.index === 0 ? clumps.slice(0, -1) : clumps) {
        // On-curve points: the crest's six segments, then the belly's; its middle sits under the tip.
        const points = [...clump.matchAll(/C (?:\S+ ){4}(-?[\d.]+) (-?[\d.]+)/g)].map((match) => ({
          x: Number(match[1]),
          y: Number(match[2]),
        }));
        const bottom = points[7]!;
        const tip = tips.find((corner) => Math.abs(corner.x - bottom.x) < 0.2);
        expect(tip, `layer ${tier.index}, turned ${rotation}`).toBeDefined();
        expect(bottom.y - tip!.y).toBeGreaterThanOrEqual(-0.1);
        // The belly rounds just past the tip, never a drip hanging below the layer.
        const layer = shape.tiers[tier.index]!;
        expect(Math.max(...points.map((p) => p.y)) - tip!.y).toBeLessThan(
          (layer.bottomY - layer.top.y) * 0.05,
        );
      }
    }
  }
});

it('joins neighbouring clumps into one band by the end of the season', () => {
  const shape = treeShape();
  const tiers = firTiers(shape);
  const snow = firSnow(shape, tiers, 1);
  for (const tier of tiers.slice(1)) {
    const spans = snow
      .get(tier.index)!
      .split('M ')
      .slice(1)
      .map((clump) => {
        const xs = [...clump.matchAll(/(-?[\d.]+) (-?[\d.]+)/g)].map((match) => Number(match[1]));
        return [Math.min(...xs), Math.max(...xs)] as const;
      })
      .sort((a, b) => a[0] - b[0]);
    // Among the branches facing the viewer, each clump reaches its neighbour.
    const middle = spans.filter(
      ([from, to]) =>
        Math.abs((from + to) / 2 - shape.centerX) < shape.tiers[tier.index]!.halfWidth * 0.5,
    );
    middle.slice(1).forEach(([from], k) => expect(from).toBeLessThanOrEqual(middle[k]![1]));
  }
});

it('fades snow in and out at the silhouette instead of popping it', () => {
  const shape = treeShape();
  for (let rotation = 0; rotation < 1.2; rotation += 0.013) {
    const tiers = firTiers(shape, 2026, rotation);
    const snow = firSnowClumps(shape, tiers, 1);
    for (const tier of tiers) {
      for (const clump of snow.get(tier.index)!.filter((clump) => clump.opacity < 1)) {
        // A fading clump belongs to a branch near the silhouette.
        const [x] = clump.d.slice(2).split(' ').map(Number);
        expect(Math.abs(x! - shape.centerX)).toBeGreaterThan(
          shape.tiers[tier.index]!.halfWidth * 0.6,
        );
      }
    }
  }
});

it('has no stationary side caps when branches turn', () => {
  const shape = treeShape();
  const before = firSnow(shape, firTiers(shape, 2026, 0), 0.8);
  const after = firSnow(shape, firTiers(shape, 2026, 0.4), 0.8);
  for (const tier of shape.tiers.slice(1)) {
    const earlierClumps = new Set(before.get(tier.index)!.split('M ').slice(1));
    for (const clump of after.get(tier.index)!.split('M ').slice(1)) {
      expect(earlierClumps.has(clump)).toBe(false);
    }
  }
});

describe('threadCoverTier', () => {
  const shape = treeShape();
  const tier = shape.tiers[2]!;
  const height = tier.bottomY - tier.top.y;
  // In the lower half of the third layer, below where the second layer's skirt ends.
  const anchor = { x: shape.centerX, y: tier.bottomY - height * 0.3 };

  it('tucks the string under the layer it is tied to when the ornament reaches its edge', () => {
    expect(threadCoverTier(shape, anchor, height * 0.25)).toBe(2);
  });

  it('leaves the string showing when the ornament hangs high on that layer', () => {
    expect(threadCoverTier(shape, anchor, height * 0.1)).toBeNull();
  });

  it('ignores anchors outside every layer', () => {
    expect(
      threadCoverTier(shape, { x: shape.centerX + tier.halfWidth * 2, y: anchor.y }, 40),
    ).toBeNull();
  });
});
