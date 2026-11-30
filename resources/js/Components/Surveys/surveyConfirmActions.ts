import { SurveyQuestionType } from '@/Types/enums';

import { OTHER_ANSWER_CODE, OTHER_BOX_CODE } from './questionCodes';
import {
  cleanDependentsAfterTypeChange,
  cleanOptionDependents,
  cleanRowDependents,
  clearDeciderForQuestion,
  dependentsOfTypeChange,
  removeQuestionAndCleanDeps,
  removeSectionAndCleanDeps,
} from './surveyCleanup';
import {
  dependentsOfOption,
  dependentsOfQuestion,
  dependentsOfRow,
  dependentsOfSection,
  isQuestionDecider,
  type Translator,
} from './surveyFlow';
import { convertQuestionType } from './surveyTree';
import type {
  EditorSection,
  PendingConfirmAction,
  QuestionTypeOption,
  SurveyLocale,
  SurveyScaleOptions,
} from './types';

export interface ConfirmContext {
  sections: EditorSection[];
  locale: SurveyLocale;
  typeMap: Record<string, QuestionTypeOption>;
  scales: SurveyScaleOptions;
  t: Translator;
}

export function planRemoveQuestion(
  ctx: ConfirmContext,
  si: number,
  qi: number,
  afterRemove: (removedKey: string) => void,
): PendingConfirmAction | null {
  const question = ctx.sections[si]?.questions[qi];
  if (!question) {
    return null;
  }
  const deps = dependentsOfQuestion(ctx.sections, question.localKey, ctx.locale, ctx.typeMap, ctx.t);
  const run = () => {
    const removed = removeQuestionAndCleanDeps(ctx.sections, si, qi);
    if (removed) {
      afterRemove(removed.localKey);
    }
  };
  if (deps.length === 0) {
    run();
    return null;
  }
  return {
    title: ctx.t('surveys.flow.confirm_remove_question_title'),
    description: ctx.t('surveys.flow.confirm_dependents_description'),
    confirmLabel: ctx.t('surveys.flow.confirm_remove_action'),
    items: deps.map(dep => dep.label),
    run,
  };
}

export function planRemoveSection(
  ctx: ConfirmContext,
  si: number,
  afterRemove: (removed: EditorSection) => void,
): PendingConfirmAction | null {
  const section = ctx.sections[si];
  if (!section || ctx.sections.length <= 1) {
    return null;
  }
  const deps = dependentsOfSection(ctx.sections, section.localKey, ctx.locale, ctx.typeMap, ctx.t);
  const run = () => {
    const removed = removeSectionAndCleanDeps(ctx.sections, si);
    if (removed) {
      afterRemove(removed);
    }
  };
  if (deps.length === 0 && section.questions.length === 0) {
    run();
    return null;
  }
  const description = section.questions.length > 0
    ? ctx.t('surveys.flow.confirm_nonempty_section_description', { count: String(section.questions.length) })
    : ctx.t('surveys.flow.confirm_dependents_description');

  return {
    title: ctx.t('surveys.flow.confirm_remove_section_title'),
    description,
    confirmLabel: ctx.t('surveys.flow.confirm_remove_action'),
    items: deps.map(dep => dep.label),
    run,
  };
}

export function planChangeType(
  ctx: ConfirmContext,
  si: number,
  qi: number,
  nextType: SurveyQuestionType,
): PendingConfirmAction | null {
  const question = ctx.sections[si]?.questions[qi];
  if (!question || question.type === nextType) {
    return null;
  }
  const deps = dependentsOfTypeChange(ctx.sections, question.localKey, nextType, ctx.scales, ctx.locale, ctx.typeMap, ctx.t);
  const run = () => {
    convertQuestionType(question, nextType, ctx.scales);
    cleanDependentsAfterTypeChange(ctx.sections, question.localKey, ctx.typeMap);
  };
  if (deps.length === 0) {
    run();
    return null;
  }
  return {
    title: ctx.t('surveys.flow.confirm_change_type_title'),
    description: ctx.t('surveys.flow.confirm_dependents_description'),
    confirmLabel: ctx.t('surveys.flow.confirm_change_action'),
    items: deps.map(dep => dep.label),
    run,
  };
}

