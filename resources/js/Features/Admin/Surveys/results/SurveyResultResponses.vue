<template>
  <div class="@container/result-responses space-y-5" data-testid="result-responses">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="text-sm font-medium text-foreground tabular-nums" role="status" aria-live="polite">
        {{
          $t('surveys.results.response_position', {
            position: String(position),
            total: String(total),
          })
        }}
      </p>
      <div class="flex gap-1">
        <Button
          type="button"
          variant="outline"
          size="icon-lg"
          :disabled="position <= 1 || isFetching"
          :aria-label="$t('surveys.results.previous_response')"
          data-testid="previous-response"
          @click="position -= 1"
        >
          <ArrowLeft class="size-4" aria-hidden="true" />
        </Button>
        <Button
          type="button"
          variant="outline"
          size="icon-lg"
          :disabled="position >= total || isFetching"
          :aria-label="$t('surveys.results.next_response')"
          data-testid="next-response"
          @click="position += 1"
        >
          <ArrowRight class="size-4" aria-hidden="true" />
        </Button>
      </div>
    </div>

    <RecordAlert v-if="error || result?.is_available === false" tone="danger" role="alert">
      {{ error ?? $t('surveys.results.too_few_title') }}
      <template #actions>
        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          :disabled="isFetching"
          data-testid="retry-response"
          @click="execute()"
        >
          {{ $t('common.try_again') }}
        </Button>
      </template>
    </RecordAlert>
    <div v-else-if="!data" class="space-y-3">
      <Skeleton v-for="index in 4" :key="index" class="h-12 w-full" />
    </div>
    <div v-else class="space-y-8">
      <p v-if="data.submitted_at" class="text-xs text-muted-foreground">
        {{
          $t('reservations.record.submitted_on', {
            date: formatDateTime(data.submitted_at, { locale }) || data.submitted_at,
          })
        }}
      </p>
      <section v-for="section in data.sections" :key="section.id">
        <SectionHeading :title="section.title" />
        <dl class="divide-y divide-border">
          <div
            v-for="question in section.questions"
            :key="question.id"
            class="grid gap-1 py-3 @lg/result-responses:grid-cols-2 @lg/result-responses:gap-6"
          >
            <dt class="text-sm break-words text-muted-foreground">
              {{ question.text }}
            </dt>
            <dd class="space-y-1 text-sm break-words text-foreground">
              <p
                v-for="(answer, index) in question.answers"
                :key="index"
                class="whitespace-pre-line"
              >
                <span v-if="answer.label" class="text-muted-foreground">{{ answer.label }}: </span
                >{{ answer.value }}
              </p>
              <p v-if="question.answers.length === 0" class="text-muted-foreground italic">
                {{
                  question.shown
                    ? $t('surveys.results.not_answered')
                    : $t('surveys.results.not_shown')
                }}
              </p>
            </dd>
          </div>
        </dl>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ArrowLeft, ArrowRight } from '@lucide/vue';
import { trans as $t, getActiveLanguage } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { RecordAlert, SectionHeading } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';
import { useApi } from '@/Composables/useApi';
import { formatDateTime } from '@/Utils/dateTime';

import type { SurveyResponseResult } from './types';

const props = defineProps<{
  surveyId: string;
  initialTotal: number;
  refreshVersion?: number;
}>();

const locale = getActiveLanguage();

const position = ref(1);

const url = computed(() =>
  route('api.v1.admin.surveys.results.show', { survey: props.surveyId, position: position.value }),
);

const {
  data: result,
  error,
  isFetching,
  execute,
} = useApi<SurveyResponseResult>(url, {
  refetch: true,
  showErrorToast: false,
  updateDataOnError: true,
});

watch(
  () => props.refreshVersion,
  () => void execute(),
);

/** Null while another response is on its way, so a number never stands over someone else's answers. */
const data = computed(() =>
  result.value?.is_available && result.value.position === position.value ? result.value : null,
);

const total = computed(() =>
  result.value?.is_available ? result.value.total : props.initialTotal,
);
</script>
