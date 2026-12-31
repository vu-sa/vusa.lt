<template>
  <div class="space-y-8" data-testid="questions-readonly-list">
    <section
      v-for="(section, sectionIndex) in sections"
      :key="section.localKey"
      class="space-y-3"
      data-testid="readonly-section-item"
    >
      <div v-if="showSectionHeader(section)" class="space-y-1">
        <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
          <h3 class="text-xs u-caps text-muted-foreground">
            <template v-if="sections.length > 1"> {{ sectionIndex + 1 }}. </template
            >{{ sectionDisplayTitle(section, locale, $t) }}
          </h3>
          <span
            v-if="sectionTemplateMeta(section)"
            class="text-xs text-muted-foreground"
            data-testid="readonly-section-template-meta"
          >
            {{ sectionTemplateMeta(section) }}
          </span>
        </div>
        <p v-if="sectionIntro(section)" class="text-sm whitespace-pre-line text-muted-foreground">
          {{ sectionIntro(section) }}
        </p>
      </div>

      <ol v-if="section.questions.length > 0" class="divide-y divide-border border-y border-border">
        <li
          v-for="(question, questionIndex) in section.questions"
          :key="question.localKey"
          class="space-y-2 py-4"
          data-testid="readonly-question-item"
        >
          <div class="flex flex-wrap items-baseline justify-between gap-2">
            <div class="flex min-w-0 items-baseline gap-2">
              <span class="shrink-0 font-mono text-xs text-muted-foreground tabular-nums">
                {{ questionIndex + 1 }}.
              </span>
              <p class="text-sm font-semibold text-foreground">
                {{ questionText(question) }}
                <span
                  v-if="question.is_required"
                  class="text-destructive"
                  :title="$t('surveys.fields.is_required')"
                >
                  *
                </span>
              </p>
            </div>
            <span class="shrink-0 text-xs text-muted-foreground">
              <span class="font-mono">{{ question.title }}</span> · {{ typeLabel(question.type) }}
            </span>
          </div>

          <p
            v-if="questionTemplateMeta(question)"
            class="pl-6 text-xs text-muted-foreground"
            data-testid="readonly-question-template-meta"
          >
            {{ questionTemplateMeta(question) }}
          </p>

          <p
            v-if="visibilityFor(question)"
            class="pl-6 text-xs text-muted-foreground"
            data-testid="readonly-question-visibility"
          >
            {{ visibilityFor(question) }}
          </p>

          <p v-if="helpText(question)" class="pl-6 text-xs text-muted-foreground">
            {{ helpText(question) }}
          </p>

          <ul
            v-if="
              typeMap[question.type]?.hasOptions &&
              !typeMap[question.type]?.hasScale &&
              (question.options.length > 0 || question.has_other)
            "
            class="space-y-1 pl-6 text-sm text-muted-foreground"
          >
            <li
              v-for="(option, optIndex) in question.options"
              :key="`${question.localKey}-opt-${optIndex}`"
              class="flex items-center gap-2"
            >
              <span class="size-1.5 shrink-0 bg-muted-foreground/60" aria-hidden="true" />
              <span>{{ option.label[locale] || option.label.lt || option.code }}</span>
            </li>
            <li v-if="question.has_other" class="flex items-center gap-2 italic">
              <span class="size-1.5 shrink-0 bg-muted-foreground/60" aria-hidden="true" />
              <span>{{ $t('surveys.editor.other_readonly') }}</span>
            </li>
          </ul>

          <div
            v-else-if="typeMap[question.type]?.hasScale"
            class="space-y-2 pl-6 text-sm text-muted-foreground"
          >
            <div
              v-if="typeMap[question.type]?.hasRows && question.rows.length > 0"
              class="space-y-1"
            >
              <p class="text-xs font-medium text-foreground">
                {{ $t('surveys.editor.rows_summary', { count: String(question.rows.length) }) }}
              </p>
              <ul class="space-y-1">
                <li
                  v-for="(row, rowIndex) in question.rows"
                  :key="`${question.localKey}-row-${rowIndex}`"
                  class="flex items-center gap-2"
                >
                  <span class="size-1.5 shrink-0 bg-muted-foreground/60" aria-hidden="true" />
                  <span>{{ row.label[locale] || row.label.lt || row.code }}</span>
                </li>
              </ul>
            </div>
            <p v-if="question.options.length > 0" class="text-xs text-muted-foreground">
              {{ scaleSummary(question) }}
            </p>
          </div>

          <p
            v-else-if="typeMap[question.type]?.isNumber && numberSummary(question)"
            class="pl-6 text-xs text-muted-foreground"
          >
            {{ numberSummary(question) }}
          </p>
        </li>
      </ol>
      <p v-else class="border-y border-border py-3 text-xs text-muted-foreground">
        {{ $t('surveys.editor.section_empty') }}
      </p>

      <div
        v-if="showSectionRouting(section)"
        class="space-y-0.5 text-xs text-muted-foreground"
        data-testid="readonly-section-routing"
      >
        <p v-if="!coversEveryAnswer(section, typeMap)">
          {{
            $t('surveys.flow.next_line', { destination: sectionDestination(section, sectionIndex) })
          }}
        </p>
        <p v-for="line in sectionBranches(section)" :key="line.code" class="text-foreground/80">
          {{ line.text }}
        </p>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import {
  answerChoicesForQuestion,
  coversEveryAnswer,
  sectionDisplayTitle,
  summarizeDestination,
  summarizeVisibility,
} from './surveyFlow';
import { formatTemplateLink } from './surveyTree';
import type { EditorQuestion, EditorSection, QuestionTypeOption, SurveyLocale } from './types';

