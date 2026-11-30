<template>
  <div class="space-y-5" data-testid="result-responses">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="text-sm font-medium tabular-nums text-foreground" role="status" aria-live="polite">
        {{ $t('surveys.results.response_position', { position: String(position), total: String(total) }) }}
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

    <p v-if="error" role="alert" class="border-l-2 border-status-danger bg-status-danger-surface px-4 py-3 text-sm text-foreground">
      {{ error }}
    </p>
    <div v-else-if="!data" class="space-y-3">
      <Skeleton v-for="index in 4" :key="index" class="h-12 w-full" />
    </div>
    <div v-else :class="['space-y-8', isFetching && 'opacity-60']">
      <p v-if="data.submitted_at" class="text-xs text-muted-foreground">
        {{ $t('surveys.results.submitted_at', { date: data.submitted_at }) }}
      </p>
      <section v-for="section in data.sections" :key="section.id">
        <SectionHeading :title="section.title" />
        <dl class="divide-y divide-border">
          <div v-for="question in section.questions" :key="question.id" class="grid gap-1 py-3 sm:grid-cols-2 sm:gap-6">
            <dt class="text-sm break-words text-muted-foreground">
              {{ question.text }}
            </dt>
            <dd class="space-y-1 text-sm break-words text-foreground">
              <p v-for="(answer, index) in question.answers" :key="index" class="whitespace-pre-line">
                <span v-if="answer.label" class="text-muted-foreground">{{ answer.label }}: </span>{{ answer.value }}
              </p>
              <p v-if="question.answers.length === 0" class="italic text-muted-foreground">
                {{ question.shown ? $t('surveys.results.not_answered') : $t('surveys.results.not_shown') }}
              </p>
            </dd>
          </div>
        </dl>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { ArrowLeft, ArrowRight } from '@lucide/vue';
import { computed, ref } from 'vue';

import { SectionHeading } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';
import { useApi } from '@/Composables/useApi';

import type { SurveyResponseData } from './types';

const props = defineProps<{
  surveyId: string;
  initialTotal: number;
}>();

const position = ref(1);

const url = computed(() => route('api.v1.admin.surveys.results.show', { survey: props.surveyId, position: position.value }));

const { data, error, isFetching } = useApi<SurveyResponseData>(url, { refetch: true, showErrorToast: false });

const total = computed(() => data.value?.total ?? props.initialTotal);
</script>
