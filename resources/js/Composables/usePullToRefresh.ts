import { router } from '@inertiajs/vue3';
import { tryOnScopeDispose, useEventListener } from '@vueuse/core';
import { computed, readonly, ref, type Ref } from 'vue';

import { rubberBand } from '@/Utils/rubberBand';

const THRESHOLD = 56;
const LIMIT = 110;
/** Movement before the gesture is read as a pull rather than a tap or a sideways swipe. */
const SLOP = 8;

const refreshers = new Set<() => void>();

/** Lists that read the search index or their own endpoint, which a page reload does not touch. */
export function onPageRefresh(refresh: () => void): void {
  refreshers.add(refresh);
  tryOnScopeDispose(() => refreshers.delete(refresh));
}

/** Something under the finger scrolls or drags on its own, so the pull belongs to it. */
function ownsTouch(target: EventTarget | null, root: HTMLElement): boolean {
  for (
    let element = target instanceof Element ? target : null;
    element && element !== root;
    element = element.parentElement
  ) {
    const { overflowY, touchAction } = getComputedStyle(element);

    if (
      touchAction === 'none' ||
      (/auto|scroll/.test(overflowY) && element.scrollHeight > element.clientHeight + 1)
    ) {
      return true;
    }
  }

  return false;
}

export function usePullToRefresh(root: Readonly<Ref<HTMLElement | null>>, canPull: () => boolean) {
  const distance = ref(0);
  const isPulling = ref(false);
  const isRefreshing = ref(false);
  let start: { x: number; y: number } | null = null;

  function release(): void {
    start = null;
    isPulling.value = false;
    distance.value = 0;
  }

  function refresh(): void {
    router.reload({
      // A page may cancel the visit to save first; then nothing starts and `onFinish` never comes.
      onStart: () => {
        isRefreshing.value = true;
        refreshers.forEach((run) => run());
      },
      onFinish: () => {
        isRefreshing.value = false;
      },
    });
  }

  useEventListener(
    root,
    'touchstart',
    (event: TouchEvent) => {
      const touch = event.touches[0];

      if (event.touches.length !== 1 || !touch || !root.value) {
        release();
        return;
      }

      const isFree =
        !isRefreshing.value &&
        root.value.scrollTop <= 0 &&
        canPull() &&
        !ownsTouch(event.target, root.value);
      start = isFree ? { x: touch.clientX, y: touch.clientY } : null;
    },
    { passive: true },
  );

  useEventListener(
    root,
    'touchmove',
    (event: TouchEvent) => {
      const touch = event.touches[0];

      if (!start || !touch) {
        return;
      }

      const down = touch.clientY - start.y;

      if (!isPulling.value) {
        if (Math.abs(touch.clientX - start.x) > Math.max(SLOP, down) || down < 0) {
          start = null;
          return;
        }
        if (down < SLOP) {
          return;
        }
        isPulling.value = true;
      }

      // Also stops iOS from bouncing the page under the indicator.
      if (event.cancelable) {
        event.preventDefault();
      }
      distance.value = rubberBand(Math.max(0, down - SLOP), LIMIT);
    },
    { passive: false },
  );

  useEventListener(
    root,
    'touchend',
    () => {
      const isFarEnough = isPulling.value && distance.value >= THRESHOLD;
      release();
      if (isFarEnough) {
        refresh();
      }
    },
    { passive: true },
  );

  useEventListener(root, 'touchcancel', release, { passive: true });

  return {
    distance: readonly(distance),
    isPulling: readonly(isPulling),
    isRefreshing: readonly(isRefreshing),
    progress: computed(() => Math.min(1, distance.value / THRESHOLD)),
  };
}
