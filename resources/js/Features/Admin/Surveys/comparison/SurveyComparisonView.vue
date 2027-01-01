<template>
  <div class="max-w-4xl space-y-6" data-testid="survey-comparison">
    <div class="space-y-3 border-y border-border py-4">
      <p v-if="comparison.source" class="text-xs text-muted-foreground">
        {{
          $t('surveys.comparison.compared_with', {
            name: text(comparison.source.name),
            number: String(comparison.source.number),
          })
        }}
      </p>
      <SurveyComparisonSummary :comparison />
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <FormLocaleSwitch v-model:locale="locale" :available-locales="['lt', 'en']" />
      <label
        class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-medium text-foreground"
      >
        <Checkbox
          :model-value="onlyChanges"
          data-testid="comparison-only-changes"
          @update:model-value="onlyChanges = $event === true"
        />
        {{ $t('surveys.comparison.only_changes') }}
      </label>
    </div>

    <section v-if="comparison.settings.length > 0" class="space-y-3">
      <SectionHeading :title="$t('surveys.comparison.settings')" />
      <SurveyComparisonChanges :changes="comparison.settings" :locale />
    </section>

    <section
      v-for="(section, index) in sections"
      :key="section.id ?? `removed-${index}`"
      class="space-y-3"
      data-testid="comparison-section"
    >
      <header class="space-y-2">
        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
          <h3
            :class="[
              'text-base font-semibold',
              section.status === 'removed'
                ? 'text-muted-foreground line-through'
                : 'text-foreground',
            ]"
          >
            {{ text(section.title) }}
          </h3>
          <SurveyComparisonMarks :row="section" :locale :main="comparison.source" />
        </div>
        <SurveyComparisonChanges
          v-if="section.changes.length > 0"
          :changes="section.changes"
          :locale
        />
      </header>

      <ol
        v-if="questionsOf(section).length > 0"
        class="divide-y divide-border border-y border-border"
      >
        <li
          v-for="(question, questionIndex) in questionsOf(section)"
          :key="question.id ?? `removed-${questionIndex}`"
          class="space-y-2.5 py-4"
          data-testid="comparison-question"
          :data-status="question.status"
        >
          <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <p
              :class="[
                'min-w-0 text-sm font-semibold break-words',
                question.status === 'removed'
                  ? 'text-muted-foreground line-through'
                  : 'text-foreground',
              ]"
            >
              {{ text(question.text) || $t('surveys.editor.untitled_question') }}
            </p>
            <SurveyComparisonMarks :row="question" :locale :main="comparison.source" />
          </div>
          <p class="text-xs text-muted-foreground">
            <span class="font-mono">{{ question.code }}</span> · {{ typeLabel(question.type) }}
          </p>
          <SurveyComparisonChanges
            v-if="question.changes.length > 0"
            :changes="question.changes"
            :locale
          />
        </li>
      </ol>
    </section>

    <p
      v-if="sections.length === 0 && comparison.settings.length === 0"
      class="py-6 text-center text-sm text-muted-foreground"
    >
      {{ $t('surveys.comparison.identical') }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { FormLocaleSwitch, SectionHeading } from '@/Components/Patterns';
import { Checkbox } from '@/Components/ui/checkbox';

import type { LocalizedText, QuestionTypeOption, SurveyLocale } from '../types';
import { isRowChanged, isSectionChanged } from './comparisonSummary';
import SurveyComparisonChanges from './SurveyComparisonChanges.vue';
import SurveyComparisonMarks from './SurveyComparisonMarks.vue';
import SurveyComparisonSummary from './SurveyComparisonSummary.vue';
import type { ComparisonQuestion, ComparisonSection, SurveyComparisonData } from './types';

const props = defineProps<{
  comparison: SurveyComparisonData;
  questionTypes: QuestionTypeOption[];
}>();

const locale = ref<SurveyLocale>('lt');
const onlyChanges = ref(true);

const sections = computed(() =>
  onlyChanges.value
    ? props.comparison.sections.filter(isSectionChanged)
    : props.comparison.sections,
);

function questionsOf(section: ComparisonSection): ComparisonQuestion[] {
  return onlyChanges.value ? section.questions.filter(isRowChanged) : section.questions;
}

const text = (value: LocalizedText): string => value[locale.value] || value.lt;

const typeLabel = (type: string): string =>
  props.questionTypes.find((option) => option.value === type)?.label ?? type;
</script>
