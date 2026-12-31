<template>
  <div class="max-w-4xl space-y-6" data-testid="survey-results">
    <RecordAlert v-if="error" tone="danger" role="alert">
      {{ error }}
      <template #actions>
        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          :disabled="isFetching"
          data-testid="retry-results"
          @click="execute()"
        >
          {{ $t('common.try_again') }}
        </Button>
      </template>
    </RecordAlert>

    <div v-else-if="!data" class="space-y-4" data-testid="results-loading">
      <Skeleton class="h-10 w-64" />
      <Skeleton v-for="index in 3" :key="index" class="h-32 w-full" />
    </div>

    <EmptyState
      v-else-if="!data.is_available"
      mode="empty"
      :icon="BarChart3"
      :title="isAnonymous ? $t('surveys.results.too_few_title') : $t('surveys.results.none_title')"
      :description="
        isAnonymous ? $t('surveys.results.too_few_hint', { minimum: String(data.minimum) }) : ''
      "
    >
      <template #action>
        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          :disabled="isFetching"
          data-testid="check-again"
          @click="refreshResults"
        >
          <RefreshCw :class="['size-4', isFetching && 'animate-spin']" aria-hidden="true" />
          {{ $t('surveys.results.refresh') }}
        </Button>
      </template>
    </EmptyState>

    <template v-else>
      <RuledGrid as="dl" :columns="{ base: 1, sm: 3 }">
        <div v-for="fact in facts" :key="fact.label" class="px-4 py-3">
          <dt class="text-2xs u-caps text-muted-foreground">
            {{ fact.label }}
          </dt>
          <dd class="mt-1 text-lg font-semibold text-foreground tabular-nums">
            {{ fact.value }}
          </dd>
        </div>
      </RuledGrid>

      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
          <SegmentedToggle
            v-model="view"
            class="sm:max-w-xs"
            size="md"
            voice="sentence"
            :options="viewOptions"
            :label="$t('dutiables.timeline.filters.view')"
          />
          <InfoHint :title="$t('shell.palette.results')">
            <p>
              {{
                $t('surveys.results.not_stored', { time: formatTime(data.fetched_at, { locale }) })
              }}
            </p>
            <p v-if="isAnonymous">
              {{ $t('surveys.results.anonymous_hint') }}
            </p>
          </InfoHint>
        </div>
        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          :disabled="isFetching"
          data-testid="refresh-results"
          @click="refreshResults"
        >
          <RefreshCw :class="['size-4', isFetching && 'animate-spin']" aria-hidden="true" />
          {{ $t('surveys.results.refresh') }}
        </Button>
      </div>

      <SurveyResultResponses
        v-if="view === 'responses'"
        :survey-id
        :initial-total="data.completed"
        :refresh-version
      />
      <template v-else>
        <section v-for="section in data.sections" :key="section.id">
          <SectionHeading :title="section.title" />
          <SurveyResultQuestion
            v-for="question in section.questions"
            :key="question.id"
            :question
            :type-label="typeLabel(question.type)"
            :completed="data.completed"
            :locale
          />
        </section>
      </template>
    </template>
  </div>
</template>

<script setup lang="ts">
import { BarChart3, RefreshCw } from '@lucide/vue';
import { trans as $t, getActiveLanguage } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { RuledGrid } from '@/Components/Brand';
import { EmptyState, InfoHint, RecordAlert, SectionHeading } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import { Skeleton } from '@/Components/ui/skeleton';
import { useApi } from '@/Composables/useApi';
import { formatTime } from '@/Utils/dateTime';

import type { QuestionTypeOption } from '../types';
import { formatShare } from './format';
import SurveyResultQuestion from './SurveyResultQuestion.vue';
import SurveyResultResponses from './SurveyResultResponses.vue';
import type { SurveyResultsData } from './types';

const props = defineProps<{
  surveyId: string;
  isAnonymous: boolean;
  questionTypes: QuestionTypeOption[];
  /** From the hourly sync; the results themselves hold completed responses only. */
  stats: { completed: number; incomplete: number; total: number } | null;
}>();

type ResultView = 'statistics' | 'responses';

const locale = getActiveLanguage();
const view = ref<ResultView>('statistics');
const refreshVersion = ref(0);

const { data, error, isFetching, execute } = useApi<SurveyResultsData>(
  route('api.v1.admin.surveys.results.index', { survey: props.surveyId }),
  { showErrorToast: false, updateDataOnError: true },
);

function refreshResults(): void {
  refreshVersion.value++;
  void execute();
}

const viewOptions = computed<{ value: ResultView; label: string }[]>(() => [
  { value: 'statistics', label: $t('shell.sections.statistika') },
  { value: 'responses', label: $t('surveys.results.responses') },
]);

const facts = computed(() => {
  const completed = data.value?.is_available ? data.value.completed : 0;
  const { stats } = props;

  return [
    { label: $t('surveys.publishing.completed'), value: String(completed) },
    ...(stats === null
      ? []
      : [
          { label: $t('surveys.publishing.incomplete'), value: String(stats.incomplete) },
          {
            label: $t('surveys.results.completion_rate'),
            value: formatShare(stats.completed, stats.completed + stats.incomplete),
          },
        ]),
  ];
});

const typeLabel = (type: string): string =>
  props.questionTypes.find((option) => option.value === type)?.label ?? type;
</script>
