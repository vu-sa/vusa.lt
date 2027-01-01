<template>
  <dl class="space-y-3" data-testid="comparison-changes">
    <div v-for="(change, index) in changes" :key="index">
      <dt class="text-xs font-medium text-muted-foreground">
        {{ $t(PART_KEYS[change.part] ?? `surveys.comparison.parts.${change.part}`) }}
        <span v-if="change.status !== 'changed'" data-testid="comparison-change-status">
          · {{ $t(MARK_KEYS[change.status] ?? `surveys.comparison.marks.${change.status}`) }}
        </span>
        <span v-if="otherLocaleOnly(change)" data-testid="comparison-other-locale">
          · {{ $t('surveys.comparison.only_other_locale', { locale: otherLocale.toUpperCase() }) }}
        </span>
      </dt>
      <dd class="mt-0.5 text-sm text-foreground">
        <p v-if="isValue(change)" class="break-words">
          <del class="text-muted-foreground">{{ side(change.old, change) || '–' }}</del>
          <span aria-hidden="true"> → </span>
          <ins class="font-medium no-underline">{{ side(change.new, change) || '–' }}</ins>
        </p>
        <ActivityTextDiff v-else :old="side(change.old, change)" :new="side(change.new, change)" />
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

const PART_KEYS: Record<string, string> = {
  title: 'forms.fields.title',
  question: 'rich-content.form_question',
  help: 'surveys.fields.help',
  type: 'forms.fields.type_label',
  row: 'surveys.flow.rule_row',
  has_other: 'surveys.editor.other_readonly',
  is_required: 'surveys.fields.is_required',
  is_integer: 'surveys.fields.is_integer',
  description: 'forms.fields.description',
  welcome_text: 'surveys.fields.welcome_text',
  is_anonymous: 'surveys.fields.is_anonymous',
};

const MARK_KEYS: Record<string, string> = {
  changed: 'surveys.comparison.marks.changed',
  added: 'activity.attached',
  removed: 'activity.detached',
  moved: 'surveys.comparison.marks.moved',
};

/** Parts whose whole value is replaced, where marking single words would only run the two together. */
const VALUE_PARTS = new Set([
  'type',
  'has_other',
  'is_required',
  'is_integer',
  'is_anonymous',
  'number_min',
  'number_max',
  'row_order',
  'option_order',
  'path',
  'visible_if',
]);

const isValue = (change: ComparisonChange): boolean => VALUE_PARTS.has(change.part);

const otherLocale = computed<SurveyLocale>(() => (props.locale === 'lt' ? 'en' : 'lt'));

function otherLocaleOnly(change: ComparisonChange): boolean {
  return change.status === 'changed' && change.old?.[props.locale] === change.new?.[props.locale];
}

function side(text: LocalizedText | null, change: ComparisonChange): string | null {
  if (!text) {
    return null;
  }
  return otherLocaleOnly(change)
    ? text[otherLocale.value]
    : text[props.locale] || (change.status === 'changed' ? '' : text.lt);
}
</script>
