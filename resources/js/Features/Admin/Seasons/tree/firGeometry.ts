import { seededRandom } from '@/Utils/seededRandom';

import type { Point, Tier, TreeShape } from './treeShape';

export interface FirTier {
  index: number;
  /** Front layer: convex sides down to a zigzag of the branch tips facing the viewer. */
  path: string;
  /** Branches on the far side, peeking out between the front tips. */
  backPath: string;
  /** Herringbone branches out to each front tip, as one path. */
  needles: string;
  /** Small needle tufts scattered over the front face, as one path. */
  tufts: string;
  /** The front layer's lower edge, tip and notch points left to right. */
  edge: Point[];
  /** Every front tip; `tips[j]` sits at `edge[2j]`, the first and last on the outline. */
  tips: Tip[];
  /** The angle around the trunk each branch has to itself. */
  slot: number;
  /** How far the tree has turned, in radians. */
  rotation: number;
}

export interface FirTrunk {
  /** Bark furrows on the near side of the trunk, darker as they face the viewer. */
  bark: string;
}

interface Branch {
  angle: number;
  droop: number;
  /** How deep the notch next to this branch cuts in, as a share of tier height. */
  notch: number;
  /** 0 catches snow first, 1 last: the season fills the tree in branch by branch. */
  snow: number;
}

interface Tuft {
  angle: number;
  /** 0 at the tier's top, 1 at its lower edge. */
  along: number;
  size: number;
}

interface TierModel {
  branches: Branch[];
  tufts: Tuft[];
}

const TWO_PI = Math.PI * 2;

const round = (value: number): number => Math.round(value * 10) / 10;
const point = ({ x, y }: Point): string => `${round(x)} ${round(y)}`;

/** Angles around the trunk don't change as the tree turns, so they are generated once per seed. */
function tierModels(shape: TreeShape, seed: number): TierModel[] {
  const random = seededRandom(seed);
  // Its own sequence, so adding snow didn't reshape the tree.
  const snowRandom = seededRandom(seed + 31);

  return shape.tiers.map((tier) => {
    const count = 4 * (tier.index + 2) + 2;
    const branches = Array.from({ length: count }, (_, k): Branch => ({
      angle: (TWO_PI * (k + 0.5 + (random() - 0.5) * 0.4)) / count,
      droop: (random() - 0.5) * 0.04,
      notch: 0.11 + random() * 0.06,
      snow: snowRandom(),
    }));

    const tufts = Array.from({ length: 22 + tier.index * 10 }, (): Tuft => ({
      angle: random() * TWO_PI,
      along: 0.3 + random() * 0.62,
      size: 0.7 + random() * 0.6,
    }));

    return { branches, tufts };
  });
}

const modelCache = new Map<string, TierModel[]>();

function modelsFor(shape: TreeShape, seed: number): TierModel[] {
  const key = `${seed}:${shape.tiers.length}`;
  let models = modelCache.get(key);
  if (!models) {
    models = tierModels(shape, seed);
    modelCache.set(key, models);
  }
  return models;
}

/** Wraps an angle into -π…π so "facing the viewer" is simply |angle| < π/2. */
const facing = (angle: number): number => Math.atan2(Math.sin(angle), Math.cos(angle));

export interface Tip extends Point {
  notch: number;
  /** 1 facing the viewer, 0 on the silhouette; tips flatten into the edge as it falls. */
  depth: number;
  snow: number;
}

function outline(
  tier: Tier,
  centerX: number,
  tips: Tip[],
  lift: number,
): { path: string; tips: Tip[]; edge: Point[] } {
  const height = tier.bottomY - tier.top.y;
  const baseY = tier.bottomY - height * lift;
  const edgeY = baseY + height * 0.03;
  const left: Tip = { x: centerX - tier.halfWidth, y: edgeY, notch: 0, depth: 0, snow: 1 };
  const right: Tip = { x: centerX + tier.halfWidth, y: edgeY, notch: 0, depth: 0, snow: 1 };
  // A tip turning toward the silhouette slides into the edge point instead of popping out of view.
  const all = [
    left,
    ...tips.map((tip) => ({ ...tip, y: edgeY + (tip.y - height * lift - edgeY) * tip.depth })),
    right,
  ];

  const control = (tip: Point): Point => ({
    x: centerX + (tip.x - centerX) * 0.78,
    y: tier.top.y + height * 0.5,
  });

  const edge: Point[] = [left];
  const zigzag = all
    .slice(1)
    .map((tip, i) => {
      const previous = all[i] ?? tip;
      const notch = {
        x: (previous.x + tip.x) / 2,
        y:
          Math.min(previous.y, tip.y) -
          height * Math.min(previous.notch * previous.depth, tip.notch * tip.depth),
      };
      edge.push(notch, tip);
      return `L ${point(notch)} L ${point(tip)}`;
    })
    .join(' ');

  const path = [
    `M ${point(tier.top)}`,
    `Q ${point(control(left))} ${point(left)}`,
    zigzag,
    `Q ${point(control(right))} ${point(tier.top)}`,
    'Z',
  ].join(' ');

  return { path, tips: all, edge };
}

