export const TREE_VIEWBOX = { width: 1000, height: 1200 } as const;

const CENTER_X = TREE_VIEWBOX.width / 2;
const APEX_Y = 170;
const SKIRT_Y = 1040;
const TIER_COUNT = 6;
const TOP_HALF_WIDTH = 95;
const BOTTOM_HALF_WIDTH = 380;

export interface Point {
  x: number;
  y: number;
}

export interface Tier {
  index: number;
  /** Where the tier's sides meet; lower tiers start inside the tier above, which hides their top. */
  top: Point;
  /** Baseline of the tier's lower edge, before tips droop and notches rise. */
  bottomY: number;
  halfWidth: number;
}

export interface TreeShape {
  centerX: number;
  apex: Point;
  /** Empty space above the apex reserved for the saulutė. */
  crownSlot: Point;
  tiers: Tier[];
  trunk: { x: number; y: number; width: number; height: number };
  ground: { y: number; halfWidth: number };
}

export function treeShape(): TreeShape {
  const step = (SKIRT_Y - APEX_Y) / TIER_COUNT;

  const tiers = Array.from({ length: TIER_COUNT }, (_, index): Tier => {
    const bottomY = APEX_Y + (index + 1) * step;
    const topY = index === 0 ? APEX_Y : bottomY - step * 1.55;

    return {
      index,
      top: { x: CENTER_X, y: topY },
      bottomY,
      halfWidth: TOP_HALF_WIDTH + (index / (TIER_COUNT - 1)) * (BOTTOM_HALF_WIDTH - TOP_HALF_WIDTH),
    };
  });

  const trunkWidth = 74;

  return {
    centerX: CENTER_X,
    apex: { x: CENTER_X, y: APEX_Y },
    crownSlot: { x: CENTER_X, y: APEX_Y - 70 },
    tiers,
    trunk: { x: CENTER_X - trunkWidth / 2, y: SKIRT_Y - 40, width: trunkWidth, height: 170 },
    ground: { y: SKIRT_Y + 130, halfWidth: 230 },
  };
}

/**
 * The silhouette the tree fills, normalised to 0–1 of the viewBox. Ornaments are placed inside
 * it, so it is deliberately a little tighter than the drawn edge.
 */
export function treeOutline(shape: TreeShape = treeShape()): Point[] {
  const inset = 0.9;
  const right: Point[] = [shape.apex];

  shape.tiers.forEach((tier, i) => {
    const next = shape.tiers[i + 1];
    right.push({ x: shape.centerX + tier.halfWidth * inset, y: tier.bottomY });
    if (next) {
      right.push({ x: shape.centerX + tier.halfWidth * 0.62, y: tier.bottomY - 6 });
    }
  });

  const left = right
    .slice(1)
    .reverse()
    .map((point) => ({ x: 2 * shape.centerX - point.x, y: point.y }));

  return [...right, ...left].map((point) => ({
    x: point.x / TREE_VIEWBOX.width,
    y: point.y / TREE_VIEWBOX.height,
  }));
}
