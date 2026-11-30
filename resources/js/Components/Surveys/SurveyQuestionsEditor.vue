<template>
  <div class="max-w-4xl space-y-5" data-slot="survey-questions-editor" :inert="form.processing">
    <div
      v-if="!editable"
      class="border-l-2 border-status-neutral-border bg-status-neutral-surface px-4 py-3 text-sm text-muted-foreground"
      data-testid="questions-locked-notice"
    >
      {{ $t('surveys.helpers.locked') }}
    </div>

    <div
      v-if="editable && restoredFromDraft"
      role="status"
      class="flex flex-wrap items-center justify-between gap-3 border-l-2 border-status-attention bg-status-attention-surface px-4 py-3 text-sm text-foreground"
      data-testid="restored-draft-notice"
    >
      <span>{{ $t('surveys.editor.draft_restored') }}</span>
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

    <div class="flex flex-wrap items-center justify-between gap-3">
      <FormLocaleSwitch
        v-model:locale="activeLocale"
        :locales="LOCALES"
        :missing-counts="editable ? missingLocaleCounts : undefined"
      />

      <div v-if="editable" class="flex flex-wrap items-center gap-2">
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
            v-if="sections.length === 0 && questionTemplates.length > 0"
            type="button"
            variant="outline"
            size="sm"
            voice="sentence"
            data-testid="open-bank-picker"
            @click="openBankForSection(undefined)"
          >
            <Library aria-hidden="true" />
            {{ $t('surveys.actions.add_from_template') }}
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

    <div
      v-if="generalErrors.length > 0"
      role="alert"
      class="border border-status-danger-border bg-status-danger-surface px-4 py-3 text-sm text-status-danger"
      data-testid="questions-general-error"
    >
      <p v-for="message in generalErrors" :key="message">
        {{ message }}
      </p>
    </div>

    <div
      v-if="editable && problemLines.length > 0"
      role="status"
      class="space-y-1 border-l-2 border-status-attention bg-status-attention-surface px-4 py-3 text-xs text-foreground"
      data-testid="tree-problems-strip"
    >
      <p v-for="(line, idx) in problemLines" :key="idx">
        {{ line }}
      </p>
    </div>

    <p v-if="editable && reordering" class="text-sm text-muted-foreground">
      {{ $t('surveys.editor.reorder_hint') }}
    </p>

    <EmptyState
      v-if="sections.length === 0"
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
    />

    <SurveyReorderView
      v-else-if="reordering"
      :sections
      :locale="activeLocale"
      :announcement="reorderAnnouncement"
      :type-label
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
        :has-templates="questionTemplates.length > 0"
        :unreachable="unreachableSet.has(section.localKey)"
        :section-missing="missing[activeLocale].bySection[sectionIndex] ?? 0"
        :question-missing="missing[activeLocale].byQuestion[sectionIndex] ?? []"
        :section-errors="errorsForSection(sectionIndex)"
        :errors-for-question
        :type-label
        @add-question="addQuestion(section.localKey)"
        @open-bank="openBankForSection(section.localKey)"
        @remove-section="requestRemoveSection(sectionIndex)"
        @move-section="moveSection(sectionIndex, $event)"
        @toggle-routing="toggleRouting(section.localKey)"
        @toggle-question="toggleExpand"
        @close-question="expandedKey = null"
        @remove-question="requestRemoveQuestion(sectionIndex, $event)"
        @update-question="(qi, next) => updateQuestion(sectionIndex, qi, next)"
        @request-type-change="(qi, nextType) => requestChangeQuestionType(sectionIndex, qi, nextType)"
        @request-toggle-required="(qi, req) => requestToggleRequired(sectionIndex, qi, req)"
        @request-remove-option="(qi, optIdx, apply) => requestRemoveOption(sectionIndex, qi, optIdx, apply)"
        @request-toggle-other="(qi, enabled) => requestToggleOther(sectionIndex, qi, enabled)"
        @request-replace-scale="(qi, apply) => requestReplaceScale(sectionIndex, qi, apply)"
        @request-remove-row="(qi, rowIdx) => requestRemoveRow(sectionIndex, qi, rowIdx)"
      />

      <div class="border-t border-border pt-4">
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
      </div>
    </div>

    <SurveySaveBar
      v-if="editable"
      :is-dirty
      :processing="form.processing"
      :recently-successful="form.recentlySuccessful"
      @discard="discardChanges"
      @save="saveQuestions()"
    />

    <SurveyTemplatePickerDialog
      v-if="editable"
      v-model:open="bankOpen"
      :templates="questionTemplates"
      :question-types
      :locale="activeLocale"
      @select="onSelectTemplate"
    />

    <ConfirmDialog
      :open="Boolean(pendingConfirm)"
      :title="pendingConfirm?.title ?? ''"
      :description="pendingConfirm?.description"
      :confirm-label="pendingConfirm?.confirmLabel ?? $t('surveys.flow.confirm_remove_action')"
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
      :title="$t('surveys.editor.unsaved_leave_title')"
      :description="$t('surveys.editor.unsaved_leave_description')"
      :confirm-label="$t('surveys.actions.leave_unsaved')"
      :cancel-label="$t('surveys.actions.stay')"
      destructive
      @confirm="confirmLeave"
    />
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { ArrowUpDown, Check, Library, Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

import { SurveyIcon } from '@/Components/icons';
import { ConfirmDialog, EmptyState, FormLocaleSwitch } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';

import { sectionDisplayTitle } from './surveyFlow';
import SurveyReadOnlyView from './SurveyReadOnlyView.vue';
import SurveyReorderView from './SurveyReorderView.vue';
import SurveySaveBar from './SurveySaveBar.vue';
import SurveySectionBand from './SurveySectionBand.vue';
import SurveyTemplatePickerDialog from './SurveyTemplatePickerDialog.vue';
import type {
  QuestionTypeOption,
  SurveyLocale,
  SurveyScaleOptions,
  SurveySection,
  TemplateEdit,
} from './types';
import { useSurveyEditor, type SurveyEditorState } from './useSurveyEditor';

const LOCALES: SurveyLocale[] = ['lt', 'en'];

const props = defineProps<{
  surveyId: string;
  initialSections: SurveySection[];
  questionTypes: QuestionTypeOption[];
  scales: SurveyScaleOptions;
  questionTemplates: TemplateEdit[];
  editable: boolean;
  state?: SurveyEditorState;
}>();

const emit = defineEmits<{
  dirtyChange: [dirty: boolean];
}>();

const ownsExternalState = Boolean(props.state);
const bankOpen = ref(false);
const bankTargetSectionKey = ref<string | undefined>(undefined);

const editor = props.state ?? useSurveyEditor({
  surveyId: () => props.surveyId,
  initialSections: () => props.initialSections,
  questionTypes: () => props.questionTypes,
  scales: () => props.scales,
  editable: () => props.editable,
});

const {
  activeLocale, sections, typeMap, expandedKey, openRoutingSectionKey, reordering,
  reorderAnnouncement, pendingConfirm, isDirty, restoredFromDraft, totalQuestionCount,
  missing, missingLocaleCounts, problems, form, formErrors, leaveDialogOpen, typeLabel,
  errorsForSection, errorsForQuestion, toggleExpand, enterReorderMode, addSection,
  addQuestion, addFromTemplate, updateQuestion, requestRemoveQuestion, requestRemoveSection,
  requestChangeQuestionType, requestToggleRequired, requestRemoveOption, requestToggleOther,
  requestRemoveRow, requestReplaceScale, moveQuestion, moveSection, confirmPendingAction, discardChanges,
  saveQuestions, confirmLeave,
} = editor;

const canReorder = computed(() => totalQuestionCount.value > 1 || sections.value.length > 1);
const unreachableSet = computed(() => new Set(problems.value.unreachableSectionKeys));

const problemLines = computed(() => {
  if (sections.value.length === 0) {
    return [];
  }
  const lines: string[] = [];
  sections.value.forEach((section, index) => {
    const label = `${index + 1}. ${sectionDisplayTitle(section, activeLocale.value, $t)}`;
    if (unreachableSet.value.has(section.localKey)) {
      lines.push($t('surveys.flow.section_problem_item', { section: label, problem: $t('surveys.flow.unreachable_section') }));
    }
    if (section.questions.length === 0) {
      lines.push($t('surveys.flow.section_problem_item', { section: label, problem: $t('surveys.flow.empty_section_problem') }));
    }
  });
  return lines;
});

function openBankForSection(sectionKey: string | undefined): void {
  bankTargetSectionKey.value = sectionKey;
  bankOpen.value = true;
}

function onSelectTemplate(template: TemplateEdit): void {
  addFromTemplate(template, bankTargetSectionKey.value);
}

function toggleRouting(sectionKey: string): void {
  openRoutingSectionKey.value = openRoutingSectionKey.value === sectionKey ? null : sectionKey;
}

function onConfirmOpenChange(open: boolean): void {
  if (!open) {
    pendingConfirm.value = null;
  }
}

const FIELD_ERROR = /^sections\.\d+\.(?:title|intro|next|decides_by|branches|questions\.\d+\.)/;

const generalErrors = computed(() => [...new Set(
  Object.entries(formErrors.value).filter(([key]) => !FIELD_ERROR.test(key)).map(([, message]) => message),
)]);

watch(isDirty, value => emit('dirtyChange', value), { immediate: true });

defineExpose({
  openNewQuestion: addQuestion,
  saveQuestions,
  isDirty,
});
</script>
