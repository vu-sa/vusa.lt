<template>
  <div class="space-y-6" data-testid="questions-reorder-list">
    <div class="sr-only" role="status" aria-live="polite" data-testid="reorder-announcement">
      {{ announcement }}
    </div>

    <div
      v-for="(section, sectionIndex) in sections"
      :key="section.localKey"
      class="space-y-2"
      data-testid="reorder-section-group"
    >
      <div class="flex items-center justify-between gap-3 border-b border-border pb-2">
        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted-foreground">
            <span class="u-caps">
              {{ $t('surveys.editor.section_eyebrow', { number: String(sectionIndex + 1) }) }}
            </span>
            <template v-if="formatTemplateLink(section.template, $t)">
              <span aria-hidden="true">·</span>
              <span data-testid="reorder-section-template-meta">
                {{ formatTemplateLink(section.template, $t) }}
              </span>
            </template>
          </div>
          <p class="truncate text-sm font-semibold text-foreground">
            {{ sectionDisplayTitle(section, locale, $t) }}
          </p>
          <p
            v-if="sectionBlockedReason(sectionIndex)"
            class="mt-0.5 text-xs text-muted-foreground"
            data-testid="reorder-section-blocked-reason"
          >
            {{ sectionBlockedReason(sectionIndex) }}
          </p>
        </div>

        <div
          v-if="allowSectionReorder && sections.length > 1"
          class="flex shrink-0 items-center gap-1"
        >
          <Button
            type="button"
            variant="outline"
            size="icon-lg"
            :disabled="!canMoveSection(sections, sectionIndex, -1, $t).allowed"
            :aria-label="$t('common.move_up')"
            data-testid="move-section-up"
            @click="emit('move-section', sectionIndex, -1)"
          >
            <ArrowUp class="size-4" aria-hidden="true" />
          </Button>
          <Button
            type="button"
            variant="outline"
            size="icon-lg"
            :disabled="!canMoveSection(sections, sectionIndex, 1, $t).allowed"
            :aria-label="$t('common.move_down')"
            data-testid="move-section-down"
            @click="emit('move-section', sectionIndex, 1)"
          >
            <ArrowDown class="size-4" aria-hidden="true" />
          </Button>
        </div>
      </div>

      <ol v-if="section.questions.length > 0" class="divide-y divide-border border-b border-border">
        <li
          v-for="(question, questionIndex) in section.questions"
          :key="question.localKey"
          class="flex items-center gap-3 py-2.5"
          data-testid="reorder-question-item"
        >
          <span
            class="w-6 shrink-0 text-right font-mono text-xs text-muted-foreground tabular-nums"
          >
            {{ questionIndex + 1 }}.
          </span>
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium text-foreground">
              <span class="mr-1.5 font-mono text-xs text-muted-foreground">{{
                question.title
              }}</span>
              {{
                question.question[locale].trim() ||
                question.question.lt.trim() ||
                $t('surveys.editor.untitled_question')
              }}
            </p>
            <p class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted-foreground">
              <span>{{ typeLabel(question.type) }}</span>
              <template v-if="formatTemplateLink(question.template, $t)">
                <span aria-hidden="true">·</span>
                <span data-testid="reorder-question-template-meta">
                  {{ formatTemplateLink(question.template, $t) }}
                </span>
              </template>
            </p>
            <p
              v-if="questionBlockedReason(sectionIndex, questionIndex)"
              class="mt-0.5 text-xs text-status-attention"
              data-testid="reorder-question-blocked-reason"
            >
              {{ questionBlockedReason(sectionIndex, questionIndex) }}
            </p>
          </div>
          <div class="flex shrink-0 items-center gap-1">
            <Button
              type="button"
              variant="outline"
              size="icon-lg"
              :disabled="!canMoveQuestion(sections, sectionIndex, questionIndex, -1, $t).allowed"
              :aria-label="$t('surveys.actions.move_up')"
              data-testid="move-question-up"
              @click="emit('move-question', sectionIndex, questionIndex, -1)"
            >
              <ArrowUp class="size-4" aria-hidden="true" />
            </Button>
            <Button
              type="button"
              variant="outline"
              size="icon-lg"
              :disabled="!canMoveQuestion(sections, sectionIndex, questionIndex, 1, $t).allowed"
              :aria-label="$t('surveys.actions.move_down')"
              data-testid="move-question-down"
              @click="emit('move-question', sectionIndex, questionIndex, 1)"
            >
              <ArrowDown class="size-4" aria-hidden="true" />
            </Button>
          </div>
        </li>
      </ol>
      <p v-else class="py-3 text-xs text-muted-foreground">
        {{ $t('surveys.editor.section_empty') }}
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ArrowDown, ArrowUp } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { Button } from '@/Components/ui/button';

import { canMoveQuestion, canMoveSection, sectionDisplayTitle } from './surveyFlow';
import { formatTemplateLink } from './surveyTree';
import type { EditorSection, SurveyLocale } from './types';

const props = withDefaults(
  defineProps<{
    sections: EditorSection[];
    locale: SurveyLocale;
    announcement: string;
    typeLabel: (type: string) => string;
    allowSectionReorder?: boolean;
  }>(),
  {
    allowSectionReorder: true,
  },
);

const emit = defineEmits<{
  'move-question': [sectionIndex: number, questionIndex: number, delta: -1 | 1];
  'move-section': [sectionIndex: number, delta: -1 | 1];
}>();

function questionBlockedReason(si: number, qi: number): string | null {
  return (
    canMoveQuestion(props.sections, si, qi, -1, $t).reason ??
    canMoveQuestion(props.sections, si, qi, 1, $t).reason
  );
}

function sectionBlockedReason(si: number): string | null {
  if (!props.allowSectionReorder) {
    return null;
  }
  return (
    canMoveSection(props.sections, si, -1, $t).reason ??
    canMoveSection(props.sections, si, 1, $t).reason
  );
}
</script>
