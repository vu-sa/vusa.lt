<template>
  <div class="max-w-4xl space-y-10">
    <div class="grid gap-10 xl:grid-cols-2 xl:gap-12">
      <OverviewSection variant="home" :title="$t('surveys.fields.description')" :icon="FileText">
        <p v-if="survey.description" class="whitespace-pre-line text-sm leading-relaxed text-foreground">
          {{ survey.description }}
        </p>
        <p v-else class="text-sm text-muted-foreground">
          {{ $t('surveys.helpers.description_empty') }}
        </p>
      </OverviewSection>

      <OverviewSection variant="home" :title="$t('surveys.fields.welcome_text')" :icon="MessageSquareQuote">
        <p v-if="survey.welcome_text" class="whitespace-pre-line text-sm leading-relaxed text-foreground">
          {{ survey.welcome_text }}
        </p>
        <p v-else class="text-sm text-muted-foreground">
          {{ $t('surveys.helpers.welcome_empty') }}
        </p>
      </OverviewSection>
    </div>

    <OverviewSection variant="home" :title="$t('surveys.sections.publishing')" :icon="Globe">
      <p
        v-if="!limeSurveyConfigured && !survey.is_published"
        class="border-l-2 border-status-attention bg-status-attention-surface px-4 py-3 text-sm text-foreground"
        data-testid="publishing-unavailable"
      >
        {{ $t('surveys.publishing.unavailable') }}
      </p>

      <p
        v-else-if="isPublishFailed"
        class="text-sm break-words text-muted-foreground"
        data-testid="publishing-failed-details"
      >
        {{ survey.sync_error_message || $t('surveys.publishing.no_error_details') }}
      </p>

      <p
        v-else-if="survey.status === SurveyStatus.Approved"
        class="border-l-2 border-status-info bg-status-info-surface px-4 py-3 text-sm text-foreground"
      >
        {{ $t('surveys.publishing.queued') }}
      </p>

      <p v-else-if="!survey.is_published" class="text-sm text-muted-foreground">
        {{ $t('surveys.publishing.not_published') }}
      </p>

      <div v-else class="space-y-4">
        <RuledGrid as="dl" :columns="{ base: 1, sm: 2, lg: 3 }">
          <div class="px-4 py-3">
            <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-muted-foreground">
              {{ $t('surveys.publishing.completed') }}
            </dt>
            <dd class="mt-1 text-lg font-semibold tabular-nums text-foreground">
              {{ survey.response_stats?.completed ?? 0 }}
            </dd>
          </div>
          <div class="px-4 py-3">
            <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-muted-foreground">
              {{ $t('surveys.publishing.incomplete') }}
            </dt>
            <dd class="mt-1 text-lg font-semibold tabular-nums text-foreground">
              {{ survey.response_stats?.incomplete ?? 0 }}
            </dd>
          </div>
          <div class="px-4 py-3">
            <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-muted-foreground">
              {{ $t('surveys.publishing.total') }}
            </dt>
            <dd class="mt-1 text-lg font-semibold tabular-nums text-foreground">
              {{ survey.response_stats?.total ?? 0 }}
            </dd>
          </div>
        </RuledGrid>

        <dl class="divide-y divide-border border-y border-border text-sm">
          <div v-if="survey.limesurvey_url" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
            <dt class="text-muted-foreground">
              {{ $t('surveys.publishing.public_link') }}
            </dt>
            <dd>
              <a
                :href="safeHref(survey.limesurvey_url)"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 font-medium text-brand underline underline-offset-4"
              >
                <span>{{ $t('surveys.actions.open_survey') }}</span>
                <ExternalLink class="size-3.5" aria-hidden="true" />
              </a>
            </dd>
          </div>
          <div v-if="survey.limesurvey_survey_id" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
            <dt class="text-muted-foreground">
              {{ $t('surveys.publishing.survey_number') }}
            </dt>
            <dd class="font-mono tabular-nums text-foreground">
              {{ survey.limesurvey_survey_id }}
            </dd>
          </div>
          <div v-if="survey.stats_synced_at" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
            <dt class="text-muted-foreground">
              {{ $t('surveys.publishing.last_updated') }}
            </dt>
            <dd class="tabular-nums text-foreground">
              {{ formatDateTime(survey.stats_synced_at) }}
            </dd>
          </div>
        </dl>
      </div>
    </OverviewSection>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { ExternalLink, FileText, Globe, MessageSquareQuote } from '@lucide/vue';

import { RuledGrid } from '@/Components/Brand';
import { OverviewSection } from '@/Components/Patterns';
import { SurveyStatus } from '@/Types/enums';
import { formatDateTime } from '@/Utils/dateTime';
import { safeHref } from '@/Utils/safeHref';

import type { SurveyDetail } from './types';

defineProps<{
  survey: SurveyDetail;
  limeSurveyConfigured: boolean;
  isPublishFailed: boolean;
}>();
</script>
