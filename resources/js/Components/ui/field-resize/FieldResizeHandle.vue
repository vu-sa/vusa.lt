<template>
  <!-- A strip of its own: the browser's corner grip ignores touch, and a writing area would cover it. -->
  <div
    class="flex h-4 shrink-0 cursor-ns-resize touch-none items-center justify-center rounded-b-md transition-colors hover:bg-foreground/5"
    aria-hidden="true"
    :title="$t('rich-content.resize')"
    data-slot="field-resize"
    @mousedown.prevent
    @pointerdown="start"
    @pointermove="move"
    @pointerup="origin = null"
    @pointercancel="origin = null"
  >
    <span class="h-0.5 w-8 rounded-sm bg-foreground/25" />
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

/** The strip along a multi-line field's bottom edge; dragging it sets the field's height in pixels. */
const { target, min = 80 } = defineProps<{
  target: HTMLElement | null;
  min?: number;
}>();

const height = defineModel<number | null>('height', { required: true });
const origin = ref<{ y: number; height: number } | null>(null);

function start(event: PointerEvent): void {
  (event.currentTarget as HTMLElement).setPointerCapture(event.pointerId);
  origin.value = { y: event.clientY, height: target?.offsetHeight ?? 0 };
}

function move(event: PointerEvent): void {
  if (origin.value) {
    height.value = Math.max(min, origin.value.height + event.clientY - origin.value.y);
  }
}
</script>
