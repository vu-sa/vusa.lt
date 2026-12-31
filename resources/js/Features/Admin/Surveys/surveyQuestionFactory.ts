import { SurveyQuestionType } from '@/Types/enums';

import {
  emptyLocalizedText,
  generateAnswerCode,
  generateQuestionCode,
  generateRowCode,
  normalizeAnswerCodesForType,
} from './questionCodes';
import type {
  AnswerOption,
  EditorQuestion,
  EditorSection,
  LocalizedText,
  QuestionDraft,
  SurveyScaleOptions,
  SurveyTreeSettings,
} from './types';

let sectionCounter = 0;
let questionCounter = 0;

export const nextSectionKey = (): string => `sec-${(sectionCounter += 1)}`;
export const nextQuestionKey = (): string => `q-${(questionCounter += 1)}`;

const CHOICE_TYPES = new Set<SurveyQuestionType>([
  SurveyQuestionType.SingleChoice,
  SurveyQuestionType.Dropdown,
  SurveyQuestionType.MultipleChoice,
]);

const SCALE_TYPES = new Set<SurveyQuestionType>([
  SurveyQuestionType.Likert,
  SurveyQuestionType.LikertMatrix,
]);

export function cloneOptions(list: readonly AnswerOption[] | null | undefined): AnswerOption[] {
  return (list ?? []).map((item) => ({
    code: item.code ?? '',
    label: emptyLocalizedText(item.label),
  }));
}

export function parseNullableNumber(value: number | string | null | undefined): number | null {
  if (value === null || value === undefined || value === '') {
    return null;
  }
  const num = Number(value);
  return Number.isFinite(num) ? num : null;
}

export function emptySurveySettings(
  source?: Partial<SurveyTreeSettings> | null,
): SurveyTreeSettings {
  return {
    description: emptyLocalizedText(source?.description),
    welcome_text: emptyLocalizedText(source?.welcome_text),
    is_anonymous: source?.is_anonymous ?? true,
  };
}

export function cloneSurveySettings(
  source: SurveyTreeSettings | null | undefined,
): SurveyTreeSettings | null {
  return source ? emptySurveySettings(source) : null;
}

export function createDefaultSection(
  title: LocalizedText = { lt: 'Klausimai', en: 'Questions' },
): EditorSection {
  return {
    id: null,
    localKey: nextSectionKey(),
    title: emptyLocalizedText(title),
    intro: emptyLocalizedText(),
    next: { type: 'next', sectionKey: null },
    decidesByKey: null,
    branches: [],
    template: null,
    questions: [],
  };
}

export function defaultScalePoints(scales?: SurveyScaleOptions): AnswerOption[] {
  const firstPreset = scales?.scales[0]?.points;
  return firstPreset && firstPreset.length >= 2
    ? cloneOptions(firstPreset)
    : ['1', '2', '3', '4', '5'].map((code) => ({ code, label: emptyLocalizedText() }));
}

export function seedEmptyRows(): AnswerOption[] {
  const first = generateRowCode([]);
  return [
    { code: first, label: emptyLocalizedText() },
    { code: generateRowCode([first]), label: emptyLocalizedText() },
  ];
}

export function seedEmptyOptions(type: SurveyQuestionType): AnswerOption[] {
  const first = generateAnswerCode([], type);
  return [
    { code: first, label: emptyLocalizedText() },
    { code: generateAnswerCode([first], type), label: emptyLocalizedText() },
  ];
}

export function createEmptyQuestion(
  existingCodes: readonly string[],
  defaultType = SurveyQuestionType.ShortText,
): EditorQuestion {
  return {
    id: null,
    localKey: nextQuestionKey(),
    template: null,
    title: generateQuestionCode(existingCodes),
    type: defaultType,
    question: emptyLocalizedText(),
    help: emptyLocalizedText(),
    options: [],
    rows: [],
    has_other: false,
    number_min: null,
    number_max: null,
    is_integer: false,
    is_required: false,
    visible_if: null,
  };
}

/** Whether a question of the new type still offers the answers it had. */
export function keepsAnswers(
  previousType: SurveyQuestionType,
  nextType: SurveyQuestionType,
): boolean {
  return (
    previousType === nextType ||
    (CHOICE_TYPES.has(previousType) && CHOICE_TYPES.has(nextType)) ||
    (SCALE_TYPES.has(previousType) && SCALE_TYPES.has(nextType))
  );
}

/** Keeps compatible data across choice types or across Likert types; otherwise starts clean. */
export function convertQuestionType<T extends QuestionDraft>(
  draft: T,
  nextType: SurveyQuestionType,
  scales?: SurveyScaleOptions,
): void {
  const prevType = draft.type;
  if (prevType === nextType) {
    return;
  }
  draft.type = nextType;
  draft.number_min = null;
  draft.number_max = null;
  draft.is_integer = false;

  if (CHOICE_TYPES.has(nextType)) {
    draft.options =
      CHOICE_TYPES.has(prevType) && draft.options.length > 0
        ? normalizeAnswerCodesForType(draft.options, nextType)
        : seedEmptyOptions(nextType);
    draft.rows = [];
    if (!CHOICE_TYPES.has(prevType)) {
      draft.has_other = false;
    }
    return;
  }

  draft.has_other = false;
  if (SCALE_TYPES.has(nextType)) {
    draft.options =
      SCALE_TYPES.has(prevType) && draft.options.length >= 2
        ? cloneOptions(draft.options)
        : defaultScalePoints(scales);
    draft.rows =
      nextType === SurveyQuestionType.LikertMatrix
        ? draft.rows.length > 0
          ? cloneOptions(draft.rows)
          : seedEmptyRows()
        : [];
    return;
  }

  draft.options = [];
  draft.rows = [];
}
