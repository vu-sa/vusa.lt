import type { Ref } from 'vue';

import { isReducedMotionActive } from '@/Composables/useAccessibilityPreferences';

const EASE = 'cubic-bezier(0.2, 0, 0, 1)';
const GLIDE_MS = 220;

/**
 * Moves an absolutely placed pane that stays open to its next place and height instead of jumping.
 * Call `remember` before its list changes and `glideTo` once the new list is rendered.
 */
export function usePaneGlide(pane: Ref<HTMLElement | null>) {
  let from: { top: number; height: number } | undefined;
  let running: Animation | undefined;

  function remember(): void {
    const element = pane.value;
    from = element ? { top: element.offsetTop, height: element.offsetHeight } : undefined;
    // The next place is measured from the pane's resting size, not from halfway through a glide.
    running?.cancel();
  }

  function glideTo(top: number): void {
    const element = pane.value;
    if (!element || !from || isReducedMotionActive()) {
      return;
    }
    running = element.animate?.([
      { top: `${from.top}px`, height: `${from.height}px`, overflow: 'clip' },
      { top: `${top}px`, height: `${element.offsetHeight}px`, overflow: 'clip' },
    ], { duration: GLIDE_MS, easing: EASE });
  }

  return { remember, glideTo };
}
