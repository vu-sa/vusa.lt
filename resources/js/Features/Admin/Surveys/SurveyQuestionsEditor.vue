<template>
  <div class="max-w-4xl space-y-5" data-slot="survey-questions-editor" :inert="form.processing">
    <RecordAlert v-if="!editable" tone="neutral" data-testid="questions-locked-notice">
      {{ lockedNotice ?? $t('surveys.helpers.locked') }}
    </RecordAlert>

    <RecordAlert
      v-if="editable && formErrors.revision"
      tone="danger"
      role="alert"
      data-testid="stale-revision-banner"
    >
      <div class="flex flex-wrap items-center justify-between gap-3">
        <span>{{ formErrors.revision }}</span>
        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          data-testid="reload-stale-revision"
          @click="reloadFromServer"
        >
          {{ $t('surveys.actions.reload') }}
        </Button>
      </div>
    </RecordAlert>

    <RecordAlert
      v-if="editable && restoredFromDraft"
      tone="attention"
      role="status"
      data-testid="restored-draft-notice"
    >
      <div class="flex flex-wrap items-center justify-between gap-3">
        <span>{{
          isTemplateEditor
            ? $t('surveys.editor.template_changes_restored')
            : $t('surveys.editor.draft_restored')
        }}</span>
        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          data-testid="discard-restored-draft"
          @click="discardChanges"
        >
          {{ $t('surveys.actions.discard_changes') }}
        </Button>
      </div>
    </RecordAlert>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <FormLocaleSwitch
        v-model:locale="activeLocale"
        :available-locales="LOCALES"
        :missing-locale-counts="editable ? missingLocaleCounts : undefined"
      />

      <div v-if="editable && !isQuestionTemplate" class="flex flex-wrap items-center gap-2">
        <Button
          v-if="reordering"
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          data-testid="toggle-reorder"
          @click="reordering = false"
        >
          <Check aria-hidden="true" />
          {{ $t('surveys.actions.done_reordering') }}
        </Button>

        <template v-else>
          <Button
            v-if="sections.length === 0"
            type="button"
            variant="outline"
            size="sm"
            voice="sentence"
            data-testid="open-template-picker"
            @click="openPicker(undefined, ['question', 'section'])"
          >
            <Library aria-hidden="true" />
            {{ $t('surveys.actions.from_templates') }}
          </Button>

          <Button
            v-if="canReorder"
            type="button"
            variant="outline"
            size="sm"
            voice="sentence"
            data-testid="toggle-reorder"
            @click="enterReorderMode"
          >
            <ArrowUpDown aria-hidden="true" />
            {{ $t('surveys.actions.reorder') }}
          </Button>
        </template>
      </div>
    </div>

    <slot name="before-sections" :locale="activeLocale" />

    <RecordAlert
      v-if="generalErrors.length > 0"
      tone="danger"
      role="alert"
      data-testid="questions-general-error"
    >
      <p v-for="message in generalErrors" :key="message">
        {{ message }}
      </p>
    </RecordAlert>

    <RecordAlert
      v-if="editable && !isQuestionTemplate && problemLines.length > 0"
      tone="attention"
      role="status"
      data-testid="tree-problems-strip"
    >
      <div class="space-y-1 text-xs">
        <p v-for="(line, idx) in problemLines" :key="idx">
          {{ line }}
        </p>
      </div>
    </RecordAlert>

    <p v-if="editable && reordering" class="text-sm text-muted-foreground">
      {{ $t('surveys.editor.reorder_hint') }}
    </p>

    <div
      v-if="isQuestionTemplate && editable && singleQuestion"
      class="border-t border-border pt-5"
      data-testid="question-template-editor"
    >
      <SurveyQuestionFields
        :model-value="singleQuestion"
        :locale="activeLocale"
        :question-types
        :scales
        :errors="errorsForQuestion(0, 0)"
        id-prefix="survey-s-0-q-0"
        :show-conditions="false"
        @update:model-value="updateQuestion(0, 0, $event)"
      />
    </div>

    <EmptyState
      v-else-if="sections.length === 0"
      mode="empty"
      :icon="SurveyIcon"
      :title="$t('surveys.helpers.no_questions_yet')"
      :action-label="editable ? $t('surveys.actions.add_question') : undefined"
      @action="addQuestion()"
    />

    <SurveyReadOnlyView
      v-else-if="!editable"
      :sections
      :locale="activeLocale"
      :type-map
      :type-label
      :hide-section-header="isQuestionTemplate"
    />

    <SurveyReorderView
      v-else-if="reordering"
      :sections
      :locale="activeLocale"
      :announcement="reorderAnnouncement"
      :type-label
      :allow-section-reorder="!isSectionTemplate"
      @move-question="moveQuestion"
      @move-section="moveSection"
    />

    <div v-else class="space-y-6" data-testid="sections-edit-list">
      <SurveySectionBand
        v-for="(section, sectionIndex) in sections"
        :key="section.localKey"
        v-model:section="sections[sectionIndex]!"
        :section-index
        :sections
        :expanded-key
        :routing-open="openRoutingSectionKey === section.localKey"
        :locale="activeLocale"
        :question-types
        :type-map
        :scales
        :allow-templates="true"
        :allow-section-actions="!isSectionTemplate"
        :allow-single-section-routing="isSectionTemplate"
        :unreachable="unreachableSet.has(section.localKey)"
        :section-missing="missing[activeLocale].bySection[sectionIndex] ?? 0"
        :question-missing="missing[activeLocale].byQuestion[sectionIndex] ?? []"
        :section-errors="errorsForSection(sectionIndex)"
        :errors-for-question
        :type-label
        @add-question="addQuestion(section.localKey)"
        @open-template-picker="openPicker(section.localKey, ['question'])"
        @remove-section="requestRemoveSection(sectionIndex)"
        @move-section="moveSection(sectionIndex, $event)"
        @unlink-section-template="unlinkSectionTemplate(sectionIndex)"
        @unlink-question-template="unlinkQuestionTemplate(sectionIndex, $event)"
        @toggle-routing="toggleRouting(section.localKey)"
        @toggle-question="toggleExpand"
        @close-question="expandedKey = null"
        @remove-question="requestRemoveQuestion(sectionIndex, $event)"
        @update-question="(qi, next) => updateQuestion(sectionIndex, qi, next)"
        @request-type-change="
          (qi, nextType) => requestChangeQuestionType(sectionIndex, qi, nextType)
        "
        @request-toggle-required="(qi, req) => requestToggleRequired(sectionIndex, qi, req)"
        @request-remove-option="
          (qi, optIdx, apply) => requestRemoveOption(sectionIndex, qi, optIdx, apply)
        "
        @request-toggle-other="(qi, enabled) => requestToggleOther(sectionIndex, qi, enabled)"
        @request-replace-scale="(qi, apply) => requestReplaceScale(sectionIndex, qi, apply)"
        @request-remove-row="(qi, rowIdx) => requestRemoveRow(sectionIndex, qi, rowIdx)"
      />

      <div
        v-if="!isSectionTemplate"
        class="flex flex-wrap items-center gap-2 border-t border-border pt-4"
      >
        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          data-testid="add-section"
          @click="addSection"
        >
          <Plus aria-hidden="true" />
          {{ $t('surveys.actions.add_section') }}
        </Button>

        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          data-testid="add-section-from-template"
          @click="openPicker(undefined, ['section'])"
        >
          <Library aria-hidden="true" />
          {{ $t('surveys.actions.add_section_from_template') }}
        </Button>
      </div>
    </div>

    <SurveySaveBar
      v-if="editable"
      :is-dirty
      :processing="form.processing"
      :recently-successful="form.recentlySuccessful"
      :save-label="isTemplateEditor ? $t('surveys.actions.save_changes') : undefined"
      :saved-label="isTemplateEditor ? $t('surveys.editor.template_saved') : undefined"
      @discard="discardChanges"
      @save="saveQuestions()"
    />

    <SurveyTemplatePickerDialog
      v-if="editable && !isQuestionTemplate"
      v-model:open="pickerOpen"
      :context="pickerContext"
      :allowed-kinds="pickerAllowedKinds"
      :initial-kind="pickerAllowedKinds[0]"
      :question-types
      :locale="activeLocale"
      @select="onSelectTemplate"
    />

    <ConfirmDialog
      :open="Boolean(pendingConfirm)"
      :title="pendingConfirm?.title ?? ''"
      :description="pendingConfirm?.description"
      :confirm-label="pendingConfirm?.confirmLabel ?? $t('common.remove')"
      destructive
      @update:open="onConfirmOpenChange"
      @confirm="confirmPendingAction"
    >
      <ul
        v-if="pendingConfirm && pendingConfirm.items.length > 0"
        class="list-disc space-y-1 pl-5 text-sm text-foreground"
        data-testid="dependency-confirm-list"
      >
        <li v-for="(item, idx) in pendingConfirm.items" :key="idx">
          {{ item }}
        </li>
      </ul>
    </ConfirmDialog>

    <ConfirmDialog
      v-if="!ownsExternalState"
      v-model:open="leaveDialogOpen"
      :title="
        isTemplateEditor
          ? $t('surveys.editor.unsaved_template_leave_title')
          : $t('surveys.editor.unsaved_leave_title')
      "
      :description="
        isTemplateEditor
          ? $t('surveys.editor.unsaved_template_leave_description')
          : $t('surveys.editor.unsaved_leave_description')
      "
      :confirm-label="$t('meetings.item.leave_unsaved.leave')"
      :cancel-label="$t('meetings.item.leave_unsaved.stay')"
      destructive
      @confirm="confirmLeave"
    />
  </div>
