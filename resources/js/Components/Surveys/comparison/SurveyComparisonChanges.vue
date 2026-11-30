<template>
  <dl class="space-y-3" data-testid="comparison-changes">
    <div v-for="(change, index) in changes" :key="index">
      <dt class="text-xs font-medium text-muted-foreground">
        {{ $t(`surveys.comparison.parts.${change.part}`) }}
        <span v-if="otherLocaleOnly(change)" data-testid="comparison-other-locale">
          · {{ $t('surveys.comparison.only_other_locale', { locale: otherLocale.toUpperCase() }) }}
        </span>
      </dt>
      <dd class="mt-0.5 text-sm text-foreground">
        <ActivityTextDiff :old="side(change.old, change)" :new="side(change.new, change)" />
      </dd>
    </div>
  </dl>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import ActivityTextDiff from '@/Components/ActivityLog/ActivityTextDiff.vue';

import type { LocalizedText, SurveyLocale } from '../types';

import type { ComparisonChange } from './types';

const props = defineProps<{
  changes: ComparisonChange[];
  locale: SurveyLocale;
}>();

const otherLocale = computed<SurveyLocale>(() => (props.locale === 'lt' ? 'en' : 'lt'));

function otherLocaleOnly(change: ComparisonChange): boolean {
  return change.status === 'changed' && change.old?.[props.locale] === change.new?.[props.locale];
}

function side(text: LocalizedText | null, change: ComparisonChange): string | null {
  if (!text) {
    return null;
  }
  return otherLocaleOnly(change) ? text[otherLocale.value] : text[props.locale] || (change.status === 'changed' ? '' : text.lt);
}
</script>
