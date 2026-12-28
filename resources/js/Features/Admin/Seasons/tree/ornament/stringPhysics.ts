import type { Point } from '../treeShape';

/** The ornament's top, where the string ties on, in tree coordinates. */
export interface Weight {
  x: number;
  y: number;
  vx: number;
  vy: number;
}

export const STRING_LENGTH = { min: 24, max: 74, default: 50 } as const;

const GRAVITY = 2400;
/** Per unit of mass; stiff enough that the string only gives a few units under the ornament's weight. */
const STIFFNESS = 900;
const STRING_DAMPING = 18;
const AIR_DAMPING = 1.4;
const SUBSTEPS = 4;
const MAX_STEP = 1 / 30;

export function restingWeight(anchor: Point, length: number): Weight {
  return { x: anchor.x, y: anchor.y + length + GRAVITY / STIFFNESS, vx: 0, vy: 0 };
}

/**
 * A weight on a slightly elastic string. A string pulls but never pushes, so when the hand drops or a
 * jerk throws the ornament up, it goes slack and the ornament falls back with a small bounce.
 */
export function stepWeight(weight: Weight, anchor: Point, length: number, dt: number): Weight {
  const step = Math.min(dt, MAX_STEP) / SUBSTEPS;
  let { x, y, vx, vy } = weight;

  for (let i = 0; i < SUBSTEPS; i++) {
    let ax = -AIR_DAMPING * vx;
    let ay = GRAVITY - AIR_DAMPING * vy;

    const dx = x - anchor.x;
    const dy = y - anchor.y;
    const distance = Math.hypot(dx, dy) || 1;
    const stretch = distance - length;

    if (stretch > 0) {
      const nx = dx / distance;
      const ny = dy / distance;
      const along = vx * nx + vy * ny;
      const pull = STIFFNESS * stretch + STRING_DAMPING * along;
      ax -= pull * nx;
      ay -= pull * ny;
    }

    vx += ax * step;
    vy += ay * step;
    x += vx * step;
    y += vy * step;

    // However hard the hand jerks, the string never stretches past a third of its length.
    const reach = Math.hypot(x - anchor.x, y - anchor.y);
    if (reach > length * 1.33) {
      x = anchor.x + ((x - anchor.x) / reach) * length * 1.33;
      y = anchor.y + ((y - anchor.y) / reach) * length * 1.33;
    }
  }

  return { x, y, vx, vy };
}

export function isAtRest(weight: Weight, anchor: Point, length: number): boolean {
  const rest = restingWeight(anchor, length);
  return (
    Math.hypot(weight.vx, weight.vy) < 2 && Math.hypot(weight.x - rest.x, weight.y - rest.y) < 0.5
  );
}