</template>

<script setup lang="ts">
import { ArrowUpDown, Check, Library, Plus } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { SurveyIcon } from '@/Components/icons';
import { ConfirmDialog, EmptyState, FormLocaleSwitch, RecordAlert } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';

import { sectionDisplayTitle } from './surveyFlow';
import SurveyQuestionFields from './SurveyQuestionFields.vue';
import SurveyReadOnlyView from './SurveyReadOnlyView.vue';
import SurveyReorderView from './SurveyReorderView.vue';
import SurveySaveBar from './SurveySaveBar.vue';
import SurveySectionBand from './SurveySectionBand.vue';
import SurveyTemplatePickerDialog from './SurveyTemplatePickerDialog.vue';
import type {
  QuestionTypeOption,
  SurveyEditorKind,
  SurveyLocale,
  SurveyScaleOptions,
  SurveySection,
  SurveyTemplateChoice,
  SurveyTemplatePickerContext,
  SurveyTemplateVersionPayload,
  SurveyTreeSettings,
} from './types';
import { useSurveyEditor, type SurveyEditorState } from './useSurveyEditor';

const LOCALES: SurveyLocale[] = ['lt', 'en'];

const props = withDefaults(
  defineProps<{
    pickerContext?: SurveyTemplatePickerContext;
    saveUrl?: string;
    draftKey?: string;
    initialSections: SurveySection[];
    initialSettings?: SurveyTreeSettings | null;
    questionTypes: QuestionTypeOption[];
    scales: SurveyScaleOptions;
    editable: boolean;
    kind?: SurveyEditorKind;
    lockedNotice?: string;
    state?: SurveyEditorState;
  }>(),
  {
    kind: 'survey',
  },
);

