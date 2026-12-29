/** Rows by depth: how far their tips go next to the nearest one's, and how long one sway takes, in ms. The farthest stands still. */
const ROWS: Record<number, { share: number; period: number } | undefined> = {
  1: { share: 1, period: 11_000 },
  2: { share: 0.5, period: 14_000 },
};

/** The firs have stepped forward by then (`ForestBackdrop`'s own transition), and start without a jerk. */
const START = 12_000;
const EASE_IN = 8_000;

/** How far the nearest tips go to each side, in px, by the wind in m/s: never quite still, never a storm. */
export function swayReach(wind: number): number {
  return Math.min(3, 0.75 + Math.max(0, wind) * 0.25);
}

/** Where the tips of one of a row's two groups are after `time` ms of quiet, in px. */
export function tipShift(depth: number, group: number, time: number, wind: number): number {
  const row = ROWS[depth];
  if (!row || time <= START) return 0;
  const begun = Math.min(1, (time - START) / EASE_IN);
  // The second group is a little slower, so neighbours drift in and out of step.
  const turn = ((time - START) / (row.period * (1 + group * 0.17))) * 2 * Math.PI;
  // A slower wave over the first keeps it from ticking like a clock.
  const wave = 0.75 * Math.sin(turn + group * 2) + 0.25 * Math.sin(turn * 0.37 + depth);
  return swayReach(wind) * row.share * begun * begun * (3 - 2 * begun) * wave;
}
