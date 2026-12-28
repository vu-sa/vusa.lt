<template>
  <div class="max-w-prose" data-slot="clamped-text">
    <p
      ref="paragraph"
      :class="[
        'text-sm leading-relaxed wrap-anywhere whitespace-pre-line text-foreground',
        !expanded && 'line-clamp-3',
      ]"
    >
      {{ text }}
    </p>
    <button
      v-if="overflows || expanded"
      type="button"
      class="mt-1 text-sm text-muted-foreground underline underline-offset-4 hover:text-foreground pointer-coarse:min-h-11"
      :aria-expanded="expanded"
      @click="expanded = !expanded"
    >
      {{ expanded ? $t('common.show_less') : $t('common.show_more') }}
    </button>
  </div>
</template>

<script setup lang="ts">
import { useResizeObserver } from '@vueuse/core';
import { ref, useTemplateRef } from 'vue';

/** Plain text cut to three lines until the reader asks for the rest. */
defineProps<{ text: string }>();

const paragraph = useTemplateRef<HTMLElement>('paragraph');
const expanded = ref(false);
const overflows = ref(false);

useResizeObserver(paragraph, () => {
  const element = paragraph.value;
  if (element && !expanded.value) overflows.value = element.scrollHeight - element.clientHeight > 1;
});
</script>
