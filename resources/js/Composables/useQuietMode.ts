import { useEventListener } from '@vueuse/core';
import { onScopeDispose, readonly, ref, shallowReactive, watch } from 'vue';

import type { StartFmContext } from './useStartFm';

/** `leaving`: the interface fades out. `quiet`: only the turtle, the player and the background are left. */
export type QuietPhase = 'off' | 'leaving' | 'quiet' | 'returning';

export const QUIET_TIMES = {
  /** Without mouse, touch or keyboard before it starts. */
  idle: 20_000,
  /** Until the page is gone in `admin/quiet.css`; the turtle goes on settling after that. */
  leave: 6_100,
  return: 900,
  /** A radio dropout shorter than this doesn't end it. */
  dropout: 10_000,
  hint: 3_000,
};

/** A hand on the desk moves the mouse a little without meaning to. */
const NUDGE = 4;

/** Where the turtle settles, clear of the firs: how far down the screen its feet are, and its size next to the one on the page. */
const GROUND = 0.64;
const SIZE = 1.35;

const IN_USE = [
  ':is([role="dialog"], [role="alertdialog"], [role="menu"], [role="listbox"])[data-state="open"]',
  '[data-dirty]',
].join();
const FIELD = 'input, textarea, select, [contenteditable="true"]';
const PLAYER = '[data-slot="start-fm-player"]';
/** These alone don't ask for the page back. */
const SILENT_KEY = /^(F11|Shift|Control|Alt|AltGraph|Meta|CapsLock|Audio.*|Media.*|Brightness.*)$/;

// Module state: one mode for the whole page, read by the turtle, the player and the toasts.
const phase = ref<QuietPhase>('off');
const hinting = ref(false);
const turtles = shallowReactive(new Set<HTMLElement>());
const waiting: (() => void)[] = [];
let endQuiet: (() => void) | null = null;

export const quietPhase = readonly(phase);
/** Someone moved the mouse or touched the screen, and may be looking for the way back. */
export const quietHint = readonly(hinting);

/** Brings the interface back. */
export function leaveQuietMode(): void {
  endQuiet?.();
}

/** Offers a turtle to stay behind; returns the function that withdraws it. */
export function offerQuietTurtle(turtle: HTMLElement): () => void {
  turtles.add(turtle);
  return () => turtles.delete(turtle);
}

/** Runs at once, or when the interface is back. For messages that can wait. */
export function afterQuietMode(run: () => void): void {
  if (phase.value === 'off') run();
  else waiting.push(run);
}

function isInView(element: HTMLElement): boolean {
  const box = element.getBoundingClientRect();
  return box.width > 0 && box.top >= 0 && box.bottom <= window.innerHeight;
}

function isInUse(): boolean {
  const { activeElement } = document;
  return (
    document.hidden ||
    document.querySelector(IN_USE) !== null ||
    (activeElement?.matches(FIELD) === true && !activeElement.closest(PLAYER))
  );
}

/** By the screen alone, so it suits any background. */
function place(turtle: HTMLElement) {
  const box = turtle.getBoundingClientRect();
  // It grows from its feet, so only the way it has already gone has to be taken off.
  const [gone = 0, down = 0] = (getComputedStyle(turtle).translate || '')
    .split(' ')
    .map((length) => Number.parseFloat(length) || 0);
  const x = window.innerWidth / 2 - (box.left + box.width / 2 - gone);
  const y = window.innerHeight * GROUND - (box.bottom - down);
  turtle.style.setProperty('--quiet-place', `${Math.round(x)}px ${Math.round(y)}px`);
}

/** Marks everything the turtle stands in, so the styles can fade all that lies beside this path, and where it settles. */
function markPath(turtle: HTMLElement): () => void {
  const path: HTMLElement[] = [];
  let near = true;
  for (let box = turtle.parentElement; box; box = box.parentElement) {
    path.push(box);
    box.dataset.quietPath = near ? 'near' : 'far';
    if (box.dataset.slot === 'empty-state') near = false;
    if (box.tagName === 'MAIN') break;
  }
  place(turtle);
  turtle.style.setProperty('--quiet-size', String(SIZE));
  turtle.dataset.quietTurtle = '';

  return () => {
    path.forEach((step) => delete step.dataset.quietPath);
    delete turtle.dataset.quietTurtle;
    ['--quiet-place', '--quiet-size', '--quiet-settle', '--quiet-start'].forEach((name) =>
      turtle.style.removeProperty(name),
    );
  };
}

export interface QuietModeOptions {
  /** Enter quiet mode straight away once a turtle is in view, without waiting for idle or fade timers. */
  immediate?: boolean;
}

/**
 * Fades Mano VU SA away once START FM plays, a background is on, a turtle is in view and nobody has
 * touched anything for a while. The turtle, any key or stopping the music brings it back.
 */
