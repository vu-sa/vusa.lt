<template>
  <div ref="frame" class="overflow-hidden" :style="{ height: scaledHeight }">
    <div
      ref="canvas"
      class="rc-host origin-top-left bg-background"
      :style="{ width: `${canvasWidth}px`, transform: `scale(${scale})` }"
      data-testid="scaled-preview"
    >
      <!-- Blocks without spacing of their own would touch the frame. -->
      <div
        class="rc-canvas"
        :class="!getDisplayType(element.type).selfSpaced && 'py-6'"
        :style="{ '--rc-measure': '40rem' }"
      >
        <BlockPreviewRenderer :element :resolved />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { computed, provide, useTemplateRef } from 'vue';

import { getDisplayType } from '../Types/display';
import BlockPreviewRenderer from './BlockPreviewRenderer.vue';
import { STATIC_PREVIEW_KEY } from './staticPreview';

/** A block laid out at `canvasWidth`, so its container queries pick a real layout, then scaled to its frame. */
const props = defineProps<{
  element: InstanceType<typeof BlockPreviewRenderer>['$props']['element'];
  resolved?: unknown;
  canvasWidth: number;
}>();

const FALLBACK_SCALE = 0.5;

const { width: frameWidth } = useElementSize(useTemplateRef<HTMLElement>('frame'));
const scale = computed(() =>
  frameWidth.value ? frameWidth.value / props.canvasWidth : FALLBACK_SCALE,
);
// A transform keeps the unscaled height in the layout, which would leave blank space under the preview.
const { height } = useElementSize(useTemplateRef<HTMLElement>('canvas'));
const scaledHeight = computed(() =>
  height.value ? `${height.value * scale.value + 2}px` : undefined,
);

provide(STATIC_PREVIEW_KEY, true);
</script>
