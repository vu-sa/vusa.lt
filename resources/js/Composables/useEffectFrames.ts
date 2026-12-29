import { onScopeDispose } from 'vue';

/** Every frame repaints what lies over an effect too, so a 120 Hz screen must not set the pace. */
const SAVING_MS = 1000 / 30;
const SMOOTH_MS = 1000 / 60;
/** How long before a frame is due to ask for it: enough for a late timer, too little for the screen's frame before it. */
const AHEAD_MS = 5;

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
let period = SAVING_MS;
let timer: ReturnType<typeof setTimeout> | undefined;
let request: number | undefined;
let tick = 0;
let lastTime = -Infinity;
let dueFrom = 0;

/** The person's choice on Išvaizda. Slow drifts keep their pace: nobody sees them move any smoother. */
export function setSmoothEffects(smooth: boolean): void {
  period = smooth ? SMOOTH_MS : SAVING_MS;
}

const strideOf = ({ every }: Effect) =>
  every === 1 ? 1 : Math.round((every * SAVING_MS) / period);

/** The timer lets the browser rest until an effect is due; asking for animation frames all along wakes it for each one. */
function schedule() {
  const ticks = Math.min(...[...effects].map(strideOf).map((stride) => stride - (tick % stride)));
  const now = performance.now();
  dueFrom = Math.min(lastTime, now) + ticks * period - AHEAD_MS;
  timer = setTimeout(
    () => {
      timer = undefined;
      request = requestAnimationFrame(run);
    },
    Math.max(0, dueFrom - now),
  );
}

function run(time: number) {
  // A busy page hands over the previous frame late, still under its old time.
  if (time < dueFrom) {
    request = requestAnimationFrame(run);
    return;
  }
  request = undefined;
  tick += Number.isFinite(lastTime) ? Math.max(1, Math.round((time - lastTime) / period)) : 1;
  lastTime = time;
  for (const effect of effects) {
    const turn = Math.floor(tick / strideOf(effect));
    if (turn === effect.turn) continue;
    const delta = effect.last === null ? 0 : time - effect.last;
    effect.turn = turn;
    effect.last = time;
    effect.draw({ delta, time });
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
 * Calls `draw` about 30 times a second between `resume` and `pause`, or 60 with smooth animations chosen, for
 * decoration that never ends. `every: 3` draws about 10 times a second either way, enough for a slow drift.
 * A hidden tab gets no frames.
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
