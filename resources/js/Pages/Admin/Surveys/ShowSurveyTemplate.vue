<template>
  <div>
    <RecordPage
      v-model:section="currentSection"
      section-query-key="tab"
      :history-subject="{ type: 'survey_template', id: template.id }"
      entity-type="surveyTemplate"
      :title="templateTitle"
      :eyebrow="$t('surveys.template.singular')"
      :eyebrow-icon="SurveyTemplateIcon"
      :eyebrow-suffix="$t(SURVEY_TEMPLATE_KIND_KEYS[kind])"
      :status="templateStatus"
      :facts="recordFacts"
      :sections="tabs"
      :primary-action
      :overflow-actions
      @action="handleRecordAction"
    >
      <template v-if="!template.is_active" #subtitle>
        <StatusBadge
          :status="surveyTemplateStatuses.inactive"
          data-testid="template-inactive-badge"
        />
      </template>

      <template v-if="publishErrorMessage" #alert>
        <RecordAlert tone="danger" role="alert" data-testid="template-publish-error">
          {{ publishErrorMessage }}
        </RecordAlert>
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
          <template
            v-if="kind === 'survey' && editorState.settings.value"
            #before-sections="{ locale }"
          >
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
        <SurveyTemplateUsageTab v-if="usage" :usage />
        <Skeleton v-else class="h-24 w-full" />
      </template>

      <template #versions>
        <SurveyTemplateVersionsTab :template-id="template.id" :kind :versions :question-types />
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
      :title="
        hasUnsavedEditorChanges
          ? $t('surveys.template.save_and_publish_title')
          : $t('surveys.template.publish_confirm_title')
      "
      :description="
        hasUnsavedEditorChanges
          ? $t('surveys.template.save_and_publish_description')
          : $t('surveys.template.publish_confirm_description')
      "
      :confirm-label="
        hasUnsavedEditorChanges
          ? $t('surveys.template.save_and_publish')
          : $t('surveys.template.publish_version')
      "
      @confirm="confirmPublish"
    />

    <ConfirmDialog
      v-if="can.update"
      v-model:open="leaveDialogOpen"
      :title="$t('surveys.editor.unsaved_template_leave_title')"
      :description="$t('surveys.editor.unsaved_template_leave_description')"
      :confirm-label="$t('meetings.item.leave_unsaved.leave')"
      :cancel-label="$t('meetings.item.leave_unsaved.stay')"
      destructive
      @confirm="editorState.confirmLeave"
    />

    <ConfirmDialog
      v-model:open="deleteOpen"
      v-bind="
        deleteDialog(templateTitle, {
          entity: 'surveyTemplate',
          note: $t('surveys.template.delete_description'),
        })
      "
      @confirm="deleteTemplate"
    />
  </div>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Pencil, Send, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { SurveyTemplateIcon } from '@/Components/icons';
import RecordPage, {
  type RecordAction,
  type RecordFact,
  type RecordPageSection,
} from '@/Components/Layouts/RecordPage.vue';
import { ConfirmDialog, RecordAlert, StatusBadge } from '@/Components/Patterns';
import { Skeleton } from '@/Components/ui/skeleton';
import { surveyTemplateStatuses, type StatusPresentation } from '@/Constants/statusIcons';
import {
  SURVEY_TEMPLATE_KIND_KEYS,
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
} from '@/Features/Admin/Surveys';
import { deleteDialog } from '@/Utils/deleteDialog';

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
  usage?: SurveyTemplateUsageData;
}>();

const page = usePage();
const currentSection = ref('content');
watch(currentSection, (section) => {
  if (section === 'usage' && props.usage === undefined) {
    router.reload({ only: ['usage'] });
  }
});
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
  extraPayload: (currentSettings, baseRevision) =>
    props.kind === 'survey'
      ? { revision: baseRevision, settings: currentSettings }
      : { revision: baseRevision },
  onValidationError: () => {
    currentSection.value = 'content';
  },
});

const { leaveDialogOpen } = editorState;
const hasUnsavedEditorChanges = computed(() => props.can.update && editorState.isDirty.value);

const templateTitle = computed(() => {
  const locale = page.props.app?.locale === 'en' ? 'en' : 'lt';
  return (
    props.template.name[locale]?.trim() ||
    props.template.name.lt?.trim() ||
    props.template.name.en?.trim() ||
    $t('Be pavadinimo')
  );
});

const categoryLabel = computed(() => {
  if (!props.template.category) {
    return null;
  }
  const locale = page.props.app?.locale === 'en' ? 'en' : 'lt';
  return (
    props.template.category[locale]?.trim() ||
    props.template.category.lt?.trim() ||
    props.template.category.en?.trim() ||
    null
  );
});

const templateStatus = computed<StatusPresentation>(() => {
  if (!props.latestVersion) {
    return surveyTemplateStatuses.unpublished;
  }
  if (props.is_dirty || hasUnsavedEditorChanges.value) {
    return surveyTemplateStatuses.unpublishedChanges;
  }
  return {
    ...surveyTemplateStatuses.published,
    label: $t('surveys.template.version_number', { number: String(props.latestVersion.number) }),
  };
});

const hasDraftContent = computed(() => {
  if (props.draft.sections.some((sec) => sec.questions.length > 0)) {
    return true;
  }
  if (hasUnsavedEditorChanges.value) {
    return editorState.sections.value.some((sec) => sec.questions.length > 0);
  }
  return false;
});

const canPublishNow = computed(
  () =>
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
      label: $t('forms.fields.tenant'),
      value: props.template.tenant?.shortname ?? $t('surveys.template.shared'),
    },
  ];

  if (categoryLabel.value) {
    facts.push({
      key: 'category',
      label: $t('reservations.resource.category'),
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
  props.usage === undefined
    ? undefined
    : props.usage.surveys.length +
      props.usage.hidden_count +
      props.usage.templates.length +
      props.usage.hidden_template_count,
);

const tabs = computed<RecordPageSection[]>(() => [
  { value: 'content', label: $t('rich-content.content') },
  { value: 'usage', label: $t('forms.fields.usages'), count: usageCount.value },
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
      role: 'edit',
      label: $t('surveys.actions.edit_details'),
      icon: Pencil,
    });
  }

  if (props.can.delete) {
    actions.push({
      key: 'delete',
      role: 'delete',
      label: $t('common.delete'),
      icon: Trash2,
      destructive: true,
    });
  }

  return actions;
});

function postPublish(): void {
  publishError.value = null;
  router.post(
    route('surveyTemplates.publish', props.template.id),
    { revision: editorState.currentRevision() },
    {
      preserveScroll: true,
      onError: (errors) => {
        publishError.value =
          (errors as Record<string, string>).sections ??
          Object.values(errors as Record<string, string>)[0] ??
          null;
      },
    },
  );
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
