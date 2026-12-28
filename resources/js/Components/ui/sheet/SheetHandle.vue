<template>
  <!-- Escape and the close button serve the keyboard, so the handle stays out of the accessibility tree.
       It drags across its full width but never past its own row, or it would take taps from what scrolls under it. -->
  <div
    :class="
      cn(
        'sticky top-0 z-10 flex h-7 w-full shrink-0 cursor-grab touch-none items-center justify-center bg-inherit active:cursor-grabbing',
        props.class,
      )
    "
    aria-hidden="true"
    data-slot="sheet-handle"
    @pointerdown="start"
    @pointermove="move"
    @pointerup="end"
    @pointercancel="cancel"
    @lostpointercapture="cancel"
  >
    <span class="h-1 w-10 rounded-full bg-foreground/25" />
  </div>
</template>

<script setup lang="ts">
import { injectDialogRootContext } from 'reka-ui';
import { nextTick, onBeforeUnmount, type HTMLAttributes } from 'vue';

import { rubberBand } from '@/Utils/rubberBand';
import { cn } from '@/Utils/Shadcn/utils';

/**
 * Pulls a bottom sheet down to close it. Works inside anything built on Reka's dialog (Sheet, Drawer,
 * Dialog) and asks through `update:open`, so a form that refuses to close springs back.
 */
const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();

const STRETCH_LIMIT = 72;
const CLOSE_SHARE = 0.25;
const CLOSE_DISTANCE = 120;
const FLICK_SPEED = 0.5;
const FLICK_DISTANCE = 24;
/** A finger that rests this long before lifting is no longer flicking. */
const FLICK_REST = 100;

const dialog = injectDialogRootContext(null);

let drag: {
  pointerId: number;
  sheet: HTMLElement;
  fill: string;
  startY: number;
  lastY: number;
  lastTime: number;
  speed: number;
} | null = null;

function start(event: PointerEvent): void {
  const grip = event.currentTarget as HTMLElement;
  const sheet = grip.closest<HTMLElement>('[role="dialog"]');

  if (!dialog || !sheet || drag || !event.isPrimary || event.button !== 0) {
    return;
  }

  grip.setPointerCapture?.(event.pointerId);
  sheet.style.transition = 'none';
  drag = {
    pointerId: event.pointerId,
    sheet,
    fill: getComputedStyle(sheet).backgroundColor,
    startY: event.clientY,
    lastY: event.clientY,
    lastTime: event.timeStamp,
    speed: 0,
  };
}

function move(event: PointerEvent): void {
  if (drag?.pointerId !== event.pointerId) {
    return;
  }

  const elapsed = event.timeStamp - drag.lastTime;
  if (elapsed > 0) {
    drag.speed = (event.clientY - drag.lastY) / elapsed;
  }
  drag.lastY = event.clientY;
  drag.lastTime = event.timeStamp;
  const distance = event.clientY - drag.startY;
  const stretch = rubberBand(-distance, STRETCH_LIMIT);
  drag.sheet.style.transform = `translateY(${distance > 0 ? distance : -stretch}px)`;
  // The sheet's own colour fills the gap that opens under a stretched sheet.
  drag.sheet.style.boxShadow = stretch > 0 ? `0 ${stretch}px 0 0 ${drag.fill}` : '';
}

function springBack(sheet: HTMLElement): void {
  sheet.style.transition =
    'transform 300ms cubic-bezier(0.2, 0.9, 0.3, 1), box-shadow 300ms cubic-bezier(0.2, 0.9, 0.3, 1)';
  sheet.style.transform = '';
  sheet.style.boxShadow = '';
}

async function end(event: PointerEvent): Promise<void> {
  if (drag?.pointerId !== event.pointerId) {
    return;
  }

  const { sheet, startY } = drag;
  const speed = event.timeStamp - drag.lastTime < FLICK_REST ? drag.speed : 0;
  const distance = event.clientY - startY;
  drag = null;

  if (
    distance > Math.min(CLOSE_DISTANCE, sheet.offsetHeight * CLOSE_SHARE) ||
    (speed > FLICK_SPEED && distance > FLICK_DISTANCE)
  ) {
    dialog?.onOpenChange(false);
    await nextTick();

    // The closing animation starts from where the finger left the sheet.
    if (!dialog?.open.value) {
      return;
    }
  }

  springBack(sheet);
}

function cancel(event: PointerEvent): void {
  if (drag?.pointerId === event.pointerId) {
    springBack(drag.sheet);
    drag = null;
  }
}

// The sheet outlives its handle when rotating the phone turns it into a side sheet.
onBeforeUnmount(() => {
  if (drag) {
    springBack(drag.sheet);
    drag = null;
  }
});
</script>
