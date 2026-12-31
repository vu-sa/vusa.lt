import { SurveyQuestionType } from '@/Types/enums';

import type { AnswerOption, LocalizedText, SurveyLocale } from './types';

export const QUESTION_CODE_MAX = 20;
export const LIST_OPTION_CODE_MAX = 5;
export const MULTI_OPTION_CODE_MAX = 20;
export const ROW_CODE_MAX = 20;

export const OTHER_ANSWER_CODE = '-oth-';
export const OTHER_BOX_CODE = 'other';
export const NO_OPINION_CODE = 'NA';

const RESERVED_QUESTION_CODES = new Set([
  'id',
  'token',
  'submitdate',
  'lastpage',
  'startlanguage',
  'seed',
  'startdate',
  'datestamp',
  'ipaddr',
  'refurl',
  'quota_exit',
  'other',
  'time',
  'comment',
]);

const RESERVED_OPTION_CODES = new Set(['other', 'otherchecked', 'time', 'comment']);

export function isReservedQuestionCode(code: string): boolean {
  const lower = code.trim().toLowerCase();
  return /^q[0-9]/.test(lower) || RESERVED_QUESTION_CODES.has(lower);
}

export function isReservedOptionCode(code: string): boolean {
  return RESERVED_OPTION_CODES.has(code.trim().toLowerCase());
}

export function maxAnswerCodeLength(questionType: SurveyQuestionType | string): number {
  return questionType === SurveyQuestionType.MultipleChoice
    ? MULTI_OPTION_CODE_MAX
    : LIST_OPTION_CODE_MAX;
}

export function sanitizeCode(raw: string, maxLength: number, requireLeadingLetter = false): string {
  let cleaned = raw.replace(/[^A-Za-z0-9]/g, '');
  if (requireLeadingLetter) {
    cleaned = cleaned.replace(/^[0-9]+/, '');
  }
  return cleaned.slice(0, maxLength);
}

export function generateQuestionCode(existingCodes: readonly string[], preferred?: string): string {
  const used = new Set(existingCodes.map((code) => code.trim().toLowerCase()).filter(Boolean));
  const isAvailable = (candidate: string) =>
    Boolean(candidate) && !used.has(candidate.toLowerCase()) && !isReservedQuestionCode(candidate);

  if (preferred) {
    const base = sanitizeCode(preferred, QUESTION_CODE_MAX, true);
    if (base && !isReservedQuestionCode(base)) {
      if (isAvailable(base)) {
        return base;
      }
      for (let suffix = 2; suffix < 10000; suffix += 1) {
        const suffixText = String(suffix);
        const candidate = `${base.slice(0, QUESTION_CODE_MAX - suffixText.length)}${suffixText}`;
        if (isAvailable(candidate)) {
          return candidate;
        }
      }
    }
  }

  for (let index = 1; index < 10000; index += 1) {
    const candidate = `K${index}`;
    if (isAvailable(candidate)) {
      return candidate;
    }
  }

  return `K${Date.now() % 100000}`;
}

function generateLabelledCode(
  existingCodes: readonly string[],
  prefix: 'A' | 'R',
  maxLength: number,
  preferred?: string,
): string {
  const used = new Set(existingCodes.map((code) => code.trim().toLowerCase()).filter(Boolean));
  const isAvailable = (candidate: string) =>
    Boolean(candidate) && !used.has(candidate.toLowerCase()) && !isReservedOptionCode(candidate);

  if (preferred) {
    const base = sanitizeCode(preferred, maxLength, false);
    if (base && !isReservedOptionCode(base)) {
      if (isAvailable(base)) {
        return base;
      }
      for (let suffix = 2; suffix < 10000; suffix += 1) {
        const suffixText = String(suffix);
        const trimmed = base.slice(0, Math.max(1, maxLength - suffixText.length));
        const candidate = `${trimmed}${suffixText}`.slice(0, maxLength);
        if (isAvailable(candidate)) {
          return candidate;
        }
      }
    }
  }

  for (let index = 1; index < 10000; index += 1) {
    const candidate = `${prefix}${index}`.slice(0, maxLength);
    if (isAvailable(candidate)) {
      return candidate;
    }
  }

  return `${prefix}${Date.now() % 1000}`.slice(0, maxLength);
}

export function generateAnswerCode(
  existingCodes: readonly string[],
  questionType: SurveyQuestionType | string,
  preferred?: string,
): string {
  return generateLabelledCode(existingCodes, 'A', maxAnswerCodeLength(questionType), preferred);
}

export function generateRowCode(existingCodes: readonly string[], preferred?: string): string {
  return generateLabelledCode(existingCodes, 'R', ROW_CODE_MAX, preferred);
}

export function normalizeAnswerCodesForType(
  options: readonly AnswerOption[],
  questionType: SurveyQuestionType | string,
): AnswerOption[] {
  const used: string[] = [];

  return options.map((option) => {
    const code = generateAnswerCode(used, questionType, option.code);
    used.push(code);
    return {
      code,
      label: { lt: option.label.lt ?? '', en: option.label.en ?? '' },
    };
  });
}

export function emptyLocalizedText(source?: Partial<LocalizedText> | null): LocalizedText {
  return {
    lt: source?.lt ?? '',
    en: source?.en ?? '',
  };
}

