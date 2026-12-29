import { createBeatTracker, type SoundStep, STEP } from '@/Composables/beatTracker';
import { createTurtleNod } from '@/Composables/turtleNod';
import type { MusicFrame, Sound } from '@/Composables/useStartFm';

/** Rock with a backbeat: sixteenths of a bar that hit, how loud in each band above the background, and how fast it fades per step. */
const DRUMS = [
  { at: [0, 8, 10], bands: [46, 10, 0], fade: 1.6 },
  { at: [4, 12], bands: [6, 40, 34], fade: 2.2 },
  { at: [0, 2, 4, 6, 8, 10, 12, 14], bands: [0, 4, 26], fade: 4 },
];
const BACKGROUND = -62;

/** What the radio's `readMusic` gives, for a rhythm made up on the spot and heard by the real tracker. */
export function mockMusic(bpm = 104): () => MusicFrame {
  const sixteenth = 60_000 / bpm / 4;
  const tracker = createBeatTracker();
  const nextNod = createTurtleNod();
  let step = 0;

  const levelAt = (time: number): SoundStep => {
    const level = [0, 1, 2].map((band) => {
      const loudest = DRUMS.flatMap(({ at, bands, fade }) =>
        at.map((place) => {
          const bar = sixteenth * 16;
          const since = (((time - place * sixteenth) % bar) + bar) % bar;
          return (bands[band] ?? 0) - (since / STEP) * fade;
        }),
      );
      return BACKGROUND + Math.max(0, ...loudest) + Math.random() * 2;
    });
    return [level[0]!, level[1]!, level[2]!];
  };
  const hear = (): Sound => {
    const levels = levelAt(step++ * STEP);
    const hits = tracker.push(levels);
    return { at: tracker.heard, levels, hits };
  };

  // As if it had played for a while already.
  while (step * STEP < 16_000) hear();
  const begun = performance.now() - step * STEP;
  let last: MusicFrame | null = null;
  let readAt = performance.now();

  return () => {
    const time = performance.now();
    if (last && time - readAt < 4) return last;
    const now = time - begun;
    const sounds: Sound[] = [];
    while ((step + 1) * STEP <= now) sounds.push(hear());
    const beat = tracker.beat();
    last = { ...nextNod(beat, now, Math.min(100, time - readAt)), now, sounds, beat };
    readAt = time;
    return last;
  };
}