export function useQuietMode(
  radio: Pick<StartFmContext, 'isListening' | 'status' | 'muted'>,
  options: QuietModeOptions = {},
) {
  let idleTimer: ReturnType<typeof setTimeout> | undefined;
  let phaseTimer: ReturnType<typeof setTimeout> | undefined;
  let dropoutTimer: ReturnType<typeof setTimeout> | undefined;
  let hintTimer: ReturnType<typeof setTimeout> | undefined;
  let unmarkPath: (() => void) | null = null;
  let stayed: HTMLElement | null = null;
  let pointer = { x: 0, y: 0 };
  let pendingImmediate = Boolean(options.immediate);

  const isAway = () => phase.value === 'leaving' || phase.value === 'quiet';

  function setPhase(next: QuietPhase) {
    phase.value = next;
    if (next === 'off') delete document.documentElement.dataset.quiet;
    else document.documentElement.dataset.quiet = next;
  }

  function finish() {
    clearTimeout(phaseTimer);
    unmarkPath?.();
    unmarkPath = null;
    stayed = null;
    setPhase('off');
    waiting.splice(0).forEach((run) => run());
    waitForIdle();
  }

  function end() {
    if (!isAway()) return;
    clearTimeout(phaseTimer);
    clearTimeout(dropoutTimer);
    clearTimeout(hintTimer);
    hinting.value = false;
    setPhase('returning');
    phaseTimer = setTimeout(finish, QUIET_TIMES.return);
  }

  function start(instant = false) {
    const turtle = [...turtles].find(isInView);
    const hasScene = document.querySelector('[data-slot="app-background-scene"]') !== null;
    const highContrast = document.documentElement.classList.contains('a11y-contrast');
    if (!turtle || !hasScene || highContrast || isInUse()) return;

    stayed = turtle;
    unmarkPath = markPath(turtle);
    if (instant) {
      setPhase('quiet');
      return;
    }
    setPhase('leaving');
    phaseTimer = setTimeout(() => setPhase('quiet'), QUIET_TIMES.leave);
  }

  /** In full screen the browser's own bar slides in and out, so a new size only moves the turtle. */
  function onResize() {
    if (!isAway() || !stayed) return;
    if (phase.value === 'quiet') {
      stayed.style.setProperty('--quiet-settle', '400ms');
      stayed.style.setProperty('--quiet-start', '0ms');
    }
    place(stayed);
  }

  function waitForIdle() {
    clearTimeout(idleTimer);
    if (phase.value !== 'off' || !radio.isListening.value || turtles.size === 0) {
      return;
    }
    if (pendingImmediate) {
      pendingImmediate = false;
      start(true);
      return;
    }
    idleTimer = setTimeout(start, QUIET_TIMES.idle);
  }

  function onPointer() {
    if (phase.value === 'leaving') end();
    else if (phase.value === 'quiet') {
      hinting.value = true;
      clearTimeout(hintTimer);
      hintTimer = setTimeout(() => (hinting.value = false), QUIET_TIMES.hint);
    } else waitForIdle();
  }

  function onPointerMove(event: PointerEvent) {
    const { screenX: x, screenY: y } = event;
    if (Math.hypot(x - pointer.x, y - pointer.y) < NUDGE) return;
    pointer = { x, y };
    onPointer();
  }

  function onKey(event: KeyboardEvent) {
    if (SILENT_KEY.test(event.key)) return;
    if (!isAway()) {
      waitForIdle();
      return;
    }
    const inPlayer = event.target instanceof Element && event.target.closest(PLAYER) !== null;
    if (phase.value === 'quiet' && inPlayer && event.key !== 'Escape') return;
    // Whatever has the focus is out of sight, so the first key only brings it back.
    if (phase.value === 'quiet' && !event.ctrlKey && !event.metaKey && !event.altKey) {
      event.preventDefault();
      event.stopImmediatePropagation();
    }
    end();
  }

  useEventListener(window, 'pointermove', onPointerMove, { capture: true, passive: true });
  useEventListener(window, ['pointerdown', 'touchstart'], onPointer, {
    capture: true,
    passive: true,
  });
  useEventListener(
    window,
    'wheel',
    (event: WheelEvent) => {
      // The emptied page would scroll the turtle away.
      if (phase.value === 'quiet') event.preventDefault();
      onPointer();
    },
    { capture: true, passive: false },
  );
  useEventListener(window, 'keydown', onKey, { capture: true });
  useEventListener(window, 'resize', onResize);
  useEventListener(document, 'visibilitychange', waitForIdle);

  watch(radio.isListening, (listening) => {
    clearTimeout(dropoutTimer);
    if (listening) {
      waitForIdle();
      return;
    }
    clearTimeout(idleTimer);
    const droppedOut = !radio.muted.value && ['connecting', 'error'].includes(radio.status.value);
    if (droppedOut) dropoutTimer = setTimeout(end, QUIET_TIMES.dropout);
    else end();
  });
  // Paused, muted or closed by hand while the dropout is being waited out.
  watch([radio.status, radio.muted], ([status, muted]) => {
    if (muted || status === 'paused' || status === 'idle') end();
  });
  watch(
    () => [...turtles],
    () => {
      if (stayed && !turtles.has(stayed)) end();
      waitForIdle();
    },
  );

  endQuiet = end;
  onScopeDispose(() => {
    endQuiet = null;
    hinting.value = false;
    finish();
    [idleTimer, dropoutTimer, hintTimer].forEach(clearTimeout);
  });
}