/** Where a front branch leaves the layer: a third of the way up, leaning a little toward the trunk. */
const branchBase = (tip: Point, tier: Tier, centerX: number): Point => ({
  x: tip.x + (centerX - tip.x) * 0.1,
  y: tip.y - (tier.bottomY - tier.top.y) * 0.34,
});

function herringbone(tips: Tip[], tier: Tier, centerX: number): string {
  const height = tier.bottomY - tier.top.y;
  const length = Math.max(7, height * 0.08);
  const sweep = (35 * Math.PI) / 180;

  return tips
    .slice(1, -1)
    .filter((tip) => tip.depth > 0.05)
    .flatMap((tip) => {
      const base = branchBase(tip, tier, centerX);
      const dx = base.x - tip.x;
      const dy = base.y - tip.y;
      const span = Math.hypot(dx, dy) || 1;
      const back = { x: dx / span, y: dy / span };

      const strokes = [`M ${point(base)} L ${point(tip)}`];
      for (const along of [0.35, 0.55, 0.75, 0.92]) {
        const at = { x: base.x + (tip.x - base.x) * along, y: base.y + (tip.y - base.y) * along };
        const needle = length * (1.1 - along * 0.4) * Math.sqrt(tip.depth);
        for (const side of [-1, 1]) {
          const angle = side * sweep;
          const vx = back.x * Math.cos(angle) - back.y * Math.sin(angle);
          const vy = back.x * Math.sin(angle) + back.y * Math.cos(angle);
          strokes.push(`M ${point(at)} l ${round(vx * needle)} ${round(vy * needle)}`);
        }
      }
      return strokes;
    })
    .join(' ');
}

/** Each tuft is a few short needles leaning outward and down; they shrink away toward the silhouette. */
function tufts(model: TierModel, tier: Tier, centerX: number, rotation: number): string {
  const height = tier.bottomY - tier.top.y;

  return model.tufts
    .flatMap((tuft) => {
      const turned = facing(tuft.angle + rotation);
      const depth = Math.cos(turned);
      if (depth < 0.03) {
        return [];
      }
      const radius = tier.halfWidth * tuft.along ** 0.8 * 0.92;
      const at = { x: centerX + radius * Math.sin(turned), y: tier.top.y + height * tuft.along };
      const size = height * 0.06 * tuft.size * Math.min(1, depth * 2);
      const lean = (0.35 + Math.abs(Math.sin(turned)) * 0.5) * Math.sign(Math.sin(turned) || 1);

      return [-1, 0, 1].map((offset) => {
        const start = {
          x: at.x + offset * size * 0.35 * depth,
          y: at.y + Math.abs(offset) * size * 0.2,
        };
        return `M ${point(start)} l ${round(lean * size)} ${round(size)}`;
      });
    })
    .join(' ');
}

/** `rotation` turns the tree about its trunk, in radians; the silhouette stays, the branches move. */
export function firTiers(shape: TreeShape, seed = 2026, rotation = 0): FirTier[] {
  const models = modelsFor(shape, seed);

  return shape.tiers.map((tier, index) => {
    const model = models[index] ?? { branches: [], tufts: [] };
    const height = tier.bottomY - tier.top.y;

    const placed = model.branches.map((branch) => {
      const turned = facing(branch.angle + rotation);
      return {
        turned,
        tip: {
          x: shape.centerX + tier.halfWidth * Math.sin(turned),
          // Tips facing the viewer sit a touch lower: the tier is seen from slightly above.
          y: tier.bottomY + height * (0.035 * Math.cos(turned) + branch.droop),
          notch: branch.notch,
          depth: Math.abs(Math.cos(turned)),
          snow: branch.snow,
        },
      };
    });

    const inView = (from: number, to: number) =>
      placed
        .filter(({ turned }) => Math.abs(turned) > from && Math.abs(turned) < to)
        .map(({ tip }) => tip)
        .sort((a, b) => a.x - b.x);

    const front = outline(tier, shape.centerX, inView(-1, Math.PI / 2), 0);
    const back = outline(tier, shape.centerX, inView(Math.PI / 2, Math.PI + 1), 0.03);

    return {
      index: tier.index,
      path: front.path,
      backPath: back.path,
      needles: herringbone(front.tips, tier, shape.centerX),
      tufts: tufts(model, tier, shape.centerX, rotation),
      edge: front.edge,
      tips: front.tips,
      slot: TWO_PI / Math.max(1, model.branches.length),
      rotation,
    };
  });
}

