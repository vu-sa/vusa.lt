import { useTimeoutFn } from '@vueuse/core';
import type { Ref } from 'vue';

const OPEN_DELAY = 150;
const CLOSE_DELAY = 200;

/**
 * Opens a press-to-open popover on mouse hover too. Pressing the trigger or focusing the content
 * pins it; touch and keyboard never go through here.
 */
export function useHoverPopover(open: Ref<boolean>) {
  let openedByHover = false;
  let pinOnPress = false;

  const opening = useTimeoutFn(
    () => {
      if (!open.value) {
        openedByHover = true;
        open.value = true;
      }
    },
    OPEN_DELAY,
    { immediate: false },
  );

  const closing = useTimeoutFn(
    () => {
      if (openedByHover) {
        open.value = false;
      }
    },
    CLOSE_DELAY,
    { immediate: false },
  );

  const pin = () => {
    openedByHover = false;
    closing.stop();
  };

  const onLeave = (event: PointerEvent) => {
    if (event.pointerType !== 'mouse') return;
    opening.stop();
    pinOnPress = false;
    closing.start();
  };

  const onOpenChange = (value: boolean) => {
    opening.stop();
    // The press that follows a hover means "keep it", not "close it".
    if (!value && pinOnPress) {
      pinOnPress = false;
      pin();
      return;
    }
    // Only a press, Escape or an outside press lands here, so what opens is not hover's to close.
    if (value) openedByHover = false;
    open.value = value;
  };

  /** Hover must not move focus off whatever the user is on. */
  const keepFocus = (event: Event) => {
    if (openedByHover) event.preventDefault();
  };

  return {
    onOpenChange,
    triggerListeners: {
      pointerenter: (event: PointerEvent) => {
        if (event.pointerType !== 'mouse') return;
        closing.stop();
        opening.start();
      },
      pointerleave: onLeave,
      pointerdown: () => {
        pinOnPress = open.value && openedByHover;
      },
    },
    contentListeners: {
      pointerenter: (event: PointerEvent) => {
        if (event.pointerType === 'mouse') closing.stop();
      },
      pointerleave: onLeave,
      focusin: pin,
      openAutoFocus: keepFocus,
      closeAutoFocus: keepFocus,
    },
  };
}
