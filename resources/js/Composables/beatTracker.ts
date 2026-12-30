/** How long one step of sound is, in ms. */
export const STEP = 10;

/** Loudness of one step, in decibels: the kick and the bass, voices and snares, hi-hats. */
export type SoundStep = readonly [low: number, mid: number, high: number];

export interface Beat {
  /** From one beat to the next, in ms. */
  period: number;
  /** When a beat fell or will fall, in ms since the tracker's first step. */
  at: number;
  /** 0–1: how clear the beat is. */
  confidence: number;
}

/** In steps: how much is remembered, how much is needed first, and how often it is looked at again. */
const MEMORY = 1600;
const ENOUGH = 300;
const EVERY = 50;
const FADE = 1000;

/** How much a step of each age still counts. */
const FADED = Float32Array.from({ length: MEMORY }, (_, age) => Math.exp(-age / FADE));

/** The longest repetition that can be judged, as a share of what is remembered. */
const FITS = 0.8;

/** In steps, 60 to 182 beats a minute. */
const SHORTEST = 33;
const LONGEST = 100;

/**
 * What a sound says about the tempo, and about where the beat is: the radio's compression flattens the bass most,
 * and hi-hats like to fall between the beats.
 */
const FOR_TEMPO = [0.5, 1, 1] as const;
const FOR_PLACE = [2.5, 1, 0.15] as const;

/** How much a hit counts in the steps around it: people don't play as evenly as machines. */
const LOOSELY = [1 / 9, 2 / 9, 3 / 9, 2 / 9, 1 / 9] as const;

/** Sounds this far below the loudest are silence, and a rise beyond this says no more, in decibels. */
const FLOOR = 50;
const LOUDEST_RISE = 18;

/** Tempos this close are the same one, and how often a different one must win to replace it. */
const SAME = 0.04;
const WINS = 5;

/**
 * A new song is noticed in what was heard last, in steps, long before it outweighs the old one. The old is forgotten
 * once its tempo explains less than this share of the recent repetition, this many times in a row: with more, real
 * music keeps being taken for a new song in its breaks. The new song must repeat itself at least `ANEW`, or a few
 * regular words would count as one.
 */
const RECENT = 500;
const EXPLAINS = 0.15;
const SURPRISES = 4;
const ANEW = 0.2;

/** How much the present tempo is favoured once the memory is full. */
const HOLD = 0.4;

/**
 * Further than this share of a beat is another place. Many songs are nearly as strong between the beats, and
 * whoever nods along doesn't swap: another place must be this much stronger, this many times in a row.
 */
const ELSEWHERE = 0.15;
const STRONGER = 1.15;
const MOVES = 6;

/** Music tends to sound halfway between its beats as well, but less a quarter away from them. */
const HALFWAY = 0.6;

/**
 * From where to where a beat grows clear: how much the music repeats itself after one, two and four of them, and
 * how strong it is, as `FOR_PLACE` weighs it. Speech doesn't repeat, though it is stronger than a soft song the
 * radio has compressed. Music that only swells repeats, but is weak.
 */
const REPEATS = [0.08, 0.16] as const;
const STRENGTH = [0.48, 0.6] as const;

const clearness = (value: number, [from, to]: readonly [number, number]) =>
  Math.min(1, Math.max(0, (value - from) / (to - from)));

const between = (values: Float32Array, at: number) => {
  const index = Math.floor(at);
  const share = at - index;
  return (values[index] ?? 0) * (1 - share) + (values[index + 1] ?? 0) * share;
};

interface Found {
  /** In steps, like `age`: how long before the newest step a beat fell. */
  length: number;
  age: number;
  repeats: number;
  strength: number;
}

/** The shortest way from one place in the beat to another. */
const apart = (steps: number, length: number) => steps - Math.round(steps / length) * length;