/** Furrows run down a round trunk and turn with the tree; the far half is hidden. */
export function firTrunk(shape: TreeShape, seed = 2026, rotation = 0): FirTrunk {
  const random = seededRandom(seed + 7);
  const { trunk } = shape;
  const radius = trunk.width / 2;
  const centerX = trunk.x + radius;
  const furrows = 16;

  const bark = Array.from({ length: furrows }, (_, k) => {
    const angle = (TWO_PI * (k + random() * 0.6)) / furrows;
    const wobble = (random() - 0.5) * 0.12;
    const breakAt = 0.3 + random() * 0.4;
    return { angle, wobble, breakAt };
  })
    .flatMap(({ angle, wobble, breakAt }) => {
      const turned = facing(angle + rotation);
      if (Math.cos(turned) < 0.08) {
        return [];
      }
      const x = (offset: number) => centerX + radius * 0.94 * Math.sin(turned + offset);
      const top = trunk.y;
      const middle = trunk.y + trunk.height * breakAt;
      const bottom = trunk.y + trunk.height;
      return [
        `M ${round(x(0))} ${round(top)} L ${round(x(wobble))} ${round(middle)} L ${round(x(-wobble * 0.5))} ${round(bottom)}`,
      ];
    })
    .join(' ');

  return { bark };
}

/** A smooth curve through the points (Catmull-Rom as cubic Béziers), without the leading `M`. */
function smoothThrough(points: Point[]): string {
  return points
    .slice(1)
    .map((to, k) => {
      const from = points[k]!;
      const before = points[k - 1] ?? from;
      const after = points[k + 2] ?? to;
      const c1 = { x: from.x + (to.x - before.x) / 6, y: from.y + (to.y - before.y) / 6 };
      const c2 = { x: to.x - (after.x - from.x) / 6, y: to.y - (after.y - from.y) / 6 };
      return `C ${point(c1)} ${point(c2)} ${point(to)}`;
    })
    .join(' ');
}

/** How far one branch's snow has come: branches start at different points and fill in by the end. */
const settled = (cover: number, snow: number): number => {
  const start = snow * 0.55;
  return Math.max(0, Math.min(1, (cover - start) / (1 - start)));
};

export interface SnowClump {
  d: string;
  /** The lit top of the clump; the rest of it reads as its shaded underside. */
  cap?: string;
  /** Fades as the branch turns toward the silhouette, so snow never pops in or out at the edges. */
  opacity: number;
}

/**
 * Snow belongs to the branches, so it turns with the tree: a rounded clump on each branch end. Each
 * branch starts at its own point in the season, so the tree fills in gradually.
 */
