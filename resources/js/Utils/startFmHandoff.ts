import { nextTick } from 'vue';

import { isReducedMotionActive } from '@/Composables/useAccessibilityPreferences';

/**
 * Turns the toast that offers START FM into the player that `open` shows. The names that pair their
 * parts are in `view-transitions.css`; without View Transitions the player just opens.
 */
export function openStartFmFrom(toast: HTMLElement | null, open: () => void): void {
  const root = document.documentElement;
  // Chromium 159 crashes on this transition inside an iframe, which is where stories run.
  const framed = window.parent !== window;
  if (!toast || framed || !('startViewTransition' in document) || isReducedMotionActive()) {
    open();
    return;
  }

  root.classList.add('start-fm-handoff');
  toast.dataset.handoff = '';
  const transition = document.startViewTransition(async () => {
    // Sonner lets a dismissed toast slide out; this one lives on as the player.
    toast.style.display = 'none';
    open();
    await nextTick();
  });
  // A skipped transition still opens the player.
  void transition.ready.catch(() => undefined);
  void transition.finished.finally(() => root.classList.remove('start-fm-handoff'));
}