/** Finds the beat of music step by step, and says where the next ones will fall. */
export function createBeatTracker() {
  const tempo = new Float32Array(MEMORY);
  const place = new Float32Array(MEMORY);
  const repeats = new Float32Array(LONGEST * 4 + 2);
  let recent: SoundStep[] = [];
  let latest: number[] = LOOSELY.map(() => 0);
  let loudest = [-Infinity, -Infinity, -Infinity];
  let count = 0;
  let filled = 0;
  let period = 0;
  let at = 0;
  let confidence = 0;
  let rival = 0;
  let wins = 0;
  let moves = 0;
  let surprises = 0;

  function reset() {
    recent = [];
    latest = LOOSELY.map(() => 0);
    loudest = [-Infinity, -Infinity, -Infinity];
    filled = 0;
    period = 0;
    confidence = 0;
    rival = 0;
    wins = 0;
    moves = 0;
    surprises = 0;
  }

  function rises(step: SoundStep): SoundStep {
    recent.push(step);
    if (recent.length > 4) recent.shift();
    const hits = step.map((level, band) => {
      loudest[band] = Math.max(level, (loudest[band] ?? level) - 0.01);
      if (recent.length < 4) return 0;
      const floor = loudest[band]! - FLOOR;
      const [a, b, c, d] = recent.map((other) => Math.max(floor, other[band]!)) as [
        number,
        number,
        number,
        number,
      ];
      return Math.min(LOUDEST_RISE, Math.max(0, (c + d - a - b) / 2)) / LOUDEST_RISE;
    });
    return [hits[0]!, hits[1]!, hits[2]!];
  }

  /** The best place for a beat of this length, in steps before the newest, and how far it stands out. */
  function placeOf(length: number, span: number, around?: number) {
    let total = 0;
    let weights = 0;
    for (let age = 0; age < span; age++) {
      const weight = FADED[Math.floor(age)]!;
      total += place[MEMORY - 1 - age]! * weight;
      weights += weight;
    }
    const mean = total / weights;
    const strengths: number[] = [];
    for (let first = 0; first < length; first++) {
      let sum = 0;
      let weight = 0;
      for (let age = first; age < span - 1; age += length) {
        const index = MEMORY - 1 - Math.round(age);
        const share = FADED[Math.floor(age)]!;
        sum += share * Math.max(place[index]!, place[index - 1] ?? 0, place[index + 1] ?? 0);
        weight += share;
      }
      strengths.push(sum / weight);
    }

    let best = { age: 0, contrast: 0, strength: 0, score: 0 };
    strengths.forEach((strength, first) => {
      if (around !== undefined && Math.abs(apart(first - around, length)) > length * ELSEWHERE) {
        return;
      }
      const halfway = strengths[Math.round(first + length / 2) % strengths.length]!;
      const score = strength + HALFWAY * halfway;
      if (score > best.score) {
        best = { age: first, strength, score, contrast: score / (1 + HALFWAY) / (mean + 0.01) };
      }
    });
    return best;
  }

  /** Slow music's four beats may not fit in what has been heard yet, which mustn't count against it. */
  function repeatsAfter(length: number, span: number) {
    const lags = [length, 2 * length, 4 * length].filter((lag) => lag < span * FITS - 1);
    return lags.reduce((sum, lag) => sum + between(repeats, lag), 0) / lags.length;
  }

  /** The tempo and the place that suit the last `span` steps best. */
  function analyse(span: number, hold: number): Found | null {
    const from = MEMORY - span;
    let mean = 0;
    for (let i = from; i < MEMORY; i++) mean += tempo[i]!;
    mean /= span;
    let power = 1e-3;
    for (let i = from; i < MEMORY; i++) power += (tempo[i]! - mean) ** 2;
    for (let lag = SHORTEST - 1; lag < repeats.length; lag++) {
      let sum = 0;
      for (let i = from + lag; i < MEMORY; i++)
        sum += (tempo[i]! - mean) * (tempo[i - lag]! - mean);
      repeats[lag] = lag < span * FITS ? (sum / power) * (span / (span - lag)) : 0;
    }

    const candidates: { length: number; score: number }[] = [];
    let previous = -Infinity;
    let rising = false;
    for (let length = SHORTEST; length <= LONGEST; length += 0.25) {
      const usual = Math.exp(-0.5 * (Math.log2(6000 / length / 115) / 0.8) ** 2);
      const score = repeatsAfter(length, span) * usual;
      if (score < previous && rising) candidates.push({ length: length - 0.25, score: previous });
      rising = score > previous;
      previous = score;
    }
    candidates.sort((one, other) => other.score - one.score);

    let best = { length: 0, score: 0, age: 0, strength: 0 };
    for (const { length, score } of candidates.slice(0, 6)) {
      const found = placeOf(length, span);
      const total = Math.max(0, score) * found.contrast * (isPresent(length) ? 1 + hold : 1);
      if (total > best.score) {
        best = { length, score: total, age: found.age, strength: found.strength };
      }
    }
    return best.length ? { ...best, repeats: repeatsAfter(best.length, span) } : null;
  }

  const isPresent = (length: number) => period > 0 && Math.abs(length / period - 1) < SAME;

  function noticeNewSong() {
    if (!period || filled < RECENT * 1.5) return;
    const found = analyse(RECENT, 0);
    const surprised =
      found !== null &&
      !isPresent(found.length) &&
      found.repeats > ANEW &&
      repeatsAfter(period, RECENT) < found.repeats * EXPLAINS;
    surprises = surprised ? surprises + 1 : 0;
    if (surprises < SURPRISES) return;
    filled = RECENT;
    period = 0;
    wins = 0;
    moves = 0;
    surprises = 0;
  }

  function look() {
    noticeNewSong();
    const found = analyse(filled, HOLD * (filled / MEMORY));
    if (found) settle(found);
    else confidence *= 0.7;
  }

  function settle(best: Found) {
    const same = isPresent(best.length);
    const newest = count - 1;
    if (!period || (!same && Math.abs(best.length / rival - 1) < SAME && ++wins >= WINS)) {
      period = best.length;
      at = newest - best.age - 1.5;
      wins = 0;
    } else if (same) {
      wins = 0;
      period += (best.length - period) * 0.3;
      const here = placeOf(period, filled, newest - 1.5 - at);
      const anywhere = placeOf(period, filled);
      moves = anywhere.score > here.score * STRONGER ? moves + 1 : 0;
      const moving = moves >= MOVES;
      const off = apart(newest - 1.5 - (moving ? anywhere : here).age - at, period);
      at += moving ? off : off * 0.4;
      if (moving) moves = 0;
    } else if (Math.abs(best.length / rival - 1) >= SAME) {
      wins = 1;
    }
    rival = best.length;
    const clear =
      wins || surprises > 1
        ? 0
        : Math.min(
            (filled - ENOUGH) / ENOUGH,
            clearness(best.repeats, REPEATS),
            clearness(best.strength, STRENGTH),
          );
    // Slowly up and quickly down: speech can seem regular for a moment.
    confidence += (clear - confidence) * (clear > confidence ? 0.2 : 0.4);
  }

  return {
    /** The next step of sound; `null` for one that was missed. Returns how hard each band hit in it, 0–1. */
    push(step: SoundStep | null): SoundStep {
      count++;
      const values = step ? rises(step) : ([0, 0, 0] as const);
      if (!step) recent = [];
      tempo.copyWithin(0, 1);
      place.copyWithin(0, 1);
      latest.push(values.reduce<number>((sum, value, band) => sum + value * FOR_TEMPO[band]!, 0));
      latest.shift();
      // Two steps late, which doesn't matter for the time between beats.
      tempo[MEMORY - 1] = LOOSELY.reduce<number>((sum, share, i) => sum + share * latest[i]!, 0);
      // The root: a softer sound on every beat says more than a loud one on some.
      place[MEMORY - 1] = Math.sqrt(
        values.reduce<number>((sum, value, band) => sum + value * FOR_PLACE[band]!, 0),
      );
      filled = Math.min(MEMORY, filled + 1);
      if (filled >= ENOUGH && count % EVERY === 0) look();
      return values;
    },
    reset,
    /** `null` until there is something to go by. */
    beat(): Beat | null {
      return period ? { period: period * STEP, at: at * STEP, confidence } : null;
    },
    /** How much sound it has been given, in ms. */
    get heard() {
      return count * STEP;
    },
  };
}