export function firSnow(
  shape: TreeShape,
  tiers: FirTier[],
  cover: number,
): Map<number, SnowClump[]> {
  const snow = new Map<number, SnowClump[]>();
  if (cover <= 0) {
    return snow;
  }

  tiers.forEach((tier, i) => {
    const tierShape = shape.tiers[tier.index];
    if (!tierShape) {
      return;
    }
    const height = tierShape.bottomY - tierShape.top.y;
    const parts: SnowClump[] = [];

    const along = (from: Point, to: Point, share: number): Point => ({
      x: from.x + (to.x - from.x) * share,
      y: from.y + (to.y - from.y) * share,
    });

    // A rounded lump on the branch: anchored on the branch's own edges, it bulges a little over them
    // and wraps just under the tip.
    const clump = (at: Point, from: Point, to: Point, thick: number, opacity: number) => {
      // A dome over the branch: steep, rounded sides and a broad top, not a peak.
      const crest = [
        from,
        ...[0.1, 0.3, 0.5, 0.7, 0.9].map((share) => {
          const x = from.x + (to.x - from.x) * share;
          const chord = from.y + (to.y - from.y) * share;
          return { x, y: chord - thick * Math.sqrt(Math.sin(Math.PI * share)) };
        }),
        to,
      ];
      // Away from the V, so the lump's belly sits slightly over the branch's edge.
      const outward = (end: Point, share: number): Point => {
        const mid = along(at, end, share);
        const span = Math.hypot(end.x - at.x, end.y - at.y) || 1;
        const normal = { x: (end.y - at.y) / span, y: -(end.x - at.x) / span };
        const sign = normal.y > 0 ? 1 : -1;
        return {
          x: mid.x + normal.x * sign * thick * 0.35,
          y: mid.y + normal.y * sign * thick * 0.35,
        };
      };
      const belly = [
        to,
        outward(to, 0.4),
        { x: at.x, y: at.y + thick * 0.15 },
        outward(from, 0.4),
        from,
      ];
      const d = `M ${point(from)} ${smoothThrough(crest)} ${smoothThrough(belly)} Z`;
      // The cap's lower edge runs a little under the crest, always above the branch's edges.
      const sunk = crest
        .slice(1, -1)
        .map((p) => ({ x: p.x, y: p.y + thick * 0.55 }))
        .reverse();
      const cap = `M ${point(from)} ${smoothThrough(crest)} ${smoothThrough([to, ...sunk, from])} Z`;
      parts.push({ d, cap, opacity });
    };

    const { edge } = tier;
    tier.tips.forEach((tip, j) => {
      if (j === 0 || j === tier.tips.length - 1) {
        return;
      }
      // The branch keeps its snow as it turns; the clump narrows with its V toward the silhouette.
      const amount = settled(cover, tip.snow);
      const fade = Math.max(0, Math.min(1, (tip.depth - 0.04) / 0.3));
      const opacity = fade * fade * (3 - 2 * fade);
      if (amount <= 0.02 || opacity <= 0.02) {
        return;
      }
      const at = edge[2 * j]!;
      // Past the notch at full snow, so neighbouring clumps join into one lumpy band.
      const reach = 0.3 + 0.8 * amount;
      const from = along(at, edge[2 * j - 1]!, reach);
      const to = along(at, edge[2 * j + 1]!, reach);
      const thick = Math.min((to.x - from.x) * 0.36, height * 0.09 * amount);
      // A V squeezed shut on one side, as the branch turns side-on, would only draw a sliver.
      if (
        Math.min(Math.hypot(from.x - at.x, from.y - at.y), Math.hypot(to.x - at.x, to.y - at.y)) <
        0.5
      ) {
        return;
      }
      clump(at, from, to, thick, opacity);
    });

    // The layer's curved sides, top (t = 0) to corner (t = 1).
    const sideOf =
      (end: Point) =>
      (t: number): Point => {
        const control = {
          x: shape.centerX + (end.x - shape.centerX) * 0.78,
          y: tierShape.top.y + height * 0.5,
        };
        return {
          x: (1 - t) ** 2 * tierShape.top.x + 2 * (1 - t) * t * control.x + t ** 2 * end.x,
          y: (1 - t) ** 2 * tierShape.top.y + 2 * (1 - t) * t * control.y + t ** 2 * end.y,
        };
      };

    // The crown wears a cap, cut from its own curved sides so it fits the tip exactly.
    if (i === 0) {
      const leftSide = sideOf(tier.edge[0]!);
      const rightSide = sideOf(tier.edge[tier.edge.length - 1]!);
      const down = 0.32 * Math.sqrt(cover);
      const steps = [0, 0.25, 0.5, 0.75, 1].map((k) => k * down);
      const rightEdge = steps.map(rightSide);
      const leftEdge = steps.map(leftSide).reverse();
      const from = rightEdge[rightEdge.length - 1]!;
      const to = leftEdge[0]!;
      // A soft, uneven hem between the two sides, a little higher in the middle.
      const hem = [0.25, 0.5, 0.75].map((share) => ({
        x: from.x + (to.x - from.x) * share,
        y:
          from.y +
          (to.y - from.y) * share -
          height *
            (0.02 + 0.012 * Math.sin(tier.rotation + share * Math.PI * 2)) *
            Math.sqrt(cover),
      }));
      parts.push({
        d:
          `M ${point(rightEdge[0]!)} ${rightEdge
            .slice(1)
            .map((p) => `L ${point(p)}`)
            .join(' ')} ` +
          `${smoothThrough([from, ...hem, to])} ${leftEdge
            .slice(1)
            .map((p) => `L ${point(p)}`)
            .join(' ')} Z`,
        opacity: 1,
      });
    }

    if (parts.length > 0) {
      snow.set(tier.index, parts);
    }
  });

  return snow;
}

/**
 * The layer an ornament's string is tied under: the topmost tier over where it was hung, when the
 * ornament at rest reaches that layer's edge. Read from the unturned tree and the string's length,
 * so turning the tree or a swinging ornament never flips it.
 */
/** How far above a layer's edge, as a share of its height, an ornament may still end and be tucked. */
const TUCK_REACH = 0.12;

export function threadCoverTier(shape: TreeShape, anchor: Point, length: number): number | null {
  const tier = shape.tiers.find((candidate) => {
    const height = candidate.bottomY - candidate.top.y;
    const across = Math.abs(anchor.x - shape.centerX);
    return (
      anchor.y >= candidate.top.y &&
      anchor.y <= candidate.bottomY &&
      across <= candidate.halfWidth * Math.min(1, (anchor.y - candidate.top.y) / (height * 0.5))
    );
  });
  // Hanging down to the zigzag of branch tips is enough: the string then runs in from among them.
  return tier && anchor.y + length > tier.bottomY - (tier.bottomY - tier.top.y) * TUCK_REACH
    ? tier.index
    : null;
}
