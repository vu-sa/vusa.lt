import { shallowRef } from 'vue';

import { type SoundStep, STEP } from './beatTracker';

export interface AudioLevels {
  /** Low to high, each 0–1. */
  bars: number[];
}

/** Sound since the last time it was asked for. */
export interface SoundSteps {
  steps: SoundStep[];
  /** How many steps before them were missed. */
  missed: number;
  /** In ms: what has been played since the last whole step, less what is still on its way to the ear. */
  since: number;
}

/** FFT bins of about 47 Hz each, low to high. */
const BANDS = [
  [1, 4],
  [5, 14],
  [15, 50],
  [51, 150],
] as const;
export const BAR_COUNT = BANDS.length;

/** Shares of the analyser's decibel scale: how far below the recent peak still shows, and what counts as silence. */
const RANGE = 0.35;
const QUIET = 0.3;
const PEAK_FADE_PER_SECOND = 0.03;

/** The analyser's own smoothing works per read, so the frame rate would decide how much the levels blur. */
const BLUR = 33;

/** The kick and the bass, voices and snares, hi-hats: see `SoundStep`. Below 8 kHz a voice hides the hi-hats. */
const FILTERS = [
  { type: 'lowpass', frequency: 120, Q: 0 },
  { type: 'bandpass', frequency: 1000, Q: 0.5 },
  { type: 'highpass', frequency: 8000, Q: 0 },
] as const;

/** Samples kept for the steps, about 85 ms: enough for a late frame. */
const KEPT = 4096;

/** A headset may say it lags by more, but then the number is wrong. */
const MOST_LATENCY = 0.5;

/** How long a stopped context may take to come back before the sound leaves it, in ms. */
const RECOVERY = 2000;

/** How often to listen for the first sound, in ms. */
const LISTEN_EVERY = 400;

/**
 * Reads how loud an `<audio>` element is. Once connected, its sound reaches the speakers only through the
 * `AudioContext`, for good: `onLost` asks for a new element when that context stops and won't resume.
 * Phones and tablets are left out altogether.
 */
