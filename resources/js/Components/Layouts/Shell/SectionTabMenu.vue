<template>
  <!-- The whole tab is the hover target and what the menu lines up with; the trigger stays a real
       button for touch and the keyboard. -->
  <div
    ref="tabRef"
    :data-slot="tabClass ? 'section-tab-crumb' : undefined"
    :class="tabClass"
    @pointerenter="openOnHover"
    @pointerleave="leave"
  >
    <slot name="tab" :close />
    <DropdownMenu :open :modal="false" @update:open="onOpenChange">
      <DropdownMenuTrigger v-bind="$attrs">
        <slot name="trigger" />
      </DropdownMenuTrigger>
      <DropdownMenuContent
        :reference="tabRef ?? undefined"
        :align
        class="w-60"
        @pointerenter="cancelClose"
        @pointerleave="leave"
        @click="close"
        @open-auto-focus="skipForHover"
        @close-auto-focus="skipForHover"
        @escape-key-down="close"
      >
        <slot />
      </DropdownMenuContent>
    </DropdownMenu>
  </div>
</template>

<script setup lang="ts">
import { onBeforeUnmount, ref, type HTMLAttributes } from 'vue';

import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { useHoverPopover } from '@/Composables/useHoverPopover';

defineOptions({ inheritAttrs: false });

withDefaults(
  defineProps<{
    align?: 'start' | 'end';
    tabClass?: HTMLAttributes['class'];
  }>(),
  { align: 'start', tabClass: undefined },
);

const tabRef = ref<HTMLElement | null>(null);
const {
  open,
  openedByHover,
  openNow,
  cancelClose,
  close: closeNow,
  scheduleClose,
  onOpenChange,
} = useHoverPopover();

/** Long enough to cross the bar on the way elsewhere without a menu opening. */
const OPEN_DELAY_MS = 100;
let openTimer: ReturnType<typeof setTimeout> | undefined;

function openOnHover(event: PointerEvent): void {
  if (event.pointerType === 'touch') {
    return;
  }
  cancelClose();
  clearTimeout(openTimer);
  openTimer = setTimeout(openNow, OPEN_DELAY_MS);
}

function leave(event: PointerEvent): void {
  clearTimeout(openTimer);
  if (event.pointerType !== 'touch' && openedByHover.value) {
    scheduleClose();
  }
}

function close(): void {
  clearTimeout(openTimer);
  closeNow();
}

function skipForHover(event: Event): void {
  if (openedByHover.value) {
    event.preventDefault();
  }
}

onBeforeUnmount(() => clearTimeout(openTimer));
</script>
