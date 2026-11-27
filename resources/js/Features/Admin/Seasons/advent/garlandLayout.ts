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

export interface GarlandOptions {
  swag?: number;
  sag?: number;
  lightsPerSwag?: number;
}

/** Shallow swags across `width` pixels, tied at the top edge. */
export function garlandLayout(width: number, options: GarlandOptions = {}): GarlandLayout {
  if (width <= 0) {
    return { wire: '', ornaments: [], lights: [] };
  }
  const swag = options.swag ?? SWAG;
  const sag = options.sag ?? SAG;
  const lightsPerSwag = options.lightsPerSwag ?? LIGHTS_PER_SWAG;
  const count = Math.max(1, Math.round(width / swag));
  const span = width / count;
  const top = 1;

  let wire = `M 0 ${top}`;
  const ornaments: GarlandLayout['ornaments'] = [];
  const lights: Point[] = [];

  for (let i = 0; i < count; i++) {
    const from = i * span;
    // A quadratic whose control sits at twice the sag bottoms out at exactly the sag.
    wire += ` Q ${from + span / 2} ${top + sag * 2} ${from + span} ${top}`;
    ornaments.push({ x: from + span / 2, y: top + sag, tall: i % 3 === 1 });
    for (let j = 0; j < lightsPerSwag; j++) {
      const t = (j + 0.5) / lightsPerSwag;
      lights.push({ x: from + t * span, y: top + 4 * sag * t * (1 - t) });
    }
  }

  return { wire, ornaments, lights };
}
