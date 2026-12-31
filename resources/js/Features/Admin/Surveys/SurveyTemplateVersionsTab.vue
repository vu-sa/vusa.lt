<template>
  <div class="max-w-4xl" data-testid="template-versions-tab">
    <EmptyState
      v-if="versions.length === 0"
      mode="empty"
      :icon="SurveyTemplateIcon"
      :title="$t('surveys.template.versions_empty_title')"
      :description="$t('surveys.template.versions_empty_description')"
    />

    <ul v-else class="divide-y divide-border border-y border-border">
      <li
        v-for="version in versions"
        :key="version.id"
        class="flex flex-wrap items-center justify-between gap-3 py-3"
        data-testid="template-version-row"
      >
        <div class="min-w-0 flex-1">
          <p class="text-sm font-medium text-foreground">
            {{ $t('surveys.template.version_number', { number: String(version.number) }) }}
          </p>
          <p class="mt-0.5 text-xs text-muted-foreground">
            {{ versionMeta(version) }}
          </p>
        </div>

        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          :data-testid="`preview-version-${version.number}`"
          @click="openPreview(version)"
        >
          {{ $t('files.ui.preview') }}
        </Button>
      </li>
    </ul>

    <Dialog v-model:open="previewOpen">
      <DialogContent class="max-w-3xl" data-testid="version-preview-dialog">
        <DialogHeader>
          <DialogTitle>
            {{
              selectedVersion
                ? $t('surveys.template.version_number', { number: String(selectedVersion.number) })
                : ''
            }}
          </DialogTitle>
          <DialogDescription v-if="selectedVersion">
            {{ versionMeta(selectedVersion) }}
          </DialogDescription>
        </DialogHeader>

        <div class="space-y-4">
          <FormLocaleSwitch v-model:locale="previewLocale" :available-locales="LOCALES" />

          <div v-if="loading" class="space-y-3 py-2" data-testid="version-preview-loading">
            <Skeleton v-for="n in 3" :key="n" class="h-14 w-full" />
          </div>

          <RecordAlert
            v-else-if="loadError"
            tone="danger"
            role="alert"
            data-testid="version-preview-error"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span>{{ loadError }}</span>
              <Button
                type="button"
                variant="outline"
                size="sm"
                voice="sentence"
                data-testid="version-preview-retry"
                @click="retryPreview"
              >
                {{ $t('common.try_again') }}
              </Button>
            </div>
          </RecordAlert>

          <div v-else-if="loadedPayload" class="max-h-[65dvh] space-y-6 overflow-y-auto pr-1">
            <dl
              v-if="kind === 'survey' && loadedPayload.tree.settings"
              class="divide-y divide-border border-y border-border text-sm"
              data-testid="version-preview-settings"
            >
              <div class="space-y-1 py-2.5">
                <dt class="text-2xs u-caps text-muted-foreground">
                  {{ $t('forms.fields.description') }}
                </dt>
                <dd class="whitespace-pre-line text-foreground">
                  {{
                    settingText(loadedPayload.tree.settings.description) ||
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
                    settingText(loadedPayload.tree.settings.welcome_text) ||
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
                    loadedPayload.tree.settings.is_anonymous
                      ? $t('surveys.facts.anonymous_yes')
                      : $t('surveys.facts.anonymous_no')
                  }}
                </dd>
              </div>
            </dl>

            <SurveyReadOnlyView
              :sections="previewSections"
              :locale="previewLocale"
              :type-map
              :type-label
              :hide-section-header="kind === 'question'"
            />
          </div>
        </div>
      </DialogContent>
    </Dialog>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { SurveyTemplateIcon } from '@/Components/icons';
import { EmptyState, FormLocaleSwitch, RecordAlert } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { Skeleton } from '@/Components/ui/skeleton';
import { apiRequest } from '@/Composables/useApi';
import { formatDateTime } from '@/Utils/dateTime';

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
  versions: SurveyTemplateVersionSummary[];
  questionTypes: QuestionTypeOption[];
}>();

const previewOpen = ref(false);
const previewLocale = ref<SurveyLocale>('lt');
const selectedVersion = ref<SurveyTemplateVersionSummary | null>(null);
const loadedPayload = ref<SurveyTemplateVersionPayload | null>(null);
const loading = ref(false);
const loadError = ref<string | null>(null);
let fetchToken = 0;

const typeMap = computed<Record<string, QuestionTypeOption>>(() =>
  Object.fromEntries(props.questionTypes.map((type) => [type.value, type])),
);
const typeLabel = (type: string): string => typeMap.value[type]?.label ?? type;

const previewSections = computed(() =>
  loadedPayload.value ? fromTemplateTree(loadedPayload.value.tree) : [],
);

function versionMeta(version: SurveyTemplateVersionSummary): string {
  return [version.created_at ? formatDateTime(version.created_at) : null, version.author]
    .filter(Boolean)
    .join(' · ');
}

function settingText(value: LocalizedText): string {
  return value[previewLocale.value].trim() || value.lt.trim();
}

async function fetchVersion(version: SurveyTemplateVersionSummary): Promise<void> {
  const token = ++fetchToken;
  loading.value = true;
  loadError.value = null;
  loadedPayload.value = null;

  const url = route('api.v1.admin.surveyTemplates.versions.show', {
    surveyTemplate: props.templateId,
    version: version.id,
  });
  const result = await apiRequest<SurveyTemplateVersionPayload>(url);
  if (token !== fetchToken) {
    return;
  }
  loading.value = false;

  if (!result.ok || !result.data) {
    loadError.value = result.message ?? $t('surveys.template.content_load_error');
    return;
  }

  loadedPayload.value = result.data;
}

function openPreview(version: SurveyTemplateVersionSummary): void {
  selectedVersion.value = version;
  previewOpen.value = true;
  void fetchVersion(version);
}

function retryPreview(): void {
  if (selectedVersion.value) {
    void fetchVersion(selectedVersion.value);
  }
}
</script>
