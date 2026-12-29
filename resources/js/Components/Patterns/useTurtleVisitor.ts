import { useTimeoutFn } from '@vueuse/core';
import { ref } from 'vue';

const LINGER_MS = 2500;
const LEAVE_MS = 4000;
const TAP_MS = 5000;

/**
 * How much of the lamp's switch shows: a hint around the mouse, and all of it once the mouse has
 * lingered close to it. A finger never hovers, so a tap shows it at once.
 */
export function useTurtleVisitor() {
  const switchState = ref<'hidden' | 'hint' | 'shown'>('hidden');
  let hovering = false;

  const linger = useTimeoutFn(() => (switchState.value = 'shown'), LINGER_MS, { immediate: false });
  const fade = useTimeoutFn(
    () => (switchState.value = hovering ? 'hint' : 'hidden'),
    () => (hovering ? LEAVE_MS : TAP_MS),
    { immediate: false },
  );

  function away() {
    linger.stop();
    if (switchState.value !== 'shown') switchState.value = hovering ? 'hint' : 'hidden';
    else if (!fade.isPending.value) fade.start();
  }

  function move(event: PointerEvent, close: boolean) {
    if (event.pointerType === 'touch') return;
    hovering = true;
    if (!close) return away();

    fade.stop();
    if (switchState.value === 'shown') return;
    switchState.value = 'hint';
    if (!linger.isPending.value) linger.start();
  }

  function leave(event: PointerEvent) {
    if (event.pointerType === 'touch') return;
    // Before `hovering` changes: the mouse's own delay still applies.
    if (switchState.value === 'shown') away();
    hovering = false;
    if (switchState.value !== 'shown') away();
  }

  function tap() {
    if (hovering) return;
    switchState.value = 'shown';
    fade.start();
  }

  return { switchState, move, leave, tap };
}
