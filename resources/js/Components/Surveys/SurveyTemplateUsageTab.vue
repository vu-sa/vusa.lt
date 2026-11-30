<template>
  <div class="max-w-4xl space-y-8" data-testid="template-usage-tab">
    <EmptyState
      v-if="isEmpty"
      mode="empty"
      :icon="SurveyTemplateIcon"
      :title="$t('surveys.template.usage_empty_title')"
      :description="$t('surveys.template.usage_empty_description')"
    />

    <template v-else>
      <section v-if="hasSurveys" class="space-y-3" data-testid="usage-surveys-group">
        <h3 class="text-xs font-semibold uppercase tracking-[0.06em] text-muted-foreground">
          {{ $t('surveys.template.usage_surveys') }}
        </h3>

        <ul
          v-if="usage.surveys.length > 0"
          class="divide-y divide-border border-y border-border"
        >
          <li
            v-for="survey in usage.surveys"
            :key="survey.id"
            class="flex flex-wrap items-center justify-between gap-3 py-3"
            data-testid="usage-survey-row"
          >
            <div class="min-w-0 flex-1">
              <Link
                v-if="survey.can_view"
                :href="route('surveys.show', survey.id)"
                class="block truncate text-sm font-medium text-foreground hover:text-brand hover:underline"
              >
                {{ survey.name || $t('Be pavadinimo') }}
              </Link>
              <p v-else class="truncate text-sm font-medium text-foreground">
                {{ survey.name || $t('Be pavadinimo') }}
              </p>
              <p class="mt-0.5 text-xs text-muted-foreground">
                {{ surveyMeta(survey) }}
              </p>
            </div>
            <StatusBadge
              v-if="surveyStatuses[survey.status]"
              :status="surveyStatuses[survey.status]"
              class="shrink-0"
            />
          </li>
        </ul>

        <p
          v-if="usage.hidden_count > 0"
          class="text-xs text-muted-foreground"
          data-testid="usage-hidden-surveys"
        >
          {{ $t('surveys.template.usage_hidden', { count: String(usage.hidden_count) }) }}
        </p>
      </section>

      <section v-if="hasTemplates" class="space-y-3" data-testid="usage-templates-group">
        <h3 class="text-xs font-semibold uppercase tracking-[0.06em] text-muted-foreground">
          {{ $t('surveys.template.usage_templates') }}
        </h3>

        <ul
          v-if="usage.templates.length > 0"
          class="divide-y divide-border border-y border-border"
        >
          <li
            v-for="item in usage.templates"
            :key="item.id"
            class="flex flex-wrap items-center justify-between gap-3 py-3"
            data-testid="usage-template-row"
          >
            <div class="min-w-0 flex-1">
              <Link
                v-if="item.can_view"
                :href="route('surveyTemplates.show', item.id)"
                class="block truncate text-sm font-medium text-foreground hover:text-brand hover:underline"
              >
                {{ item.name || $t('Be pavadinimo') }}
              </Link>
              <p v-else class="truncate text-sm font-medium text-foreground">
                {{ item.name || $t('Be pavadinimo') }}
              </p>
              <p class="mt-0.5 text-xs text-muted-foreground">
                {{ templateMeta(item) }}
              </p>
            </div>
          </li>
        </ul>

        <p
          v-if="usage.hidden_template_count > 0"
          class="text-xs text-muted-foreground"
          data-testid="usage-hidden-templates"
        >
          {{ $t('surveys.template.usage_hidden', { count: String(usage.hidden_template_count) }) }}
        </p>
      </section>
    </template>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { SurveyTemplateIcon } from '@/Components/icons';
import { EmptyState, StatusBadge } from '@/Components/Patterns';
import { surveyStatuses } from '@/Constants/statusIcons';

import type {
  SurveyTemplateUsageData,
  SurveyTemplateUsageSurvey,
  SurveyTemplateUsageTemplate,
} from './types';

const props = defineProps<{
  usage: SurveyTemplateUsageData;
}>();

const hasSurveys = computed(() => props.usage.surveys.length > 0 || props.usage.hidden_count > 0);
const hasTemplates = computed(() => props.usage.templates.length > 0 || props.usage.hidden_template_count > 0);
const isEmpty = computed(() => !hasSurveys.value && !hasTemplates.value);

function surveyMeta(survey: SurveyTemplateUsageSurvey): string {
  return [
    survey.tenant,
    $t('surveys.template.version_number', { number: String(survey.version_number) }),
  ].filter(Boolean).join(' · ');
}

function templateMeta(template: SurveyTemplateUsageTemplate): string {
  return [
    $t(`surveys.template.kind.${template.kind}`),
    template.tenant ?? $t('surveys.template.shared'),
  ].filter(Boolean).join(' · ');
}
</script>
