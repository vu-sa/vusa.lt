<template>
  <div class="max-w-4xl space-y-5" data-slot="survey-questions-editor">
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
      <div :class="segmentGroupClass" role="group" :aria-label="$t('Kalba')">
        <button
          v-for="loc in LOCALES"
          :key="loc"
          type="button"
          :class="segmentVariants({ active: activeLocale === loc })"
          :aria-pressed="activeLocale === loc"
          :data-testid="`editor-locale-${loc}`"
          @click="activeLocale = loc"
        >
          <LocaleFlag :locale="loc" />
          <span>{{ loc.toUpperCase() }}</span>
        </button>
      </div>

      <div v-if="editable" class="flex flex-wrap items-center gap-2">
        <template v-if="reordering">
          <Button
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
        </template>
        <template v-else>
          <Button
            type="button"
            variant="outline"
            size="sm"
            voice="sentence"
            data-testid="add-question"
            @click="addQuestion"
          >
            <Plus aria-hidden="true" />
            {{ $t('surveys.actions.add_question') }}
          </Button>

          <Button
            v-if="questionTemplates.length > 0"
            type="button"
            variant="outline"
            size="sm"
            voice="sentence"
            data-testid="open-bank-picker"
            @click="bankOpen = true"
          >
            <Library aria-hidden="true" />
            {{ $t('surveys.actions.add_from_template') }}
          </Button>

          <Button
            v-if="questions.length > 1"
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
      v-if="formErrors.questions"
      role="alert"
      class="border border-status-danger-border bg-status-danger-surface px-4 py-3 text-sm text-status-danger"
      data-testid="questions-general-error"
    >
      {{ formErrors.questions }}
    </div>

    <p v-if="editable && reordering" class="text-sm text-muted-foreground">
      {{ $t('surveys.editor.reorder_hint') }}
    </p>

    <EmptyState
      v-if="questions.length === 0"
      mode="empty"
      :icon="SurveyIcon"
      :title="$t('surveys.helpers.no_questions_yet')"
      :action-label="editable ? $t('surveys.actions.add_question') : undefined"
      @action="addQuestion"
    />

    <ol v-else-if="!editable" class="divide-y divide-border border-y border-border" data-testid="questions-readonly-list">
      <li
        v-for="(question, index) in questions"
        :key="question.localKey"
        class="space-y-2 py-4"
        data-testid="readonly-question-item"
      >
        <div class="flex flex-wrap items-baseline justify-between gap-2">
          <div class="flex min-w-0 items-baseline gap-2">
            <span class="shrink-0 font-mono text-xs tabular-nums text-muted-foreground">
              {{ index + 1 }}.
            </span>
            <p class="text-sm font-semibold text-foreground">
              {{ displayQuestionText(question) }}
              <span v-if="question.is_required" class="text-destructive" :title="$t('surveys.editor.required_tag')">
                *
              </span>
            </p>
          </div>
          <span class="shrink-0 text-xs text-muted-foreground">
            {{ typeLabel(question.type) }}
          </span>
        </div>

        <p v-if="displayHelpText(question)" class="pl-6 text-xs text-muted-foreground">
          {{ displayHelpText(question) }}
        </p>

        <ul
          v-if="typeHasOptions(question.type) && question.options.length > 0"
          class="space-y-1 pl-6 text-sm text-muted-foreground"
        >
          <li
            v-for="(option, optIndex) in question.options"
            :key="`${question.localKey}-${optIndex}`"
            class="flex items-center gap-2"
          >
            <span class="size-1.5 shrink-0 bg-muted-foreground/60" aria-hidden="true" />
            <span>{{ option.label[activeLocale] || option.label.lt || option.code }}</span>
          </li>
        </ul>
      </li>
    </ol>

    <ol v-else-if="reordering" class="divide-y divide-border border-y border-border" data-testid="questions-reorder-list">
      <li
        v-for="(question, index) in questions"
        :key="question.localKey"
        class="flex items-center gap-3 py-2.5"
        data-testid="reorder-question-item"
      >
        <span class="w-6 shrink-0 text-right font-mono text-xs tabular-nums text-muted-foreground">
          {{ index + 1 }}.
        </span>
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-medium text-foreground">
            {{ displayQuestionText(question) }}
          </p>
          <p class="text-xs text-muted-foreground">
            {{ typeLabel(question.type) }}
          </p>
        </div>
        <div class="flex shrink-0 items-center gap-1">
          <Button
            type="button"
            variant="outline"
            size="icon-lg"
            :disabled="index === 0"
            :aria-label="$t('surveys.actions.move_up')"
            data-testid="move-question-up"
            @click="moveQuestion(index, -1)"
          >
            <ArrowUp class="size-4" aria-hidden="true" />
          </Button>
          <Button
            type="button"
            variant="outline"
            size="icon-lg"
            :disabled="index === questions.length - 1"
            :aria-label="$t('surveys.actions.move_down')"
            data-testid="move-question-down"
            @click="moveQuestion(index, 1)"
          >
            <ArrowDown class="size-4" aria-hidden="true" />
          </Button>
        </div>
      </li>
    </ol>

    <ol v-else class="divide-y divide-border border-y border-border" data-testid="questions-edit-list">
      <SurveyQuestionRow
        v-for="(question, index) in questions"
        :key="question.localKey"
        :question
        :index
        :expanded="expandedKey === question.localKey"
        :locale="activeLocale"
        :question-types
        :errors="errorsForQuestion(formErrors, index)"
        :has-errors="questionHasErrors(index)"
        :has-text="hasQuestionText(question)"
        :display-text="displayQuestionText(question)"
        :type-label="typeLabel(question.type)"
        @toggle="toggleExpand(question.localKey)"
        @close="expandedKey = null"
        @remove="removeQuestion(index)"
        @update:question="updateQuestion(index, $event)"
      />
    </ol>

    <div
      v-if="editable && (isDirty || form.recentlySuccessful)"
      class="sticky bottom-0 z-20 flex flex-wrap items-center justify-between gap-3 border-t border-border bg-background py-3"
      data-testid="questions-save-bar"
    >
      <div class="text-xs" role="status" aria-live="polite">
        <span
          v-if="isDirty"
          class="inline-flex items-center gap-1.5 font-medium text-status-attention"
          data-testid="questions-unsaved-indicator"
        >
          <span class="size-1.5 bg-status-attention" aria-hidden="true" />
          {{ $t('surveys.editor.unsaved') }}
        </span>
        <span v-else-if="form.recentlySuccessful" class="inline-flex items-center gap-1.5 text-status-success">
          <Check class="size-3.5" aria-hidden="true" />
          {{ $t('surveys.editor.saved') }}
        </span>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <Button
          v-if="isDirty"
          type="button"
          variant="ghost"
          size="sm"
          voice="sentence"
          :disabled="form.processing"
          data-testid="discard-questions"
          @click="discardChanges"
        >
          {{ $t('surveys.actions.discard_changes') }}
        </Button>

        <Button
          v-if="isDirty"
          type="button"
          variant="brand"
          :disabled="form.processing"
          data-testid="save-questions"
          @click="saveQuestions()"
        >
          <Loader2 v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" />
          <Save v-else class="size-4" aria-hidden="true" />
          {{ $t('surveys.actions.save_questions') }}
        </Button>
      </div>
    </div>

    <SurveyTemplatePickerDialog
      v-if="editable"
      v-model:open="bankOpen"
      :templates="questionTemplates"
      :question-types
      :locale="activeLocale"
      @select="addFromTemplate"
    />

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
import { ArrowDown, ArrowUp, ArrowUpDown, Check, Library, Loader2, Plus, Save } from '@lucide/vue';
import { ref, watch } from 'vue';

