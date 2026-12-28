import { describe, expect, it } from 'vite-plus/test';

import { projectOnCone, unprojectFromCone } from '../coneProjection';
import { treeShape } from '../treeShape';

const shape = treeShape();

describe('cone projection', () => {
  it('leaves a point where it is while the tree faces front', () => {
    expect(projectOnCone(shape, { x: 560, y: 700 }, 0)).toMatchObject({
      x: 560,
      y: 700,
      depth: expect.any(Number),
    });
  });

  it('carries an ornament round with the tree and back again', () => {
    const rest = { x: 560, y: 700 };
    const seen = projectOnCone(shape, rest, 0.3);

    expect(seen.x).toBeGreaterThan(rest.x);
    expect(unprojectFromCone(shape, seen, 0.3).x).toBeCloseTo(rest.x, 5);
  });

  it('turns an ornament near the edge toward the back', () => {
    expect(projectOnCone(shape, { x: 820, y: 1000 }, 0.5).depth).toBeLessThan(0.3);
  });
});
