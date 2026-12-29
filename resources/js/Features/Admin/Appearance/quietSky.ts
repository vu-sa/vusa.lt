/** One turn of the light sky in quiet mode, in ms: its colour splits in two once. */
export const SKY_TURN = 120_000;

/** When in a turn the colour is split, and how long it takes to part and to merge. */
const SPLIT = { from: 60_000, to: 90_000, ease: 7_000 };

/** 0 is one colour in the middle, 1 is two side by side. */
export function skySplit(time: number): number {
  const now = time % SKY_TURN;
  const share = Math.min((now - SPLIT.from) / SPLIT.ease, (SPLIT.to - now) / SPLIT.ease);
  const part = Math.min(1, Math.max(0, share));
  return part * part * (3 - 2 * part);
}

/** How slowly a side goes dark, in ms: dark again before the next beat, or nothing would seem to flash. */
const AFTERGLOW = 240;

/**
 * Turns the flash of each nod, frame by frame, into the light of the left and the right side. As one colour
 * both light up together; the further they part, the more they take turns, beat by beat.
 */
export function createSkyBeat() {
  const light: [number, number] = [0, 0];
  let side = 0;
  let last = 0;
  let rising = false;

  return (flash: number, delta: number, split: number): readonly [number, number] => {
    if (flash > last && !rising) side = 1 - side;
    if (flash !== last) rising = flash > last;
    last = flash;

    for (const index of [0, 1] as const) {
      const share = index === side ? 1 : 1 - split;
      light[index] = Math.max(flash * share, light[index] * Math.exp(-delta / AFTERGLOW));
    }
    return light;
  };
}
