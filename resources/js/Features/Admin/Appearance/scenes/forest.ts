import { seededRandom } from '@/Utils/seededRandom';

export interface ForestRow {
  /** 1 is the nearest. */
  depth: number;
  /** Every other fir: the two groups sway apart. */
  paths: [string, string];
  opacity: number;
  base: number;
  height: number;
  /** The snowy hill they stand on. */
  hill: string;
  /** What the firs throw towards us, lit from behind. Flat, like all here: gradients and clips made each flash of the night cost far more. */
  shadows: string;
}

export const FOREST_BOX = { viewBox: '0 0 1600 900', preserveAspectRatio: 'xMidYMax slice' };

/** What the firs turn to in quiet mode at night: the farthest row in haze, the nearest black. */
export const NIGHT_FIRS: Record<number, string> = {
  3: 'oklch(0.24 0.05 var(--song-hue))',
  2: 'oklch(0.18 0.045 var(--song-hue))',
  1: 'oklch(0.11 0.015 var(--song-hue))',
};

/** The snow of a quiet night: always lighter than the firs on it, and hazier with distance. */
export const NIGHT_HILLS: Record<number, string> = {
  3: 'oklch(0.28 0.045 var(--song-hue))',
  2: 'oklch(0.25 0.044 var(--song-hue))',
  1: 'oklch(0.2 0.036 var(--song-hue))',
};

/** Mist at the feet of the farther rows on a quiet night: its colour, how thick it gets, and how far up it reaches. */
export const NIGHT_MIST = { color: 'oklch(0.29 0.05 var(--song-hue))', opacity: 0.6 };
export const MIST_REACH = 56;

const random = seededRandom(1224);

/** A gentle line of snow around `base`, different for each row. */
const crest = (x: number, depth: number, base: number): number =>
  base +
  (12 - depth * 2) *
    (0.65 * Math.sin(x / (250 - depth * 35) + depth * 2.1) +
      0.35 * Math.sin(x / (97 - depth * 12) + depth));

/** One small fir: three stacked triangles, `height` tall, the lowest standing on the `ground` at both its ends. */
const fir = (x: number, ground: (x: number) => number, height: number): string => {
  const base = ground(x);
  const width = height * 0.42;
  const tiers = [0, 0.3, 0.55].map((rise, i) => {
    const bottom = base - height * rise;
    const top = bottom - height * (0.5 - i * 0.04);
    const half = width * (1 - i * 0.24);
    const [left, right] = i === 0 ? [ground(x - half), ground(x + half)] : [bottom, bottom];
    return `M ${(x - half).toFixed(1)} ${left.toFixed(1)} L ${x.toFixed(1)} ${top.toFixed(1)} L ${(x + half).toFixed(1)} ${right.toFixed(1)} Z`;
  });
  return tiers.join(' ');
};

const row = (
  depth: number,
  base: number,
  minHeight: number,
  maxHeight: number,
  spacing: number,
  opacity: number,
): ForestRow => {
  const paths: [string, string] = ['', ''];
  const ground = (x: number) => crest(x, depth, base);
  let shadows = '';
  let group: 0 | 1 = 0;
  for (let x = -40 + random() * spacing; x < 1640; x += spacing * (0.6 + random() * 0.8)) {
    const height = minHeight + random() * (maxHeight - minHeight);
    // Each a little farther down the slope than the crest.
    const down = 1 + random() * 5;
    paths[group] += `${fir(x, (at) => ground(at) + down, height)} `;
    // Only in front of the fir: daytime ones are too pale to hide what lies behind them.
    const [left, right] = [x - height * 0.38, x + height * 0.38];
    const [from, to] = [ground(left) + down, ground(right) + down];
    const low = height * 0.09;
    shadows += `M ${left.toFixed(1)} ${from.toFixed(1)} L ${right.toFixed(1)} ${to.toFixed(1)} C ${right.toFixed(1)} ${(to + low).toFixed(1)} ${left.toFixed(1)} ${(from + low).toFixed(1)} ${left.toFixed(1)} ${from.toFixed(1)} Z `;
    group = group === 0 ? 1 : 0;
  }
  const line = Array.from({ length: 82 }, (_, i) => {
    const x = i * 20 - 10;
    return `L ${x} ${ground(x).toFixed(1)}`;
  }).join(' ');
  const hill = `M -10 920 ${line} L 1610 920 Z`;
  return { depth, paths, opacity, base, height: maxHeight, hill, shadows };
};

export const forestRows = [
  row(3, 736, 50, 95, 38, 0.05),
  row(2, 790, 80, 140, 60, 0.065),
  row(1, 854, 120, 210, 95, 0.08),
];

export const forestStars = Array.from({ length: 40 }, () => ({
  x: random() * 1600,
  y: random() * 520,
  r: 0.8 + random() * 1.4,
  opacity: 0.25 + random() * 0.45,
}));
