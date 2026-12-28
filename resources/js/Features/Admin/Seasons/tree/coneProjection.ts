import type { Point, TreeShape } from './treeShape';

export interface ConePoint extends Point {
  /** 1 facing the viewer, 0 at the silhouette, negative behind the tree. */
  depth: number;
}

/** Half-width of the tree's silhouette at height `y`, ignoring the zigzag of the tips. */
export function coneRadiusAt(shape: TreeShape, y: number): number {
  return shape.tiers.reduce((widest, tier) => {
    if (y < tier.top.y || y > tier.bottomY) {
      return widest;
    }
    return Math.max(widest, (tier.halfWidth * (y - tier.top.y)) / (tier.bottomY - tier.top.y));
  }, 0);
}

const angleOn = (shape: TreeShape, point: Point, radius: number): number =>
  Math.asin(Math.max(-1, Math.min(1, (point.x - shape.centerX) / radius)));

/** Where a point resting on the tree (as stored) appears once the tree has turned by `rotation`. */
export function projectOnCone(shape: TreeShape, rest: Point, rotation: number): ConePoint {
  const radius = coneRadiusAt(shape, rest.y);
  if (radius < 1) {
    return { ...rest, depth: 1 };
  }
  const turned = angleOn(shape, rest, radius) + rotation;
  return { x: shape.centerX + radius * Math.sin(turned), y: rest.y, depth: Math.cos(turned) };
}

/** The inverse: a point seen on the turned tree, back to where it rests when the tree faces front. */
export function unprojectFromCone(shape: TreeShape, seen: Point, rotation: number): Point {
  const radius = coneRadiusAt(shape, seen.y);
  if (radius < 1) {
    return seen;
  }
  return {
    x: shape.centerX + radius * Math.sin(angleOn(shape, seen, radius) - rotation),
    y: seen.y,
  };
}
