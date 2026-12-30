import { describe, expect, it } from 'vite-plus/test';

import { createBeatTracker, type SoundStep, STEP } from '../beatTracker';

/** Where in a beat something sounds, and in which beats of four. */
type Hit = [sound: 'kick' | 'snare' | 'hat' | 'bass' | 'chord', at: number, beats?: number[]];

/** Decibels above the background for each band, and how fast they fade per step. */
const SOUNDS = {
  kick: { bands: [48, 12, 0], fade: 1.6 },
  snare: { bands: [6, 40, 34], fade: 2.2 },
  hat: { bands: [0, 4, 30], fade: 5 },
  bass: { bands: [40, 6, 0], fade: 0.5 },
  chord: { bands: [2, 34, 6], fade: 0.7 },
} as const;

const FIRST = 130;
const UNEVEN = 20;

/** What is left of each hit's decibels. */
const COMPRESSED = 0.13;

/** `uneven`: how far from its place a hit may fall, in ms. */
const music = (bpm: number, seconds: number, hits: Hit[], uneven = 0): SoundStep[] => {
  const beat = 60_000 / bpm;
  const steps = Array.from({ length: seconds * 100 }, () => [-60, -60, -60]);
  for (let index = 0; FIRST + index * beat < seconds * 1000; index++) {
    for (const [sound, at, beats] of hits) {
      if (beats && !beats.includes(index % 4)) continue;
      const { bands, fade } = SOUNDS[sound];
      const off = uneven * Math.sin((index + at) * 7.3);
      const from = Math.round((FIRST + (index + at) * beat + off) / STEP);
      bands.forEach((level, band) => {
        for (let i = 0; level - i * fade > 0 && steps[from + i]; i++) {
          const step = steps[from + i]!;
          step[band] = Math.max(step[band]!, -60 + level - i * fade);
        }
      });
    }
  }
  return steps as unknown as SoundStep[];
};

/** The share of beats after the first ten seconds that it places within 70 ms of a real one. */
const onTheBeat = (steps: SoundStep[], bpm: number) => {
  const tracker = createBeatTracker();
  const beat = 60_000 / bpm;
  let right = 0;
  let looks = 0;
  steps.forEach((step, index) => {
    tracker.push(step);
    const found = tracker.beat();
    if (index < 1000 || index % 50 || !found) return;
    looks++;
    const next = found.at + Math.ceil((tracker.heard - found.at) / found.period) * found.period;
    const off = (next - FIRST) / beat;
    if (Math.abs(off - Math.round(off)) * beat <= 70) right++;
  });
  return { share: right / looks, beat: tracker.beat()! };
};

const RHYTHMS: [name: string, bpm: number, hits: Hit[]][] = [
  [
    'house with its bass off the beat',
    124,
    [
      ['kick', 0],
      ['hat', 0.5],
      ['bass', 0.5],
      ['snare', 0, [1, 3]],
    ],
  ],
  [
    'rock with a backbeat',
    118,
    [
      ['kick', 0, [0, 2]],
      ['kick', 0.5, [2]],
      ['snare', 0, [1, 3]],
      ['hat', 0],
      ['hat', 0.5],
    ],
  ],
  [
    'syncopated hip-hop',
    92,
    [
      ['kick', 0, [0]],
      ['kick', 0.75, [0]],
      ['kick', 0.5, [2]],
      ['snare', 0, [1, 3]],
      ['hat', 0],
      ['hat', 0.25],
      ['hat', 0.5],
      ['hat', 0.75],
    ],
  ],
  [
    'drum and bass',
    174,
    [
      ['kick', 0, [0]],
      ['kick', 0.5, [2]],
      ['snare', 0, [1, 3]],
      ['hat', 0],
      ['hat', 0.5],
    ],
  ],
  ['a guitar alone', 84, [['chord', 0]]],
];

describe('createBeatTracker', () => {
  it.each(RHYTHMS)('finds the beat of %s', (_, bpm, hits) => {
    const { share, beat } = onTheBeat(music(bpm, 30, hits), bpm);
    expect(share).toBeGreaterThanOrEqual(0.9);
    expect(beat.confidence).toBeGreaterThan(0.6);
    // Half as fast is still on the beat.
    const beats = beat.period / (60_000 / bpm);
    expect(Math.abs(beats - Math.round(beats))).toBeLessThan(0.02);
  });

  it('is sure of a soft groove that the radio has compressed', () => {
    const [, bpm, hits] = RHYTHMS[2]!;
    const tracker = createBeatTracker();
    for (const step of music(bpm, 30, hits)) {
      const [low, mid, high] = step.map((level) => -20 + (level + 60) * COMPRESSED);
      tracker.push([low!, mid!, high!]);
    }
    expect(60_000 / tracker.beat()!.period).toBeCloseTo(bpm, 0);
    expect(tracker.beat()!.confidence).toBeGreaterThan(0.6);
  });

  it('is sure of a drummer who is not as even as a machine', () => {
    const [, bpm, hits] = RHYTHMS[2]!;
    const { share, beat } = onTheBeat(music(bpm, 30, hits, UNEVEN), bpm);
    expect(share).toBeGreaterThanOrEqual(0.9);
    expect(beat.confidence).toBeGreaterThan(0.6);
  });

  it('is not sure of music without a beat', () => {
    const tracker = createBeatTracker();
    for (let i = 0; i < 3000; i++) {
      const swell = 3 * Math.sin(i / 130) + Math.sin(i * 1.7) + Math.sin(i * 0.61);
      tracker.push([-40 + swell, -35 - swell, -55 + swell]);
    }
    expect(tracker.beat()?.confidence ?? 0).toBeLessThan(0.3);
  });

  it('moves on to the tempo of the next song, unsure in between', () => {
    const tracker = createBeatTracker();
    const [, , house] = RHYTHMS[0]!;
    const [, , hipHop] = RHYTHMS[2]!;
    for (const step of music(124, 20, house)) tracker.push(step);
    let least = 1;
    for (const step of music(92, 20, hipHop)) {
      tracker.push(step);
      least = Math.min(least, tracker.beat()!.confidence);
    }
    expect(60_000 / tracker.beat()!.period).toBeCloseTo(92, 0);
    expect(tracker.beat()!.confidence).toBeGreaterThan(0.6);
    expect(least).toBeLessThan(0.5);
  });

  it('nods to the next song within seconds, but keeps the tempo through a break', () => {
    const rock = RHYTHMS[1]![2];
    const tracker = createBeatTracker();
    for (const step of music(118, 40, rock)) tracker.push(step);
    for (const step of music(118, 8, [['hat', 0.5]])) tracker.push(step);
    expect(60_000 / tracker.beat()!.period).toBeCloseTo(118, 0);

    for (const step of music(118, 20, rock)) tracker.push(step);
    for (const step of music(100, 6, rock)) tracker.push(step);
    expect(60_000 / tracker.beat()!.period).toBeCloseTo(100, 0);
  });

  it('keeps the beat through a short gap, and forgets it when reset', () => {
    const tracker = createBeatTracker();
    const steps = music(124, 30, RHYTHMS[0]![2]);
    steps.forEach((step, i) => tracker.push(i > 1500 && i < 1580 ? null : step));
    const beat = 60_000 / 124;
    const off = (tracker.beat()!.at - FIRST) / beat;
    expect(Math.abs(off - Math.round(off)) * beat).toBeLessThan(70);

    tracker.reset();
    expect(tracker.beat()).toBeNull();
  });
});