const emit = defineEmits<{
  dirtyChange: [dirty: boolean];
}>();

const ownsExternalState = Boolean(props.state);
const pickerOpen = ref(false);
const pickerTargetSectionKey = ref<string | undefined>(undefined);
const pickerAllowedKinds = ref<('question' | 'section')[]>(['question']);

const editor =
  props.state ??
  useSurveyEditor({
    saveUrl: () => props.saveUrl ?? '',
    draftKey: () => props.draftKey ?? 'editor',
    initialSections: () => props.initialSections,
    initialSettings: () => props.initialSettings,
    questionTypes: () => props.questionTypes,
    scales: () => props.scales,
    editable: () => props.editable,
    kind: () => props.kind,
  });

const {
  editorKind,
  activeLocale,
  sections,
  typeMap,
  expandedKey,
  openRoutingSectionKey,
  reordering,
  reorderAnnouncement,
  pendingConfirm,
  isDirty,
  restoredFromDraft,
  totalQuestionCount,
  missing,
  missingLocaleCounts,
  problems,
  form,
  formErrors,
  leaveDialogOpen,
  typeLabel,
  errorsForSection,
  errorsForQuestion,
  toggleExpand,
  enterReorderMode,
  addSection,
  addQuestion,
  insertTemplate,
  unlinkSectionTemplate,
  unlinkQuestionTemplate,
  updateQuestion,
  requestRemoveQuestion,
  requestRemoveSection,
  requestChangeQuestionType,
  requestToggleRequired,
  requestRemoveOption,
  requestToggleOther,
  requestRemoveRow,
  requestReplaceScale,
  moveQuestion,
  moveSection,
  confirmPendingAction,
  discardChanges,
  reloadFromServer,
  saveQuestions,
  confirmLeave,
} = editor;

