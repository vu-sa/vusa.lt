<template>
  <li
    :data-question-index="questionIndex"
    :data-question-key="question.localKey"
    data-testid="editable-question-item"
  >
    <div class="flex items-center gap-2 py-2">
      <button
        type="button"
        :class="[
          'flex min-h-11 min-w-0 flex-1 items-center gap-3 py-1.5 text-left transition-colors hover:text-brand',
          'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
        ]"
        :aria-expanded="expanded"
        data-testid="toggle-question-row"
        @click="emit('toggle')"
      >
        <span class="w-6 shrink-0 text-right font-mono text-xs text-muted-foreground tabular-nums">
          {{ questionIndex + 1 }}.
        </span>
        <div class="min-w-0 flex-1">
          <p :class="['truncate text-sm font-medium', !hasText && 'text-muted-foreground italic']">
            {{ displayText }}
            <span v-if="question.is_required" class="text-destructive"> * </span>
          </p>
          <div
            class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted-foreground"
          >
            <span class="font-mono">{{ question.title }}</span>
            <span aria-hidden="true">·</span>
            <span>{{ typeLabel }}</span>
            <template v-if="templateMeta">
              <span aria-hidden="true">·</span>
              <span data-testid="question-template-meta">{{ templateMeta }}</span>
            </template>
            <template v-if="visibilitySummary">
              <span aria-hidden="true">·</span>
              <span class="text-foreground/80" data-testid="question-row-visibility">
                {{ visibilitySummary }}
              </span>
            </template>
            <template v-if="isDecider">
              <span aria-hidden="true">·</span>
              <span class="font-medium text-foreground" data-testid="question-row-decider">
                {{ $t('surveys.flow.decides_path_badge') }}
              </span>
            </template>
            <template v-if="missing > 0">
              <span aria-hidden="true">·</span>
              <span class="font-medium text-status-attention" data-testid="question-row-missing">
                {{ $t('surveys.editor.missing_fields', { count: String(missing) }) }}
              </span>
            </template>
            <template v-if="hasErrors">
              <span aria-hidden="true">·</span>
              <span
                class="inline-flex items-center gap-1 font-medium text-status-danger"
                data-testid="question-row-error-badge"
              >
                <AlertCircle class="size-3.5" aria-hidden="true" />
                {{ $t('surveys.editor.has_errors') }}
              </span>
            </template>
          </div>
        </div>
        <ChevronDown
          :class="[
            'size-4 shrink-0 text-muted-foreground transition-transform',
            expanded && 'rotate-180',
          ]"
          aria-hidden="true"
        />
      </button>

      <Button
        type="button"
        variant="ghost"
        size="icon-lg"
        :aria-label="$t('surveys.actions.remove_question')"
        data-testid="remove-question"
        @click="emit('remove')"
      >
        <Trash2 class="size-4 text-muted-foreground hover:text-destructive" aria-hidden="true" />
      </Button>
    </div>

    <div v-if="templateError" class="pb-2 pl-9">
      <SurveyTemplateLinkError
        :message="templateError"
        :can-unlink="question.id === null"
        @unlink="emit('unlink-template')"
      />
    </div>

    <div
      v-if="expanded"
      class="u-inset border-t border-border px-4 py-5"
      data-testid="expanded-question-panel"
    >
      <SurveyQuestionFields
        :model-value="question"
        :locale
        :question-types
        :scales
        :errors
        :id-prefix="`survey-s-${sectionIndex}-q-${questionIndex}`"
        show-conditions
        guard-changes
        :earlier-groups
        :sections
        :is-decider
        @update:model-value="emit('update:question', $event)"
        @request-type-change="emit('request-type-change', $event)"
        @request-toggle-required="emit('request-toggle-required', $event)"
        @request-remove-option="(idx, apply) => emit('request-remove-option', idx, apply)"
        @request-toggle-other="emit('request-toggle-other', $event)"
        @request-remove-row="emit('request-remove-row', $event)"
        @request-replace-scale="emit('request-replace-scale', $event)"
      />

      <div class="mt-5 flex justify-end border-t border-border pt-3">
        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          data-testid="close-question-row"
          @click="emit('close')"
        >
          {{ $t('surveys.actions.done_editing') }}
        </Button>
      </div>
    </div>
  </li>
</template>

<script setup lang="ts">
import { AlertCircle, ChevronDown, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { Button } from '@/Components/ui/button';
import type { SurveyQuestionType } from '@/Types/enums';

import type { EarlierQuestionGroup } from './surveyFlow';
import SurveyQuestionFields from './SurveyQuestionFields.vue';
import SurveyTemplateLinkError from './SurveyTemplateLinkError.vue';
import { formatTemplateLink } from './surveyTree';
import type {
  EditorQuestion,
  EditorSection,
  QuestionDraft,
  QuestionTypeOption,
  SurveyLocale,
  SurveyScaleOptions,
} from './types';

const props = defineProps<{
  question: EditorQuestion;
  sectionIndex: number;
  questionIndex: number;
  expanded: boolean;
  locale: SurveyLocale;
  questionTypes: QuestionTypeOption[];
  scales: SurveyScaleOptions;
  sections: EditorSection[];
  earlierGroups: EarlierQuestionGroup[];
  isDecider: boolean;
  visibilitySummary: string | null;
  errors: Record<string, string>;
  hasErrors: boolean;
  /** Texts left empty in the shown language. */
  missing: number;
  hasText: boolean;
  displayText: string;
  typeLabel: string;
}>();

const emit = defineEmits<{
  toggle: [];
  close: [];
  remove: [];
  'unlink-template': [];
  'update:question': [next: QuestionDraft];
  'request-type-change': [nextType: SurveyQuestionType];
  'request-toggle-required': [required: boolean];
  'request-remove-option': [index: number, apply: () => void];
  'request-toggle-other': [enabled: boolean];
  'request-remove-row': [index: number];
  'request-replace-scale': [apply: () => void];
}>();

const templateMeta = computed(() => formatTemplateLink(props.question.template, $t));

const templateError = computed(
  () =>
    props.errors.template ?? props.errors['template.version_id'] ?? props.errors['template.key'],
);
</script>