const props = withDefaults(
  defineProps<{
    sections: EditorSection[];
    locale: SurveyLocale;
    typeMap: Record<string, QuestionTypeOption>;
    typeLabel: (type: string) => string;
    hideSectionHeader?: boolean;
  }>(),
  {
    hideSectionHeader: false,
  },
);

const sectionTemplateMeta = (section: EditorSection) => formatTemplateLink(section.template, $t);
const questionTemplateMeta = (question: EditorQuestion) =>
  formatTemplateLink(question.template, $t);

const showSectionHeader = (section: EditorSection) =>
  !props.hideSectionHeader &&
  (props.sections.length > 1 ||
    Boolean(section.template) ||
    Boolean(section.intro.lt.trim() || section.intro.en.trim()) ||
    section.title.lt.trim() !== 'Klausimai');

const showSectionRouting = (section: EditorSection) =>
  !props.hideSectionHeader &&
  (props.sections.length >= 2 || section.next.type === 'end' || section.branches.length > 0);

const sectionIntro = (section: EditorSection) =>
  section.intro[props.locale].trim() || section.intro.lt.trim();

const questionText = (question: EditorQuestion) =>
  question.question[props.locale].trim() ||
  question.question.lt.trim() ||
  $t('surveys.editor.untitled_question');

const helpText = (question: EditorQuestion) =>
  question.help[props.locale].trim() || question.help.lt.trim();

const visibilityFor = (question: EditorQuestion) =>
  summarizeVisibility(question.visible_if, props.sections, props.locale, props.typeMap, $t);

function scaleSummary(question: EditorQuestion): string {
  const points = question.options
    .map(
      (option) =>
        `${option.code}. ${option.label[props.locale].trim() || option.label.lt.trim() || option.code}`,
    )
    .join(' · ');
  return $t('surveys.editor.scale_summary', { count: String(question.options.length), points });
}

function numberSummary(question: EditorQuestion): string {
  const parts: string[] = [];
  if (question.number_min !== null && question.number_max !== null) {
    parts.push(
      $t('surveys.editor.range_between', {
        min: String(question.number_min),
        max: String(question.number_max),
      }),
    );
  } else if (question.number_min !== null) {
    parts.push($t('surveys.editor.range_from', { min: String(question.number_min) }));
  } else if (question.number_max !== null) {
    parts.push($t('surveys.editor.range_to', { max: String(question.number_max) }));
  }
  if (question.is_integer) {
    parts.push($t('surveys.fields.is_integer'));
  }
  return parts.join(' · ');
}

function sectionDestination(section: EditorSection, sectionIndex: number): string {
  if (props.sections.length >= 2 && sectionIndex === props.sections.length - 1) {
    return $t('surveys.flow.survey_end');
  }
  return summarizeDestination(section.next, props.sections, props.locale, $t);
}

function sectionBranches(section: EditorSection): { code: string; text: string }[] {
  if (!section.decidesByKey || section.branches.length === 0) {
    return [];
  }
  const decider = section.questions.find((q) => q.localKey === section.decidesByKey);
  if (!decider) {
    return [];
  }
  const choiceLabel = new Map(
    answerChoicesForQuestion(decider, props.locale, props.typeMap, $t).map((c) => [
      c.code,
      c.label,
    ]),
  );
  return section.branches.map((branch) => ({
    code: branch.code,
    text: `${decider.title}. ${$t('surveys.flow.branch_line', {
      answer: choiceLabel.get(branch.code) ?? branch.code,
      destination: summarizeDestination(branch.to, props.sections, props.locale, $t),
    })}`,
  }));
}
</script>
