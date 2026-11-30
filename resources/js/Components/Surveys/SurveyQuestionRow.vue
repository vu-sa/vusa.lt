<template>
  <li :data-question-index="index" data-testid="editable-question-item">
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
        <span class="w-6 shrink-0 text-right font-mono text-xs tabular-nums text-muted-foreground">
          {{ index + 1 }}.
        </span>
        <div class="min-w-0 flex-1">
          <p :class="['truncate text-sm font-medium', !hasText && 'italic text-muted-foreground']">
            {{ displayText }}
            <span v-if="question.is_required" class="text-destructive">
              *
            </span>
          </p>
          <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted-foreground">
            <span>{{ typeLabel }}</span>
            <template v-if="question.survey_question_template_id">
              <span aria-hidden="true">·</span>
              <span>{{ $t('surveys.editor.from_bank') }}</span>
            </template>
            <template v-if="missing > 0">
              <span aria-hidden="true">·</span>
              <span class="font-medium text-status-attention" data-testid="question-row-missing">
                {{ $t('surveys.editor.missing_fields', { count: String(missing) }) }}
              </span>
            </template>
            <template v-if="hasErrors">
              <span aria-hidden="true">·</span>
              <span class="inline-flex items-center gap-1 font-medium text-status-danger" data-testid="question-row-error-badge">
                <AlertCircle class="size-3.5" aria-hidden="true" />
                {{ $t('surveys.editor.has_errors') }}
              </span>
            </template>
          </div>
        </div>
        <ChevronDown
          :class="['size-4 shrink-0 text-muted-foreground transition-transform', expanded && 'rotate-180']"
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

    <div
      v-if="expanded"
      class="border-t border-border bg-secondary/30 px-4 py-5"
      data-testid="expanded-question-panel"
    >
      <SurveyQuestionFields
        :model-value="question"
        :locale
        :question-types
        :errors
        :id-prefix="`survey-q-${index}`"
        @update:model-value="emit('update:question', $event)"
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
import { trans as $t } from 'laravel-vue-i18n';
import { AlertCircle, ChevronDown, Trash2 } from '@lucide/vue';

import { Button } from '@/Components/ui/button';

import SurveyQuestionFields from './SurveyQuestionFields.vue';
import type { EditorQuestion, QuestionDraft, QuestionTypeOption, SurveyLocale } from './types';

defineProps<{
  question: EditorQuestion;
  index: number;
  expanded: boolean;
  locale: SurveyLocale;
  questionTypes: QuestionTypeOption[];
  errors: Record<string, string>;
  hasErrors: boolean;
  /** Texts left empty in the shown language. */
  missing: number;
  hasText: boolean;
  displayText: string;
  typeLabel: string;
}>();

const emit = defineEmits<{
  'toggle': [];
  'close': [];
  'remove': [];
  'update:question': [next: QuestionDraft];
}>();
</script>
