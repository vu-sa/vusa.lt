<template>
  <div data-slot="expandable-description">
    <!-- v-html: sanitized on write (Institution::sanitizedHtmlTranslations) -->
    <div
      :id="contentId"
      ref="content"
      :class="[
        'typography rc-prose text-base text-muted-foreground',
        !expanded && 'max-h-54 overflow-hidden',
        collapsed && '[mask-image:linear-gradient(to_bottom,black_calc(100%-3lh),transparent)]',
      ]"
      v-html="html"
    />
    <button
      v-if="overflows"
      type="button"
      class="mt-2 inline-flex min-h-11 items-center text-sm font-bold text-brand underline decoration-brand/40 underline-offset-4 transition-colors hover:decoration-brand"
      :aria-expanded="expanded"
      :aria-controls="contentId"
      @click="expanded = !expanded"
    >
      {{ expanded ? $t('common.show_less') : $t('Skaityti daugiau') }}
    </button>
  </div>
</template>

<script setup lang="ts">
import { useResizeObserver } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, useId, useTemplateRef } from 'vue';

/**
 * Rich text cut by height, not `line-clamp`: a clamped box turns into `-webkit-box`, where paragraph
 * margins stop collapsing and the spacing changes on opening.
 */
defineProps<{
  html: string;
}>();

/** `max-h-54` in pixels: about eight lines. */
const COLLAPSED_HEIGHT = 216;

const contentId = `description-${useId()}`;
const content = useTemplateRef<HTMLElement>('content');
const expanded = ref(false);
const overflows = ref(false);

const collapsed = computed(() => overflows.value && !expanded.value);

useResizeObserver(content, () => {
  overflows.value = (content.value?.scrollHeight ?? 0) > COLLAPSED_HEIGHT;
});
</script>