import { SurveyIcon } from '@/Components/icons';
import { ConfirmDialog, EmptyState } from '@/Components/Patterns';
import LocaleFlag from '@/Components/Shared/LocaleFlag.vue';
import { Button } from '@/Components/ui/button';
import { segmentGroupClass, segmentVariants } from '@/Components/ui/control';

import { errorsForQuestion } from './questionCodes';
import SurveyQuestionRow from './SurveyQuestionRow.vue';
import SurveyTemplatePickerDialog from './SurveyTemplatePickerDialog.vue';
import type { QuestionTypeOption, SurveyLocale, SurveyQuestion, TemplateEdit } from './types';
import { useSurveyQuestions, type SurveyQuestionsState } from './useSurveyQuestions';

const LOCALES: SurveyLocale[] = ['lt', 'en'];

const props = defineProps<{
  surveyId: string;
  initialQuestions: SurveyQuestion[];
  questionTypes: QuestionTypeOption[];
  questionTemplates: TemplateEdit[];
  editable: boolean;
  state?: SurveyQuestionsState;
}>();

const emit = defineEmits<{
  dirtyChange: [dirty: boolean];
}>();

const ownsExternalState = Boolean(props.state);
const bankOpen = ref(false);

const editor = props.state ?? useSurveyQuestions({
  surveyId: () => props.surveyId,
  initialQuestions: () => props.initialQuestions,
  questionTypes: () => props.questionTypes,
  editable: () => props.editable,
});

const {
  activeLocale,
  questions,
  expandedKey,
  reordering,
  isDirty,
  restoredFromDraft,
  form,
  formErrors,
  leaveDialogOpen,
  typeHasOptions,
  typeLabel,
  questionHasErrors,
  hasQuestionText,
  displayQuestionText,
  displayHelpText,
  toggleExpand,
  enterReorderMode,
  addQuestion,
  addFromTemplate,
  updateQuestion,
  removeQuestion,
  moveQuestion,
  discardChanges,
  saveQuestions,
  confirmLeave,
} = editor;

watch(isDirty, value => emit('dirtyChange', value), { immediate: true });

defineExpose({
  openNewQuestion: addQuestion,
  saveQuestions,
  isDirty,
});
</script>
