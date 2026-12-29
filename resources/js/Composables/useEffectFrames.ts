import { onScopeDispose } from 'vue';

/** Every frame repaints what lies over an effect too, so a 120 Hz screen must not set the pace. */
const FRAME_MS = 1000 / 30;

export interface EffectFrame {
  /** In ms since this effect's last frame, 0 on the first. */
  delta: number;
  /** The page's clock, in ms. */
  time: number;
}

interface Effect {
  draw: (frame: EffectFrame) => void;
  every: number;
  turn: number;
  last: number | null;
}

// Module state: one loop for the page, so all effects repaint in the same frames.
const effects = new Set<Effect>();
let timer: ReturnType<typeof setTimeout> | undefined;
let request: number | undefined;
let lastSlot = -1;

/** The timer lets the browser rest until an effect is due; asking for animation frames all along wakes it for each one. */
function schedule() {
  const now = performance.now();
  const slot = Math.floor(now / FRAME_MS);
  const due = [...effects].map(({ every }) => (Math.floor(slot / every) + 1) * every);
  const wait = Math.min(...due) * FRAME_MS - now;
  timer = setTimeout(() => {
    timer = undefined;
    request = requestAnimationFrame(run);
  }, wait);
}

function run(time: number) {
  request = undefined;
  const slot = Math.floor(time / FRAME_MS);
  if (slot !== lastSlot) {
    lastSlot = slot;
    for (const effect of effects) {
      const turn = Math.floor(slot / effect.every);
      if (turn === effect.turn) continue;
      const delta = effect.last === null ? 0 : time - effect.last;
      effect.turn = turn;
      effect.last = time;
      effect.draw({ delta, time });
    }
  }
  if (effects.size > 0 && timer === undefined) schedule();
}

function stop() {
  clearTimeout(timer);
  if (request !== undefined) cancelAnimationFrame(request);
  timer = undefined;
  request = undefined;
}

/**
 * Calls `draw` up to 30 times a second between `resume` and `pause`, for decoration that never ends.
 * `every: 3` draws in each third of those frames, enough for a slow drift. A hidden tab gets no frames.
 */
export function useEffectFrames(draw: Effect['draw'], { every = 1 }: { every?: number } = {}) {
  const effect: Effect = { draw, every, turn: -1, last: null };

  function resume() {
    if (effects.has(effect)) return;
    effect.last = null;
    effects.add(effect);
    if (timer === undefined && request === undefined) schedule();
  }

  function pause() {
    if (effects.delete(effect) && effects.size === 0) stop();
  }

  onScopeDispose(pause);

  return { pause, resume };
}
