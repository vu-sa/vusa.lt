import { seededRandom } from '@/Utils/seededRandom';

export interface Bend {
  from: [number, number];
  control: [number, number];
  to: [number, number];
}

/** Drawn reaching in from the right and mirrored, so it comes from the top-left corner. */
export const STEM_BEND: Bend = { from: [330, -6], control: [210, 10], to: [60, 34] };
export const TWIG_BEND: Bend = { from: [250, 6], control: [226, 24], to: [200, 40] };

export const along = ({ from, control, to }: Bend, t: number): [number, number] => [
  (1 - t) ** 2 * from[0] + 2 * (1 - t) * t * control[0] + t ** 2 * to[0],
  (1 - t) ** 2 * from[1] + 2 * (1 - t) * t * control[1] + t ** 2 * to[1],
];

const pathOf = (bend: Bend) =>
  `M ${bend.from.join(' ')} Q ${bend.control.join(' ')} ${bend.to.join(' ')}`;
export const STEM = pathOf(STEM_BEND);
export const TWIG = pathOf(TWIG_BEND);

/** Needles on both sides of a branch, swept toward its tip and shorter near it. */
const needlesOn = (bend: Bend, count: number, length: number, random: () => number) =>
  Array.from({ length: count }, (_, i) => {
    const t = i / count;
    const [x, y] = along(bend, t);
    const [nx, ny] = along(bend, Math.min(1, t + 0.01));
    const heading = Math.atan2(ny - y, nx - x);
    const reach = length * (1 - t * 0.55) * (0.8 + random() * 0.4);
    return [-1, 1].map((side) => {
      const angle = heading + side * (0.75 + random() * 0.25);
      return {
        x1: x,
        y1: y,
        x2: x + Math.cos(angle) * reach,
        y2: y + Math.sin(angle) * reach + 3,
        tone: (['deep', 'mid', 'mid', 'light'] as const)[Math.floor(random() * 4)] ?? 'mid',
      };
    });
  }).flat();

const random = seededRandom(1225);
export const NEEDLES = [
  ...needlesOn(STEM_BEND, 70, 20, random),
  ...needlesOn(TWIG_BEND, 16, 12, random),
];
