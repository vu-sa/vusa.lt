<template>
  <p
    v-if="text"
    :lang="other"
    class="mt-1.5 flex items-start gap-2 text-xs leading-relaxed text-muted-foreground"
    data-testid="other-locale-text"
  >
    <LocaleFlag :locale="other" class="mt-0.5 shrink-0" />
    <span class="sr-only">{{ other.toUpperCase() }}:</span>
    <span class="min-w-0 whitespace-pre-line break-words">{{ text }}</span>
  </p>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import LocaleFlag from '@/Components/Shared/LocaleFlag.vue';

import type { LocalizedText, SurveyLocale } from './types';

/** The same text in the language not being edited, so translating needs no switching back and forth. */
const props = defineProps<{
  value: LocalizedText;
  locale: SurveyLocale;
}>();

const other = computed<SurveyLocale>(() => (props.locale === 'lt' ? 'en' : 'lt'));
const text = computed(() => props.value[other.value]?.trim() ?? '');
</script>
