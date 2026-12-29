/** One turn of the sky in quiet mode, in ms: the colour goes there and back, and splits in two once. */
export const SKY_TURN = 120_000;

/** Blue to pink around violet: never to green, nor to red, which reads as a warning. */
const HUE = { middle: 280, reach: 40 };

/** When in a turn the colour is split, and how long it takes to part and to merge. */
const SPLIT = { from: 60_000, to: 90_000, ease: 7_000 };

export function skyHue(time: number): number {
  return HUE.middle + HUE.reach * Math.sin((time / SKY_TURN) * 2 * Math.PI);
}

/** The dark sky stays blue: over so dark a scene, 215 already looks green, and 280 violet. */
export function nightHue(time: number): number {
  return 247 + 13 * Math.sin((time / SKY_TURN) * 2 * Math.PI);
}

/** 0 is one colour in the middle, 1 is two side by side. */
export function skySplit(time: number): number {
  const now = time % SKY_TURN;
  const share = Math.min((now - SPLIT.from) / SPLIT.ease, (SPLIT.to - now) / SPLIT.ease);
  const part = Math.min(1, Math.max(0, share));
  return part * part * (3 - 2 * part);
}

/** How slowly a side goes dark, in ms, so it breathes rather than flashes. */
const AFTERGLOW = 450;

/**
 * Turns the turtle's nod, frame by frame, into the light of the left and the right side. As one colour
 * both light up together; the further they part, the more they take turns, beat by beat.
 */
export function createSkyBeat() {
  const light: [number, number] = [0, 0];
  let side = 0;
  let last = 0;
  let rising = false;

  return (nod: number, delta: number, split: number): readonly [number, number] => {
    if (nod > last && !rising) side = 1 - side;
    if (nod !== last) rising = nod > last;
    last = nod;

    for (const index of [0, 1] as const) {
      const share = index === side ? 1 : 1 - split;
      light[index] = Math.max(nod * share, light[index] * Math.exp(-delta / AFTERGLOW));
    }
    return light;
  };
}
