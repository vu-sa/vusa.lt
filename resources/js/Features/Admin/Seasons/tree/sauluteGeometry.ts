import type { Point, TreeShape } from './treeShape';

export interface SauluteStraw {
  from: Point;
  to: Point;
}

export interface Saulute {
  center: Point;
  radius: number;
  straws: SauluteStraw[];
}

const RAYS = 16;
const LONG = 58;
const SHORT = 38;
const INNER = 10;
const RING = 24;
const RHOMBUS = 7;

/**
 * The straw sun on the tree top: alternating long and short rays, a rhombus on each long ray's end and
 * an inner ring. It is a flat disc facing the viewer, so turning the tree squeezes it sideways.
 */
export function saulute(shape: TreeShape, rotation = 0): Saulute {
  const center = shape.crownSlot;
  const squeeze = Math.cos(rotation);
  const at = (angle: number, distance: number): Point => ({
    x: center.x + Math.sin(angle) * distance * squeeze,
    y: center.y - Math.cos(angle) * distance,
  });

  const straws: SauluteStraw[] = [];

  for (let k = 0; k < RAYS; k++) {
    const angle = (2 * Math.PI * k) / RAYS;
    const long = k % 2 === 0;
    const reach = long ? LONG : SHORT;
    straws.push({ from: at(angle, INNER), to: at(angle, reach) });

    if (long) {
      const tip = reach + RHOMBUS * 2;
      const side = Math.atan2(RHOMBUS, reach + RHOMBUS);
      const corners = [
        at(angle, reach),
        at(angle + side, reach + RHOMBUS),
        at(angle, tip),
        at(angle - side, reach + RHOMBUS),
      ];
      corners.forEach((corner, i) =>
        straws.push({ from: corner, to: corners[(i + 1) % corners.length] ?? corner }),
      );
    }
  }

  const ring = Array.from({ length: RAYS / 2 }, (_, k) => at((2 * Math.PI * k * 2) / RAYS, RING));
  ring.forEach((corner, i) =>
    straws.push({ from: corner, to: ring[(i + 1) % ring.length] ?? corner }),
  );

  // The stem ties the sun to the tree's tip.
  straws.push({
    from: { x: center.x, y: center.y + LONG },
    to: { x: center.x, y: shape.apex.y + 6 },
  });

  return { center, radius: LONG + RHOMBUS * 2, straws };
}