export function errorsForSection(
  errors: Record<string, string>,
  sectionIndex: number,
): Record<string, string> {
  const prefix = `sections.${sectionIndex}.`;
  const scoped: Record<string, string> = {};

  for (const [key, message] of Object.entries(errors)) {
    if (!key.startsWith(prefix)) {
      continue;
    }
    const rest = key.slice(prefix.length);
    if (!/^questions\.\d+\./.test(rest)) {
      scoped[rest] = message;
    }
  }

  return scoped;
}

export function errorsForQuestion(
  errors: Record<string, string>,
  sectionIndex: number,
  questionIndex: number,
): Record<string, string> {
  const prefix = `sections.${sectionIndex}.questions.${questionIndex}.`;
  const scoped: Record<string, string> = {};

  for (const [key, message] of Object.entries(errors)) {
    if (key.startsWith(prefix)) {
      scoped[key.slice(prefix.length)] = message;
    }
  }

  return scoped;
}

export function errorsForSettings(errors: Record<string, string>): Record<string, string> {
  const prefix = 'settings.';
  const scoped: Record<string, string> = {};

  for (const [key, message] of Object.entries(errors)) {
    if (key.startsWith(prefix)) {
      scoped[key.slice(prefix.length)] = message;
    }
  }

  return scoped;
}

export function sectionHasRoutingErrors(sectionErrors: Record<string, string>): boolean {
  return Object.keys(sectionErrors).some(
    (key) =>
      key === 'next' ||
      key.startsWith('next.') ||
      key === 'decides_by' ||
      key === 'branches' ||
      key.startsWith('branches.'),
  );
}

export function localeFromErrors(errors: Record<string, string>): SurveyLocale | null {
  const keys = Object.keys(errors);
  if (keys.some((key) => key.endsWith('.lt'))) {
    return 'lt';
  }
  if (keys.some((key) => key.endsWith('.en'))) {
    return 'en';
  }
  return null;
}

export function hasAdvancedQuestionErrors(
  errors: Record<string, string>,
  hasScale = false,
): boolean {
  return Object.keys(errors).some(
    (key) =>
      key === 'title' ||
      (!hasScale && /^options\.\d+\.code$/.test(key)) ||
      /^rows\.\d+\.code$/.test(key),
  );
}

export type ErrorLocation =
  | { kind: 'revision' }
  | { kind: 'general' }
  | { kind: 'settings'; field: string; locale: SurveyLocale | null }
  | {
      kind: 'section';
      sectionIndex: number;
      field: string;
      locale: SurveyLocale | null;
      isRouting: boolean;
    }
  | {
      kind: 'question';
      sectionIndex: number;
      questionIndex: number;
      field: string;
      locale: SurveyLocale | null;
    };

export function firstErrorLocation(errors: Record<string, string>): ErrorLocation | null {
  if (errors.revision) {
    return { kind: 'revision' };
  }

  const settingsErrors = errorsForSettings(errors);
  const firstSettingsField = Object.keys(settingsErrors)[0];
  if (firstSettingsField) {
    return {
      kind: 'settings',
      field: firstSettingsField,
      locale: localeFromErrors(settingsErrors),
    };
  }

  let bestSection: { sectionIndex: number; field: string } | null = null;
  let bestQuestion: { sectionIndex: number; questionIndex: number; field: string } | null = null;

  for (const key of Object.keys(errors)) {
    const qMatch = /^sections\.(\d+)\.questions\.(\d+)\.(.+)$/.exec(key);
    if (qMatch) {
      const sectionIndex = Number(qMatch[1]);
      const questionIndex = Number(qMatch[2]);
      if (
        !bestQuestion ||
        sectionIndex < bestQuestion.sectionIndex ||
        (sectionIndex === bestQuestion.sectionIndex && questionIndex < bestQuestion.questionIndex)
      ) {
        bestQuestion = { sectionIndex, questionIndex, field: qMatch[3]! };
      }
      continue;
    }

    const sMatch = /^sections\.(\d+)\.(.+)$/.exec(key);
    if (sMatch) {
      const sectionIndex = Number(sMatch[1]);
      if (!bestSection || sectionIndex < bestSection.sectionIndex) {
        bestSection = { sectionIndex, field: sMatch[2]! };
      }
    }
  }

  if (bestSection && (!bestQuestion || bestSection.sectionIndex <= bestQuestion.sectionIndex)) {
    const scoped = errorsForSection(errors, bestSection.sectionIndex);
    return {
      kind: 'section',
      sectionIndex: bestSection.sectionIndex,
      field: bestSection.field,
      locale: localeFromErrors(scoped),
      isRouting: sectionHasRoutingErrors(scoped),
    };
  }

  if (bestQuestion) {
    const scoped = errorsForQuestion(errors, bestQuestion.sectionIndex, bestQuestion.questionIndex);
    return {
      kind: 'question',
      sectionIndex: bestQuestion.sectionIndex,
      questionIndex: bestQuestion.questionIndex,
      field: bestQuestion.field,
      locale: localeFromErrors(scoped),
    };
  }

  return errors.sections ? { kind: 'general' } : null;
}