const isQuestionTemplate = computed(() => editorKind.value === 'template-question');
const isSectionTemplate = computed(() => editorKind.value === 'template-section');
const isTemplateEditor = computed(() => editorKind.value !== 'survey');
const singleQuestion = computed(() => sections.value[0]?.questions[0] ?? null);
const canReorder = computed(
  () =>
    !isQuestionTemplate.value &&
    (totalQuestionCount.value > 1 || (!isSectionTemplate.value && sections.value.length > 1)),
);
const unreachableSet = computed(() => new Set(problems.value.unreachableSectionKeys));

const problemLines = computed(() => {
  if (sections.value.length === 0) {
    return [];
  }
  const lines: string[] = [];
  sections.value.forEach((section, index) => {
    const label = `${index + 1}. ${sectionDisplayTitle(section, activeLocale.value, $t)}`;
    if (unreachableSet.value.has(section.localKey)) {
      lines.push(
        $t('surveys.flow.section_problem_item', {
          section: label,
          problem: $t('surveys.flow.unreachable_section'),
        }),
      );
    }
    if (section.questions.length === 0) {
      lines.push(
        $t('surveys.flow.section_problem_item', {
          section: label,
          problem: $t('surveys.flow.empty_section_problem'),
        }),
      );
    }
  });
  return lines;
});

function openPicker(sectionKey: string | undefined, allowed: ('question' | 'section')[]): void {
  pickerTargetSectionKey.value = sectionKey;
  pickerAllowedKinds.value = allowed;
  pickerOpen.value = true;
}

function onSelectTemplate(
  choice: SurveyTemplateChoice,
  version: SurveyTemplateVersionPayload,
): void {
  insertTemplate(choice, version, pickerTargetSectionKey.value);
}

function toggleRouting(sectionKey: string): void {
  openRoutingSectionKey.value = openRoutingSectionKey.value === sectionKey ? null : sectionKey;
}

function onConfirmOpenChange(open: boolean): void {
  if (!open) {
    pendingConfirm.value = null;
  }
}

const SCOPED_ERROR =
  /^(?:revision$|settings\.|sections\.\d+\.(?:title|intro|next|decides_by|branches|template|questions\.\d+\.))/;

const generalErrors = computed(() => [
  ...new Set(
    Object.entries(formErrors.value)
      .filter(([key]) => !SCOPED_ERROR.test(key))
      .map(([, message]) => message),
  ),
]);

watch(isDirty, (value) => emit('dirtyChange', value), { immediate: true });

defineExpose({
  openNewQuestion: addQuestion,
  saveQuestions,
  isDirty,
});
</script>
