<template>
  <div class="max-w-4xl space-y-5" data-testid="template-readonly-content">
    <EmptyState
      v-if="!latestVersion"
      mode="empty"
      :icon="SurveyTemplateIcon"
      :title="$t('surveys.template.unpublished')"
      :description="$t('surveys.template.unpublished_readonly')"
      data-testid="template-readonly-unpublished"
    />

    <template v-else>
      <FormLocaleSwitch v-model:locale="locale" :available-locales="LOCALES" />

      <div v-if="loading" class="space-y-3 py-2" data-testid="template-readonly-loading">
        <Skeleton v-for="n in 3" :key="n" class="h-14 w-full" />
      </div>

      <RecordAlert
        v-else-if="loadError"
        tone="danger"
        role="alert"
        data-testid="template-readonly-error"
      >
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span>{{ loadError }}</span>
          <Button
            type="button"
            variant="outline"
            size="sm"
            voice="sentence"
            data-testid="template-readonly-retry"
            @click="loadLatest"
          >
            {{ $t('common.try_again') }}
          </Button>
        </div>
      </RecordAlert>

      <div v-else-if="payload" class="space-y-6">
        <dl
          v-if="kind === 'survey' && payload.tree.settings"
          class="divide-y divide-border border-y border-border text-sm"
          data-testid="template-readonly-settings"
        >
          <div class="space-y-1 py-2.5">
            <dt class="text-2xs u-caps text-muted-foreground">
              {{ $t('forms.fields.description') }}
            </dt>
            <dd class="whitespace-pre-line text-foreground">
              {{
                settingText(payload.tree.settings.description) ||
                $t('surveys.helpers.description_empty')
              }}
            </dd>
          </div>
          <div class="space-y-1 py-2.5">
            <dt class="text-2xs u-caps text-muted-foreground">
              {{ $t('surveys.fields.welcome_text') }}
            </dt>
            <dd class="whitespace-pre-line text-foreground">
              {{
                settingText(payload.tree.settings.welcome_text) ||
                $t('surveys.helpers.welcome_empty')
              }}
            </dd>
          </div>
          <div class="flex items-center justify-between gap-2 py-2.5">
            <dt class="text-muted-foreground">
              {{ $t('surveys.facts.anonymity') }}
            </dt>
            <dd class="font-medium text-foreground">
              {{
                payload.tree.settings.is_anonymous
                  ? $t('surveys.facts.anonymous_yes')
                  : $t('surveys.facts.anonymous_no')
              }}
            </dd>
          </div>
        </dl>

        <SurveyReadOnlyView
          :sections
          :locale
          :type-map
          :type-label
          :hide-section-header="kind === 'question'"
        />
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { SurveyTemplateIcon } from '@/Components/icons';
import { EmptyState, FormLocaleSwitch, RecordAlert } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';
import { apiRequest } from '@/Composables/useApi';

import SurveyReadOnlyView from './SurveyReadOnlyView.vue';
import { fromTemplateTree } from './surveyTemplateInsertion';
import type {
  LocalizedText,
  QuestionTypeOption,
  SurveyLocale,
  SurveyTemplateKind,
  SurveyTemplateVersionPayload,
  SurveyTemplateVersionSummary,
} from './types';

const LOCALES: SurveyLocale[] = ['lt', 'en'];

const props = defineProps<{
  templateId: string;
  kind: SurveyTemplateKind;
  latestVersion: SurveyTemplateVersionSummary | null;
  questionTypes: QuestionTypeOption[];
}>();

const locale = ref<SurveyLocale>('lt');
const loading = ref(false);
const loadError = ref<string | null>(null);
const payload = ref<SurveyTemplateVersionPayload | null>(null);
let fetchSeq = 0;

const typeMap = computed<Record<string, QuestionTypeOption>>(() =>
  Object.fromEntries(props.questionTypes.map((type) => [type.value, type])),
);
const typeLabel = (type: string): string => typeMap.value[type]?.label ?? type;

const sections = computed(() => (payload.value ? fromTemplateTree(payload.value.tree) : []));

function settingText(value: LocalizedText): string {
  return value[locale.value].trim() || value.lt.trim();
}

async function loadLatest(): Promise<void> {
  if (!props.latestVersion) {
    payload.value = null;
    loading.value = false;
    loadError.value = null;
    return;
  }

  const token = ++fetchSeq;
  loading.value = true;
  loadError.value = null;

  const url = route('api.v1.admin.surveyTemplates.versions.show', {
    surveyTemplate: props.templateId,
    version: props.latestVersion.id,
  });
  const result = await apiRequest<SurveyTemplateVersionPayload>(url);
  if (token !== fetchSeq) {
    return;
  }
  loading.value = false;

  if (!result.ok || !result.data) {
    payload.value = null;
    loadError.value = result.message ?? $t('surveys.template.content_load_error');
    return;
  }

  payload.value = result.data;
}

watch(
  () => [props.templateId, props.latestVersion?.id],
  () => {
    void loadLatest();
  },
  { immediate: true },
);
</script>
