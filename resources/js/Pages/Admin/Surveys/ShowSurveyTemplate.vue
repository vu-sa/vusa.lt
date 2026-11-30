<template>
  <div>
    <RecordPage
      v-model:section="currentSection"
      section-query-key="tab"
      :title="templateTitle"
      :entity-type="ModelEnum.SURVEY"
      :eyebrow-suffix
      :status="templateStatus"
      :facts="recordFacts"
      :sections="tabs"
      :primary-action
      :overflow-actions
      actions-beside-title
      @action="handleRecordAction"
    >
      <template v-if="!template.is_active" #subtitle>
        <StatusBadge :status="inactiveStatus" data-testid="template-inactive-badge" />
      </template>

      <template v-if="publishErrorMessage" #alert>
        <div
          class="flex items-start gap-3 border-l-2 border-status-danger bg-status-danger-surface px-4 py-3 text-sm"
          role="alert"
          data-testid="template-publish-error"
        >
          <AlertCircle class="mt-0.5 size-4 shrink-0 text-status-danger" aria-hidden="true" />
          <p class="text-foreground">
            {{ publishErrorMessage }}
          </p>
        </div>
      </template>

      <template #content>
        <SurveyQuestionsEditor
          v-if="can.update"
          :picker-context="{ tenantId: template.tenant_id }"
          :initial-sections="draft.sections"
          :initial-settings="draft.settings"
          :question-types
          :scales
          :editable="true"
          :kind="editorKind"
          :state="editorState"
        >
          <template v-if="kind === 'survey' && editorState.settings.value" #before-sections="{ locale }">
            <SurveyTemplateSettingsBlock
              v-model="editorState.settings.value"
              :locale
              :errors="editorState.errorsForSettings()"
              :disabled="editorState.form.processing"
            />
          </template>
        </SurveyQuestionsEditor>

        <SurveyTemplateReadOnlyContent
          v-else
          :template-id="template.id"
          :kind
          :latest-version
          :question-types
        />
      </template>

      <template #usage>
        <SurveyTemplateUsageTab :usage />
      </template>

      <template #versions>
        <SurveyTemplateVersionsTab
          :template-id="template.id"
          :kind
          :versions
          :question-types
        />
      </template>
    </RecordPage>

    <SurveyTemplateDetailsSheet
      v-if="can.update"
      v-model:open="detailsOpen"
      :template
      :assignable-tenants
      :can-share-globally
    />

    <ConfirmDialog
      v-model:open="publishOpen"
      :title="hasUnsavedEditorChanges ? $t('surveys.template.save_and_publish_title') : $t('surveys.template.publish_confirm_title')"
      :description="hasUnsavedEditorChanges ? $t('surveys.template.save_and_publish_description') : $t('surveys.template.publish_confirm_description')"
      :confirm-label="hasUnsavedEditorChanges ? $t('surveys.template.save_and_publish') : $t('surveys.template.publish_version')"
      @confirm="confirmPublish"
    />

    <ConfirmDialog
      v-if="can.update"
      v-model:open="leaveDialogOpen"
      :title="$t('surveys.editor.unsaved_template_leave_title')"
      :description="$t('surveys.editor.unsaved_template_leave_description')"
      :confirm-label="$t('surveys.actions.leave_unsaved')"
      :cancel-label="$t('surveys.actions.stay')"
      destructive
      @confirm="editorState.confirmLeave"
    />

    <ConfirmDialog
      v-model:open="deleteOpen"
      :title="$t('surveys.template.delete_title')"
      :description="$t('surveys.template.delete_description')"
      :confirm-label="$t('Ištrinti')"
      destructive
      @confirm="deleteTemplate"
    />
  </div>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import {
  AlertCircle,
  CheckCircle2,
  CircleOff,
  Clock,
  FileEdit,
  Pencil,
  Send,
  Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';

import RecordPage, { type RecordAction, type RecordFact, type RecordPageSection } from '@/Components/Layouts/RecordPage.vue';
import { ConfirmDialog, StatusBadge } from '@/Components/Patterns';
import {
  SurveyQuestionsEditor,
  SurveyTemplateDetailsSheet,
  SurveyTemplateReadOnlyContent,
  SurveyTemplateSettingsBlock,
  SurveyTemplateUsageTab,
  SurveyTemplateVersionsTab,
  useSurveyEditor,
  type QuestionTypeOption,
  type SurveyEditorKind,
  type SurveyScaleOptions,
  type SurveyTemplateAbilities,
  type SurveyTemplateDraft,
  type SurveyTemplateKind,
  type SurveyTemplateMeta,
  type SurveyTemplateUsageData,
  type SurveyTemplateVersionSummary,
  type TenantOption,
} from '@/Components/Surveys';
import type { StatusPresentation } from '@/Constants/statusIcons';
import { ModelEnum } from '@/Types/enums';

const props = defineProps<{
  template: SurveyTemplateMeta;
  kind: SurveyTemplateKind;
  draft: SurveyTemplateDraft;
  revision: number;
  latestVersion: SurveyTemplateVersionSummary | null;
  versions: SurveyTemplateVersionSummary[];
  is_dirty: boolean;
  can: SurveyTemplateAbilities;
  questionTypes: QuestionTypeOption[];
  scales: SurveyScaleOptions;
  assignableTenants: TenantOption[];
  canShareGlobally: boolean;
  usage: SurveyTemplateUsageData;
}>();

const page = usePage();
const currentSection = ref('content');
const detailsOpen = ref(false);
const publishOpen = ref(false);
const deleteOpen = ref(false);
const publishError = ref<string | null>(null);

const editorKind = computed<SurveyEditorKind>(() => `template-${props.kind}` as SurveyEditorKind);

const editorState = useSurveyEditor({
  saveUrl: () => route('surveyTemplates.content', props.template.id),
  draftKey: () => `survey-template:${props.template.id}`,
  initialSections: () => props.draft.sections,
  initialSettings: () => props.draft.settings,
  questionTypes: () => props.questionTypes,
  scales: () => props.scales,
  editable: () => props.can.update,
  kind: editorKind,
  revision: () => props.revision,
  extraPayload: (currentSettings, baseRevision) => (
    props.kind === 'survey'
      ? { revision: baseRevision, settings: currentSettings }
      : { revision: baseRevision }
  ),
  onValidationError: () => {
    currentSection.value = 'content';
  },
});

const { leaveDialogOpen } = editorState;
const hasUnsavedEditorChanges = computed(() => props.can.update && editorState.isDirty.value);

const templateTitle = computed(() => {
  const locale = page.props.app?.locale === 'en' ? 'en' : 'lt';
  return props.template.name[locale]?.trim()
    || props.template.name.lt?.trim()
    || props.template.name.en?.trim()
    || $t('Be pavadinimo');
});

const categoryLabel = computed(() => {
  if (!props.template.category) {
    return null;
  }
  const locale = page.props.app?.locale === 'en' ? 'en' : 'lt';
  return props.template.category[locale]?.trim()
    || props.template.category.lt?.trim()
    || props.template.category.en?.trim()
    || null;
});

const eyebrowSuffix = computed(() =>
  `${$t('surveys.template.singular')} · ${$t(`surveys.template.kind.${props.kind}`)}`,
);

const inactiveStatus = computed<StatusPresentation>(() => ({
  role: 'neutral',
  icon: CircleOff,
  label: $t('surveys.inactive_template'),
}));

const templateStatus = computed<StatusPresentation>(() => {
  if (!props.latestVersion) {
    return { role: 'neutral', icon: FileEdit, label: $t('surveys.template.unpublished') };
  }
  if (props.is_dirty || hasUnsavedEditorChanges.value) {
    return { role: 'attention', icon: Clock, label: $t('surveys.template.unpublished_changes') };
  }
  return {
    role: 'success',
    icon: CheckCircle2,
    label: $t('surveys.template.version_number', { number: String(props.latestVersion.number) }),
  };
});

const hasDraftContent = computed(() => {
  if (props.draft.sections.some(sec => sec.questions.length > 0)) {
    return true;
  }
  if (hasUnsavedEditorChanges.value) {
    return editorState.sections.value.some(sec => sec.questions.length > 0);
  }
  return false;
});

const canPublishNow = computed(() =>
  props.can.update && hasDraftContent.value && (props.is_dirty || hasUnsavedEditorChanges.value),
);

const publishErrorMessage = computed(() => {
  const pageErrors = (page.props.errors ?? {}) as Record<string, string | undefined>;
  return publishError.value ?? pageErrors.sections ?? null;
});

const recordFacts = computed<RecordFact[]>(() => {
  const facts: RecordFact[] = [
    {
      key: 'tenant',
      label: $t('surveys.fields.tenant'),
      value: props.template.tenant?.shortname ?? $t('surveys.template.shared'),
    },
  ];

  if (categoryLabel.value) {
    facts.push({
      key: 'category',
      label: $t('surveys.fields.category'),
      value: categoryLabel.value,
    });
  }

  facts.push({
    key: 'version',
    label: $t('surveys.fields.version'),
    value: props.latestVersion
      ? $t('surveys.template.version_number', { number: String(props.latestVersion.number) })
      : $t('surveys.template.unpublished'),
  });

  if (props.template.author) {
    facts.push({
      key: 'author',
      label: $t('surveys.facts.author'),
      value: props.template.author,
    });
  }

  return facts;
});

const usageCount = computed(() =>
  props.usage.surveys.length
  + props.usage.hidden_count
  + props.usage.templates.length
  + props.usage.hidden_template_count,
);

const tabs = computed<RecordPageSection[]>(() => [
  { value: 'content', label: $t('surveys.template.tabs.content') },
  { value: 'usage', label: $t('surveys.template.tabs.usage'), count: usageCount.value },
  { value: 'versions', label: $t('surveys.template.tabs.versions'), count: props.versions.length },
]);

const primaryAction = computed<RecordAction | undefined>(() => {
  if (!canPublishNow.value) {
    return undefined;
  }
  return {
    key: 'publish',
    label: hasUnsavedEditorChanges.value
      ? $t('surveys.template.save_and_publish')
      : $t('surveys.template.publish_version'),
    icon: Send,
  };
});

const overflowActions = computed<RecordAction[]>(() => {
  const actions: RecordAction[] = [];

  if (props.can.update) {
    actions.push({
      key: 'edit-details',
      label: $t('surveys.actions.edit_details'),
      icon: Pencil,
    });
  }

  if (props.can.delete) {
    actions.push({
      key: 'delete',
      label: $t('Ištrinti'),
      icon: Trash2,
      destructive: true,
    });
  }

  return actions;
});

function postPublish(): void {
  publishError.value = null;
  router.post(route('surveyTemplates.publish', props.template.id), { revision: editorState.currentRevision() }, {
    preserveScroll: true,
    onError: (errors) => {
      publishError.value = (errors as Record<string, string>).sections
        ?? Object.values(errors as Record<string, string>)[0]
        ?? null;
    },
  });
}

function confirmPublish(): void {
  publishError.value = null;
  if (hasUnsavedEditorChanges.value) {
    editorState.saveQuestions(() => postPublish());
    return;
  }
  postPublish();
}

function handleRecordAction(key: string): void {
  switch (key) {
    case 'publish':
      publishOpen.value = true;
      break;
    case 'edit-details':
      detailsOpen.value = true;
      break;
    case 'delete':
      deleteOpen.value = true;
      break;
  }
}

function deleteTemplate(): void {
  router.delete(route('surveyTemplates.destroy', props.template.id));
}
</script>
