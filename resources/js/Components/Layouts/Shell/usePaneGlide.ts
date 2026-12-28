import type { Ref } from 'vue';

import { isReducedMotionActive } from '@/Composables/useAccessibilityPreferences';

const GLIDE = { duration: 180, easing: 'cubic-bezier(0.2, 0, 0, 1)' };

/** A pane whose content changes moves and resizes from where it stood, also when it is still on its way there. */
export function usePaneGlide(pane: Ref<HTMLElement | null>) {
  let from: { top: string; height: string } | undefined;
  let glide: Animation | undefined;

  /** Call before the new content renders. */
  function rememberPlace(): void {
    const element = pane.value;
    from = element
      ? { top: `${element.offsetTop}px`, height: `${element.offsetHeight}px` }
      : undefined;
    // Its own size is what the new content is placed by.
    glide?.cancel();
  }

  /** Call once the new content has rendered; `top` is where the pane ends up. */
  function glideTo(top: number): void {
    const element = pane.value;
    if (!element || !from || isReducedMotionActive() || typeof element.animate !== 'function') {
      return;
    }
    const to = { top: `${top}px`, height: `${element.offsetHeight}px` };
    if (from.top !== to.top || from.height !== to.height) {
      // Hidden, or a scrollbar flashes while the pane is shorter than its rows.
      glide = element.animate(
        [
          { ...from, overflow: 'hidden' },
          { ...to, overflow: 'hidden' },
        ],
        GLIDE,
      );
    }
  }

  return { rememberPlace, glideTo };
}
