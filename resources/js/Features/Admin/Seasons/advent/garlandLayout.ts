import type { Point } from '../tree/treeShape';

/** About this wide per swag; the count rounds so the swags always meet both ends. */
const SWAG = 150;
/** How low a swag sags; with an ornament under it the garland stays within 22px. */
const SAG = 5;
const LIGHTS_PER_SWAG = 7;

export interface GarlandLayout {
  wire: string;
  /** One under every swag; every third is a tall one. */
  ornaments: (Point & { tall: boolean })[];
  lights: Point[];
}

/** Shallow swags across `width` pixels, tied at the top edge. */
export function garlandLayout(width: number): GarlandLayout {
  if (width <= 0) {
    return { wire: '', ornaments: [], lights: [] };
  }
  const count = Math.max(1, Math.round(width / SWAG));
  const span = width / count;
  const top = 1;

  let wire = `M 0 ${top}`;
  const ornaments: GarlandLayout['ornaments'] = [];
  const lights: Point[] = [];

  for (let i = 0; i < count; i++) {
    const from = i * span;
    // A quadratic whose control sits at twice the sag bottoms out at exactly the sag.
    wire += ` Q ${from + span / 2} ${top + SAG * 2} ${from + span} ${top}`;
    ornaments.push({ x: from + span / 2, y: top + SAG, tall: i % 3 === 1 });
    for (let j = 0; j < LIGHTS_PER_SWAG; j++) {
      const t = (j + 0.5) / LIGHTS_PER_SWAG;
      lights.push({ x: from + t * span, y: top + 4 * SAG * t * (1 - t) });
    }
  }

  return { wire, ornaments, lights };
}
