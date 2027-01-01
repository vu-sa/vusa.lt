<template>
  <div class="@container/survey-summary max-w-4xl space-y-10">
    <div class="grid gap-10 @4xl/survey-summary:grid-cols-2 @4xl/survey-summary:gap-12">
      <OverviewSection variant="home" :title="$t('forms.fields.description')" :icon="FileText">
        <p
          v-if="survey.description"
          class="text-sm leading-relaxed whitespace-pre-line text-foreground"
        >
          {{ survey.description }}
        </p>
        <p v-else class="text-sm text-muted-foreground">
          {{ $t('surveys.helpers.description_empty') }}
        </p>
      </OverviewSection>

      <OverviewSection
        variant="home"
        :title="$t('surveys.fields.welcome_text')"
        :icon="MessageSquareQuote"
      >
        <p
          v-if="survey.welcome_text"
          class="text-sm leading-relaxed whitespace-pre-line text-foreground"
        >
          {{ survey.welcome_text }}
        </p>
        <p v-else class="text-sm text-muted-foreground">
          {{ $t('surveys.helpers.welcome_empty') }}
        </p>
      </OverviewSection>
    </div>

    <OverviewSection variant="home" :title="$t('surveys.sections.publishing')" :icon="Globe">
      <RecordAlert
        v-if="!limeSurveyConfigured && !survey.is_published"
        tone="attention"
        data-testid="publishing-unavailable"
      >
        {{ $t('surveys.publish_errors.not_configured') }}
      </RecordAlert>

      <p
        v-else-if="isPublishFailed"
        class="text-sm break-words text-muted-foreground"
        data-testid="publishing-failed-details"
      >
        {{ survey.sync_error_message || $t('surveys.publishing.no_error_details') }}
      </p>

      <RecordAlert v-else-if="survey.status === SurveyStatus.Approved" tone="neutral">
        {{ $t('surveys.publishing.queued') }}
      </RecordAlert>

      <p v-else-if="!survey.is_published" class="text-sm text-muted-foreground">
        {{ $t('surveys.publishing.not_published') }}
      </p>

      <div v-else class="space-y-4">
        <RuledGrid as="dl" :columns="{ base: 1, sm: 2, lg: 3 }">
          <div class="px-4 py-3">
            <dt class="text-2xs u-caps text-muted-foreground">
              {{ $t('surveys.publishing.completed') }}
            </dt>
            <dd class="mt-1 text-lg font-semibold text-foreground tabular-nums">
              {{ survey.response_stats?.completed ?? 0 }}
            </dd>
          </div>
          <div class="px-4 py-3">
            <dt class="text-2xs u-caps text-muted-foreground">
              {{ $t('surveys.publishing.incomplete') }}
            </dt>
            <dd class="mt-1 text-lg font-semibold text-foreground tabular-nums">
              {{ survey.response_stats?.incomplete ?? 0 }}
            </dd>
          </div>
          <div class="px-4 py-3">
            <dt class="text-2xs u-caps text-muted-foreground">
              {{ $t('common.total') }}
            </dt>
            <dd class="mt-1 text-lg font-semibold text-foreground tabular-nums">
              {{ survey.response_stats?.total ?? 0 }}
            </dd>
          </div>
        </RuledGrid>

        <dl class="divide-y divide-border border-y border-border text-sm">
          <div
            v-if="survey.limesurvey_url"
            class="flex flex-wrap items-center justify-between gap-2 py-2.5"
          >
            <dt class="text-muted-foreground">
              {{ $t('surveys.publishing.public_link') }}
            </dt>
            <dd>
              <a
                :href="safeHref(survey.limesurvey_url)"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 font-medium u-link"
              >
                <span>{{ entityText('open', 'survey') }}</span>
                <ExternalLink class="size-3.5" aria-hidden="true" />
              </a>
            </dd>
          </div>
          <div
            v-if="survey.limesurvey_survey_id"
            class="flex flex-wrap items-center justify-between gap-2 py-2.5"
          >
            <dt class="text-muted-foreground">
              {{ $t('surveys.publishing.survey_number') }}
            </dt>
            <dd class="font-mono text-foreground tabular-nums">
              {{ survey.limesurvey_survey_id }}
            </dd>
          </div>
          <div
            v-if="survey.stats_synced_at"
            class="flex flex-wrap items-center justify-between gap-2 py-2.5"
          >
            <dt class="text-muted-foreground">
              {{ $t('surveys.publishing.last_updated') }}
            </dt>
            <dd class="text-foreground tabular-nums">
              {{ formatDateTime(survey.stats_synced_at) }}
            </dd>
          </div>
        </dl>
      </div>
    </OverviewSection>
  </div>
</template>

<script setup lang="ts">
import { ExternalLink, FileText, Globe, MessageSquareQuote } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { RuledGrid } from '@/Components/Brand';
import { OverviewSection, RecordAlert } from '@/Components/Patterns';
import { SurveyStatus } from '@/Types/enums';
import { formatDateTime } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import { safeHref } from '@/Utils/safeHref';

import type { SurveyDetail } from './types';

defineProps<{
  survey: SurveyDetail;
  limeSurveyConfigured: boolean;
  isPublishFailed: boolean;
}>();
</script>
