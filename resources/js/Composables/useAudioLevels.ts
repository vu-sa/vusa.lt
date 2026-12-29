import { shallowRef } from 'vue';

export interface AudioLevels {
  /** Low to high, each 0–1. */
  bars: number[];
  bass: number;
}

/** FFT bins of about 47 Hz each, low to high; the first band is the bass. */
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
  let bins = new Uint8Array(0);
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
      const node = context.createAnalyser();
      node.fftSize = 1024;
      node.smoothingTimeConstant = 0.6;
      node.connect(context.destination);
      context.createMediaElementSource(element).connect(node);
      bins = new Uint8Array(node.frequencyBinCount);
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

    analyser.getByteFrequencyData(bins);
    const fade = (Math.min(now - lastRead, 1000) / 1000) * PEAK_FADE_PER_SECOND;
    lastRead = now;

    const bars = BANDS.map(([from, to], index) => {
      let sum = 0;
      for (let bin = from; bin <= to; bin++) sum += bins[bin] ?? 0;
      const level = sum / (to - from + 1) / 255;
      const peak = Math.max(level, QUIET, (peaks[index] ?? QUIET) - fade);
      peaks[index] = peak;
      return Math.min(1, Math.max(0, (level - peak + RANGE) / RANGE));
    });

    latest = { bars, bass: bars[0] ?? 0 };
    return latest;
  }

  return { available, prepare, connect, abandon, rest, dispose, read };
}
