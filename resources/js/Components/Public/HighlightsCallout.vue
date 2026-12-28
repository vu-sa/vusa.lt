<template>
  <aside
    v-if="highlights && highlights.length > 0"
    :aria-labelledby="headingId"
    class="not-prose w-full max-w-full border-l-2 border-brand bg-secondary/50 p-5 md:p-6"
  >
    <div :id="headingId" class="u-eyebrow mb-4 flex items-center gap-2">
      <IFluentLightbulb24Regular class="size-4" aria-hidden="true" />
      {{ $t('Trumpai') }}
    </div>
    <ul class="space-y-3">
      <li v-for="(highlight, index) in highlights" :key="index" class="flex items-start gap-3">
        <span
          class="mt-0.5 flex size-5 shrink-0 items-center justify-center bg-brand-fill text-2xs font-bold text-brand-foreground"
        >
          {{ index + 1 }}
        </span>
        <!-- v-html: sanitized on write by HasHighlights -->
        <span
          class="min-w-0 text-sm leading-relaxed text-foreground [&_a]:text-brand [&_a]:underline [&_a]:underline-offset-2"
          v-html="highlight"
        />
      </li>
    </ul>
  </aside>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { useId } from 'vue';
import IFluentLightbulb24Regular from '~icons/fluent/lightbulb-24-regular';

/**
 * An article's or a page's "in short" summary. Hung off the brand rule like every other aside on this
 * surface, rather than the rounded red-tinted card it used to be — that card hardcoded `#bd2835`,
 * so it stayed light-mode red on a near-black page.
 */
defineProps<{
  highlights?: string[] | null;
}>();

const headingId = useId();
</script>