export function createAudioLevels(onLost: () => void) {
  /** Whether any sound has been measured. Safari plays a live stream but reports only silence for it. */
  const available = shallowRef(false);
  let context: AudioContext | undefined;
  let analyser: AnalyserNode | undefined;
  let ears: AnalyserNode[] = [];
  /** Up to when the steps have been read, in seconds of the context. */
  let steppedTo = 0;
  const samples = new Float32Array(KEPT);
  let bins = new Uint8Array(0);
  let decibels = new Float32Array(0);
  /** Smoothed, as amplitudes. */
  let spectrum = new Float32Array(0);
  let peaks: number[] = BANDS.map(() => QUIET);
  let latest: AudioLevels | null = null;
  let lastRead = 0;
  let wanted = false;
  let refused = false;
  let recovery: ReturnType<typeof setTimeout> | undefined;
  let listening: ReturnType<typeof setInterval> | undefined;

  const supported = () =>
    !refused &&
    typeof AudioContext !== 'undefined' &&
    (window.matchMedia?.('(hover: hover) and (pointer: fine)')?.matches ?? false);

  function resume() {
    clearTimeout(recovery);
    recovery = setTimeout(() => {
      if (wanted && analyser && context?.state !== 'running') onLost();
    }, RECOVERY);
    return context?.resume().catch(() => undefined);
  }

  function createContext() {
    const created = new AudioContext();
    created.addEventListener('statechange', () => {
      if (created !== context) return;
      if (!wanted) rest();
      else if (created.state !== 'running') void resume();
    });
    return created;
  }

  /** Call inside the click that starts playback and before `src` is set. */
  function prepare(element: HTMLAudioElement) {
    if (!analyser && !supported()) return;
    try {
      context ??= createContext();
      wanted = true;
      void resume();
      if (element.crossOrigin !== 'anonymous') element.crossOrigin = 'anonymous';
    } catch {
      refused = true;
    }
  }

  function attach(element: HTMLAudioElement) {
    if (!wanted || analyser || context?.state !== 'running') return;
    try {
      const created = context;
      const node = created.createAnalyser();
      node.fftSize = 1024;
      node.smoothingTimeConstant = 0;
      node.connect(context.destination);
      const source = context.createMediaElementSource(element);
      source.connect(node);
      ears = FILTERS.map(({ type, frequency, Q }) => {
        const filter = created.createBiquadFilter();
        filter.type = type;
        filter.frequency.value = frequency;
        filter.Q.value = Q;
        const ear = created.createAnalyser();
        ear.fftSize = KEPT;
        source.connect(filter).connect(ear);
        return ear;
      });
      steppedTo = context.currentTime;
      bins = new Uint8Array(node.frequencyBinCount);
      decibels = new Float32Array(node.frequencyBinCount);
      spectrum = new Float32Array(node.frequencyBinCount);
      analyser = node;
      listen();
    } catch {
      refused = true;
    }
  }

  function listen() {
    clearInterval(listening);
    if (!analyser || available.value) return;
    const check = () => {
      analyser?.getByteFrequencyData(bins);
      if (!bins.some((level) => level > 0)) return;
      available.value = true;
      clearInterval(listening);
    };
    listening = setInterval(check, LISTEN_EVERY);
    check();
  }

  /** Call once the element plays. */
  function connect(element: HTMLAudioElement) {
    listen();
    if (!context || analyser) return;
    void resume()?.then(() => attach(element));
  }

  function rest() {
    wanted = false;
    clearTimeout(recovery);
    clearInterval(listening);
    if (context?.state === 'running') void context.suspend().catch(() => undefined);
  }

  function dispose() {
    wanted = false;
    clearTimeout(recovery);
    clearInterval(listening);
    const old = context;
    context = undefined;
    analyser = undefined;
    ears = [];
    available.value = false;
    latest = null;
    peaks = BANDS.map(() => QUIET);
    if (old && old.state !== 'closed') void old.close().catch(() => undefined);
  }

  /** Stops reading levels until the next page load. `replace`: only a new element can play by itself again. */
  function abandon(element: HTMLAudioElement): 'keep' | 'replace' {
    const need = analyser ? 'replace' : 'keep';
    refused = true;
    dispose();
    if (need === 'keep' && element.crossOrigin !== null) element.crossOrigin = null;
    return need;
  }

  /** Levels relative to the recent peak, so the volume slider doesn't flatten them. Readers in one frame share them. */
  function read(): AudioLevels | null {
    if (!analyser) return null;

    const now = performance.now();
    if (latest && now - lastRead < 4) return latest;

    analyser.getFloatFrequencyData(decibels);
    const { minDecibels, maxDecibels } = analyser;
    const kept = Math.exp(-(now - lastRead) / BLUR);
    const fade = (Math.min(now - lastRead, 1000) / 1000) * PEAK_FADE_PER_SECOND;
    lastRead = now;
    const loudness = (bin: number) => {
      const amplitude = 10 ** ((decibels[bin] ?? -Infinity) / 20);
      const smooth = (spectrum[bin] ?? 0) * kept + amplitude * (1 - kept);
      spectrum[bin] = smooth;
      const share = (20 * Math.log10(smooth) - minDecibels) / (maxDecibels - minDecibels);
      return Math.min(1, Math.max(0, share));
    };

    const bars = BANDS.map(([from, to], index) => {
      let sum = 0;
      for (let bin = from; bin <= to; bin++) sum += loudness(bin);
      const level = sum / (to - from + 1);
      const peak = Math.max(level, QUIET, (peaks[index] ?? QUIET) - fade);
      peaks[index] = peak;
      return Math.min(1, Math.max(0, (level - peak + RANGE) / RANGE));
    });

    latest = { bars };
    return latest;
  }

  /** The loudness of every step since the last call, however many frames went by. */
  function readSteps(): SoundSteps | null {
    if (!context || ears.length === 0) return null;

    const { currentTime, sampleRate } = context;
    const size = Math.round((sampleRate * STEP) / 1000);
    const due = Math.floor(((currentTime - steppedTo) * sampleRate) / size + 1e-6);
    steppedTo += (due * size) / sampleRate;
    const rest = Math.round((currentTime - steppedTo) * sampleRate);
    const count = Math.min(due, Math.floor((KEPT - rest) / size));

    const loudness = ears.map((ear) => {
      ear.getFloatTimeDomainData(samples);
      return Array.from({ length: count }, (_, step) => {
        const from = KEPT - rest - (count - step) * size;
        let power = 0;
        for (let i = from; i < from + size; i++) power += samples[i]! ** 2;
        return 10 * Math.log10(power / size + 1e-10);
      });
    });
    const [low = [], mid = [], high = []] = loudness;
    return {
      steps: low.map((level, step) => [level, mid[step]!, high[step]!] as const),
      missed: due - count,
      since: (rest / sampleRate - Math.min(context.outputLatency || 0, MOST_LATENCY)) * 1000,
    };
  }

  return { available, prepare, connect, abandon, rest, dispose, read, readSteps };
}
