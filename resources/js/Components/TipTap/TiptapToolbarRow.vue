<template>
  <div
    :class="[
      'tiptap-toolbar flex items-start',
      !floating && 'rounded-t-md border-b border-border bg-(--inset)',
    ]"
    role="toolbar"
    :aria-label="$t('rich-content.toolbar')"
  >
    <div
      ref="row"
      :class="[
        'u-scrollbar-thin min-w-0 flex-1 overflow-x-auto p-1',
        hasMore && 'mask-r-from-[calc(100%-2rem)]',
      ]"
      data-testid="tiptap-toolbar-row"
    >
      <!-- Same height as the end tools, so both line up whatever the row holds and when it scrolls. -->
      <div class="flex min-h-9 w-max min-w-full items-center gap-0.5">
        <slot />
      </div>
    </div>
    <div v-if="$slots.end" class="flex min-h-11 shrink-0 items-center gap-0.5 p-1">
      <slot name="end" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { useResizeObserver, useScroll } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, useTemplateRef } from 'vue';

defineProps<{
  /** Inside a floating panel, which brings its own ground and frame. */
  floating?: boolean;
}>();

const row = useTemplateRef<HTMLElement>('row');
const { arrivedState, measure } = useScroll(row);
useResizeObserver(row, measure);

/** Tools hidden past the right edge fade out, so a cut-off row does not look complete. */
const hasMore = computed(() => !arrivedState.right);
</script>
