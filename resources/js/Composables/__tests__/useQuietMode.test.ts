import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, ref, type EffectScope } from 'vue';

import {
  afterQuietMode,
  leaveQuietMode,
  offerQuietTurtle,
  QUIET_TIMES,
  quietHint,
  quietPhase,
  useQuietMode,
} from '../useQuietMode';
import type { StartFmStatus } from '../useStartFm';

const box = { width: 200, height: 100, top: 100, bottom: 200 } as DOMRect;

describe('useQuietMode', () => {
  let scope: EffectScope;
  let withdraw: () => void;
  const isListening = ref(true);
  const status = ref<StartFmStatus>('playing');
  const muted = ref(false);
  const byId = (id: string) => document.getElementById(id)!;
  const press = (key: string, target: EventTarget = document.body) => {
    const event = new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true });
    target.dispatchEvent(event);
    return event;
  };
  const moveMouse = (x: number) =>
    window.dispatchEvent(new MouseEvent('pointermove', { screenX: x, screenY: 0 }));
  const becomeQuiet = async () => {
    await vi.advanceTimersByTimeAsync(QUIET_TIMES.idle + QUIET_TIMES.leave);
    expect(quietPhase.value).toBe('quiet');
  };

  beforeEach(async () => {
    vi.useFakeTimers();
    isListening.value = true;
    status.value = 'playing';
    muted.value = false;
    document.body.innerHTML = `
      <div data-slot="app-background-scene"></div>
      <main id="main"><h1>Užduotys</h1>
        <section id="empty" data-slot="empty-state"><div id="turtle"></div><p>Nieko nėra</p></section>
      </main>
      <input id="field" />
      <aside data-slot="start-fm-player"><button id="pause"></button></aside>`;
    byId('turtle').getBoundingClientRect = () => box;
    scope = effectScope();
    scope.run(() => useQuietMode({ isListening, status, muted } as never));
    withdraw = offerQuietTurtle(byId('turtle'));
    await nextTick();
  });

  afterEach(() => {
    withdraw();
    scope.stop();
    vi.useRealTimers();
    document.body.innerHTML = '';
  });

  it('starts after a quiet while and marks the way to the turtle', async () => {
    await vi.advanceTimersByTimeAsync(QUIET_TIMES.idle - 1);
    expect(quietPhase.value).toBe('off');
    await vi.advanceTimersByTimeAsync(1);
    expect(document.documentElement.dataset.quiet).toBe('leaving');
    expect(byId('empty').dataset.quietPath).toBe('near');
    expect(byId('main').dataset.quietPath).toBe('far');
  });

  it('waits again after a real move of the mouse, not after a nudge', async () => {
    moveMouse(100);
    await vi.advanceTimersByTimeAsync(QUIET_TIMES.idle - 1000);
    moveMouse(102);
    await vi.advanceTimersByTimeAsync(1000);
    expect(quietPhase.value).toBe('leaving');
    moveMouse(200);
    expect(quietPhase.value).toBe('returning');
  });

  it.each([
    ['without a background', () => document.querySelector('[data-slot^="app"]')!.remove()],
    ['while a field is in use', () => byId('field').focus()],
    [
      'with a dialog open',
      () =>
        document.body.insertAdjacentHTML(
          'beforeend',
          '<div role="dialog" data-state="open"></div>',
        ),
    ],
    [
      'with the turtle out of view',
      () => (byId('turtle').getBoundingClientRect = () => ({ ...box, bottom: 99999 })),
    ],
  ])('does not start %s', async (_, prepare) => {
    prepare();
    await vi.advanceTimersByTimeAsync(QUIET_TIMES.idle * 2);
    expect(quietPhase.value).toBe('off');
  });

  it('hints at the way back when the mouse moves, and stays quiet', async () => {
    await becomeQuiet();
    moveMouse(300);
    expect(quietHint.value).toBe(true);
    await vi.advanceTimersByTimeAsync(QUIET_TIMES.hint);
    expect(quietHint.value).toBe(false);
    expect(quietPhase.value).toBe('quiet');
  });

  it('comes back on a key without letting it press what is out of sight', async () => {
    await becomeQuiet();
    expect(press('Shift').defaultPrevented).toBe(false);
    expect(quietPhase.value).toBe('quiet');
    expect(press('Enter').defaultPrevented).toBe(true);
    await vi.advanceTimersByTimeAsync(QUIET_TIMES.return);
    expect(quietPhase.value).toBe('off');
    expect(byId('main').dataset.quietPath).toBeUndefined();
  });

  it('starts again after another quiet while, but not once its layout is gone', async () => {
    await becomeQuiet();
    leaveQuietMode();
    await vi.advanceTimersByTimeAsync(QUIET_TIMES.return + QUIET_TIMES.idle - 1);
    expect(quietPhase.value).toBe('off');
    await vi.advanceTimersByTimeAsync(1);
    expect(quietPhase.value).toBe('leaving');
    scope.stop();
    await vi.advanceTimersByTimeAsync(QUIET_TIMES.idle * 2);
    expect(quietPhase.value).toBe('off');
  });

  it('leaves the keys of the player alone, except Escape', async () => {
    await becomeQuiet();
    expect(press(' ', byId('pause')).defaultPrevented).toBe(false);
    expect(quietPhase.value).toBe('quiet');
    press('Escape', byId('pause'));
    expect(quietPhase.value).toBe('returning');
  });

  it('comes back when the turtle is pressed, leaves the page or the music stops', async () => {
    await becomeQuiet();
    leaveQuietMode();
    expect(quietPhase.value).toBe('returning');
    await vi.advanceTimersByTimeAsync(QUIET_TIMES.return);

    await becomeQuiet();
    withdraw();
    await nextTick();
    expect(quietPhase.value).toBe('returning');
    await vi.advanceTimersByTimeAsync(QUIET_TIMES.return);

    offerQuietTurtle(byId('turtle'));
    await nextTick();
    await becomeQuiet();
    isListening.value = false;
    status.value = 'paused';
    await nextTick();
    expect(quietPhase.value).toBe('returning');
  });

  it('stays when full screen changes the size, and moves the turtle to its new place', async () => {
    await becomeQuiet();
    const place = () => byId('turtle').style.getPropertyValue('--quiet-place');
    const before = place();
    const height = window.innerHeight;
    press('F11');
    window.innerHeight = height + 100;
    window.dispatchEvent(new Event('resize'));
    window.innerHeight = height;
    expect(quietPhase.value).toBe('quiet');
    expect(place()).not.toBe(before);
  });

  it('waits out a short dropout of the radio', async () => {
    await becomeQuiet();
    isListening.value = false;
    status.value = 'connecting';
    await vi.advanceTimersByTimeAsync(QUIET_TIMES.dropout - 1);
    expect(quietPhase.value).toBe('quiet');
    await vi.advanceTimersByTimeAsync(1);
    expect(quietPhase.value).toBe('returning');
  });

  it('keeps messages until the interface is back', async () => {
    const message = vi.fn();
    await becomeQuiet();
    afterQuietMode(message);
    expect(message).not.toHaveBeenCalled();
    press('Escape');
    await vi.advanceTimersByTimeAsync(QUIET_TIMES.return);
    expect(message).toHaveBeenCalledOnce();
    afterQuietMode(message);
    expect(message).toHaveBeenCalledTimes(2);
  });

  it('can enter quiet mode immediately when requested', async () => {
    withdraw();
    scope.stop();
    await nextTick();

    scope = effectScope();
    scope.run(() => useQuietMode({ isListening, status, muted } as never, { immediate: true }));
    withdraw = offerQuietTurtle(byId('turtle'));
    await nextTick();

    expect(quietPhase.value).toBe('quiet');
    expect(document.documentElement.dataset.quiet).toBe('quiet');
  });
});
