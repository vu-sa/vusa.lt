/** How long a star goes on shining, in ms. */
const SHINE = 420;

/** How hard the hi-hat must hit, how many stars answer, and how soon others may, in ms. */
const HIT = 0.35;
const AT_ONCE = 3;
const PAUSE = 110;

/** Lights a few stars with each hi-hat, never one that still shines. Returns how brightly each does, 0–1. */
export function createTwinkling(count: number, random: () => number = Math.random) {
  const shine = Array.from({ length: count }, () => 0);
  let since = Infinity;

  return (high: number, delta: number): readonly number[] => {
    since += delta;
    shine.forEach((level, star) => {
      shine[star] = level < 0.02 ? 0 : level * Math.exp(-delta / SHINE);
    });
    if (high >= HIT && since >= PAUSE) {
      since = 0;
      for (let i = 0; i < AT_ONCE; i++) {
        const star = Math.floor(random() * count);
        if (shine[star]! < 0.2) shine[star] = Math.min(1, 0.5 + high / 2);
      }
    }
    return shine;
  };
}
