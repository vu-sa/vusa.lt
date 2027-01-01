<template>
  <article class="space-y-4 border-t border-border py-6" data-testid="result-question">
    <header>
      <h4 class="text-base font-semibold break-words text-foreground">
        {{ question.text }}
      </h4>
      <div class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-muted-foreground">
        <span class="font-mono">{{ question.code }}</span>
        <span aria-hidden="true">·</span>
        <span>{{ typeLabel }}</span>
        <InfoHint
          v-if="question.type === SurveyQuestionType.MultipleChoice"
          :title="typeLabel"
          :text="$t('surveys.results.multiple_hint')"
        />
        <span aria-hidden="true">·</span>
        <span data-testid="result-answered">{{ answeredText }}</span>
        <template v-for="fact in facts" :key="fact">
          <span aria-hidden="true">·</span>
          <span class="font-medium text-foreground">{{ fact }}</span>
        </template>
      </div>
    </header>

    <p v-if="question.answered === 0" class="text-sm text-muted-foreground">
      {{
        question.shown === 0 ? $t('surveys.results.never_shown') : $t('surveys.results.no_answers')
      }}
    </p>
    <template v-else>
      <SurveyResultMatrix v-if="question.rows.length > 0" :rows="question.rows" :locale />
      <SurveyResultBars
        v-if="question.rows.length === 0 && question.choices.length > 0"
        :choices="question.choices"
        :total="question.answered"
      />
      <div v-if="question.texts.length > 0">
        <p v-if="question.choices.length > 0" class="mb-2 text-xs u-caps text-muted-foreground">
          {{ $t('analytics.kinds.other') }}
        </p>
        <SurveyResultTexts :texts="question.texts" :total="question.text_total" />
      </div>
    </template>
  </article>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { InfoHint } from '@/Components/Patterns';
import { SurveyQuestionType } from '@/Types/enums';

import { formatNumber } from './format';
import SurveyResultBars from './SurveyResultBars.vue';
import SurveyResultMatrix from './SurveyResultMatrix.vue';
import SurveyResultTexts from './SurveyResultTexts.vue';
import type { ResultQuestion } from './types';

const props = defineProps<{
  question: ResultQuestion;
  typeLabel: string;
  completed: number;
  locale: string;
}>();

const answeredText = computed(() => {
  const { answered, shown } = props.question;
  return shown < props.completed
    ? $t('surveys.results.answered_of_shown', {
        answered: String(answered),
        shown: String(shown),
        completed: String(props.completed),
      })
    : $t('surveys.results.answered_of', { answered: String(answered), shown: String(shown) });
});

const facts = computed(() => {
  const { average, median, min, max, rows } = props.question;
  if (average === null || rows.length > 0) {
    return [];
  }
  return [
    $t('surveys.results.average_value', { value: formatNumber(average, props.locale) }),
    $t('surveys.results.median_value', { value: formatNumber(median, props.locale) }),
    ...(min === null
      ? []
      : [
          $t('surveys.editor.range_between', {
            min: formatNumber(min, props.locale),
            max: formatNumber(max, props.locale),
          }),
        ]),
  ];
});
</script>