export function planToggleRequired(
  ctx: ConfirmContext,
  si: number,
  qi: number,
  required: boolean,
): PendingConfirmAction | null {
  const question = ctx.sections[si]?.questions[qi];
  if (!question) {
    return null;
  }
  if (required || !isQuestionDecider(ctx.sections, question.localKey)) {
    question.is_required = required;
    return null;
  }
  return {
    title: ctx.t('surveys.flow.confirm_make_optional_title'),
    description: ctx.t('surveys.flow.confirm_dependents_description'),
    confirmLabel: ctx.t('surveys.flow.confirm_optional_action'),
    items: [ctx.t('surveys.flow.dep_section_decider', { section: String(si + 1), code: question.title })],
    run: () => {
      question.is_required = false;
      clearDeciderForQuestion(ctx.sections, question.localKey);
    },
  };
}

export function planRemoveOption(
  ctx: ConfirmContext,
  si: number,
  qi: number,
  optionIndex: number,
  apply: () => void,
): PendingConfirmAction | null {
  const question = ctx.sections[si]?.questions[qi];
  const option = question?.options[optionIndex];
  if (!question || !option) {
    return null;
  }
  const deps = dependentsOfOption(ctx.sections, question.localKey, option.code, ctx.locale, ctx.typeMap, ctx.t);
  const run = () => {
    apply();
    cleanOptionDependents(ctx.sections, question.localKey, option.code);
  };
  if (deps.length === 0) {
    run();
    return null;
  }
  return {
    title: ctx.t('surveys.flow.confirm_remove_option_title'),
    description: ctx.t('surveys.flow.confirm_dependents_description'),
    confirmLabel: ctx.t('surveys.flow.confirm_remove_action'),
    items: deps.map(dep => dep.label),
    run,
  };
}

export function planToggleOther(
  ctx: ConfirmContext,
  si: number,
  qi: number,
  enabled: boolean,
): PendingConfirmAction | null {
  const question = ctx.sections[si]?.questions[qi];
  if (!question) {
    return null;
  }
  if (enabled) {
    question.has_other = true;
    return null;
  }
  const otherCode = question.type === SurveyQuestionType.MultipleChoice ? OTHER_BOX_CODE : OTHER_ANSWER_CODE;
  const deps = dependentsOfOption(ctx.sections, question.localKey, otherCode, ctx.locale, ctx.typeMap, ctx.t);
  const run = () => {
    question.has_other = false;
    cleanOptionDependents(ctx.sections, question.localKey, otherCode);
  };
  if (deps.length === 0) {
    run();
    return null;
  }
  return {
    title: ctx.t('surveys.flow.confirm_remove_other_title'),
    description: ctx.t('surveys.flow.confirm_dependents_description'),
    confirmLabel: ctx.t('surveys.flow.confirm_remove_action'),
    items: deps.map(dep => dep.label),
    run,
  };
}

export function planRemoveRow(
  ctx: ConfirmContext,
  si: number,
  qi: number,
  rowIndex: number,
): PendingConfirmAction | null {
  const question = ctx.sections[si]?.questions[qi];
  const row = question?.rows[rowIndex];
  if (!question || !row) {
    return null;
  }
  const deps = dependentsOfRow(ctx.sections, question.localKey, row.code, ctx.locale, ctx.typeMap, ctx.t);
  const run = () => {
    question.rows.splice(rowIndex, 1);
    cleanRowDependents(ctx.sections, question.localKey, row.code);
  };
  if (deps.length === 0) {
    run();
    return null;
  }
  return {
    title: ctx.t('surveys.flow.confirm_remove_row_title'),
    description: ctx.t('surveys.flow.confirm_dependents_description'),
    confirmLabel: ctx.t('surveys.flow.confirm_remove_action'),
    items: deps.map(dep => dep.label),
    run,
  };
}
