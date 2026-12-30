import type { Beat } from './beatTracker';

export interface TurtleNod {
  /** 0–1, how far the head is down. */
  nod: number;
  /** 0–1, a flash on each nod that is gone before the next. 0 while the turtle only sways. */
  light: number;
  /** Whether it knows the beat, rather than swaying without one. */
  nodding: boolean;
}

/** Faster than this it nods to every second beat, until the music is slower again; in ms between beats. */
const HALVE_BELOW = 60_000 / 140;
const WHOLE_ABOVE = 60_000 / 132;

/** How clear the beat must be to start nodding, and to go on. Speech can seem regular up to about 0.45. */
const START = 0.6;
const GO_ON = 0.3;

/** How long the head takes to go down, in ms and at most as a share of a nod. It ends on the beat; the way up is slower. */
const DOWN = 170;
const MOST_DOWN = 0.38;

/** How long the light takes to come, just before the beat, and to fade, in ms. */
const LIGHT_UP = 45;
const LIGHT_FADE = 240;

/** Without a clear beat: a slow, shallow sway, in ms and as a share of a nod. */
const SWAY = 4200;
const SWAY_DEPTH = 0.3;

/** In ms: how softly it moves between nodding and swaying, and how fast it catches up with a corrected beat. */
const BLEND = 700;
const CATCH_UP = 250;

const ease = (share: number) => share * share * (3 - 2 * share);

/** 1 on the beat, at 0 and at 1. It falls faster and faster, like a head giving in to the beat. */
function headAt(phase: number, length: number) {
  const down = Math.min(MOST_DOWN, DOWN / length);
  return phase > 1 - down ? ((phase - 1 + down) / down) ** 2 : 1 - ease(phase / (1 - down));
}

const lightAt = (phase: number, length: number) =>
  Math.max(1 - ((1 - phase) * length) / LIGHT_UP, Math.exp((-phase * length) / LIGHT_FADE));

/**
 * Turns the beat, frame by frame, into the turtle's nod. It is lowest on the beat, so it has to start before it:
 * answering a sound that was already heard always comes late.
 */
export function createTurtleNod() {
  let nodding = false;
  let halved = false;
  let share = 0;
  let phase = 0;
  let swayed = 0;
  let length = 1000;

  /** `now` is on the beat's own clock, in ms. */
  return (beat: Beat | null, now: number, delta: number): TurtleNod => {
    nodding = beat !== null && beat.confidence > (nodding ? GO_ON : START);
    if (beat) {
      if (beat.period < HALVE_BELOW) halved = true;
      else if (beat.period > WHOLE_ABOVE) halved = false;

      const beats = (now - beat.at) / beat.period;
      const every = halved ? 2 : 1;
      length = beat.period * every;
      phase += delta / length;
      // To the nearest beat, so a nod to every second one keeps to those it has begun with.
      const off = beats / every - phase;
      const nearest = off - Math.round(off * every) / every;
      phase += share < 0.05 ? nearest : nearest * (1 - Math.exp(-delta / CATCH_UP));
    }
    share += ((nodding ? 1 : 0) - share) * (1 - Math.exp(-delta / BLEND));
    swayed = (swayed + delta / SWAY) % 1;

    const turn = Math.floor(phase);
    const sway = (1 - share) * SWAY_DEPTH * (0.5 - 0.5 * Math.cos(swayed * 2 * Math.PI));
    return {
      nod: share * headAt(phase - turn, length) + sway,
      light: share * lightAt(phase - turn, length),
      nodding,
    };
  };
}
