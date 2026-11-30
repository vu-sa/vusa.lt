import { SurveyQuestionType } from '@/Types/enums';

import type { AnswerOption, LocalizedText } from './types';

export const QUESTION_CODE_MAX = 20;
export const LIST_OPTION_CODE_MAX = 5;
export const MULTI_OPTION_CODE_MAX = 20;

export function maxAnswerCodeLength(questionType: SurveyQuestionType | string): number {
  return questionType === SurveyQuestionType.SingleChoice ? LIST_OPTION_CODE_MAX : MULTI_OPTION_CODE_MAX;
}

export function sanitizeCode(raw: string, maxLength: number, requireLeadingLetter = false): string {
  let cleaned = raw.replace(/[^A-Za-z0-9]/g, '');
  if (requireLeadingLetter) {
    cleaned = cleaned.replace(/^[0-9]+/, '');
  }
  return cleaned.slice(0, maxLength);
}

export function generateQuestionCode(existingCodes: readonly string[], preferred?: string): string {
  const used = new Set(existingCodes.map(code => code.trim().toLowerCase()).filter(Boolean));

  if (preferred) {
    const base = sanitizeCode(preferred, QUESTION_CODE_MAX, true);
    if (base) {
      if (!used.has(base.toLowerCase())) {
        return base;
      }
      for (let suffix = 2; suffix < 10000; suffix += 1) {
        const suffixText = String(suffix);
        const candidate = `${base.slice(0, QUESTION_CODE_MAX - suffixText.length)}${suffixText}`;
        if (!used.has(candidate.toLowerCase())) {
          return candidate;
        }
      }
    }
  }

  for (let index = 1; index < 10000; index += 1) {
    const candidate = `Q${index}`;
    if (!used.has(candidate.toLowerCase())) {
      return candidate;
    }
  }

  return `Q${Date.now() % 100000}`;
}

export function generateAnswerCode(
  existingCodes: readonly string[],
  questionType: SurveyQuestionType | string,
  preferred?: string,
): string {
  const maxLength = maxAnswerCodeLength(questionType);
  const used = new Set(existingCodes.map(code => code.trim().toLowerCase()).filter(Boolean));

  if (preferred) {
    const base = sanitizeCode(preferred, maxLength, false);
    if (base) {
      if (!used.has(base.toLowerCase())) {
        return base;
      }
      for (let suffix = 2; suffix < 10000; suffix += 1) {
        const suffixText = String(suffix);
        const trimmed = base.slice(0, Math.max(1, maxLength - suffixText.length));
        const candidate = `${trimmed}${suffixText}`.slice(0, maxLength);
        if (!used.has(candidate.toLowerCase())) {
          return candidate;
        }
      }
    }
  }

  for (let index = 1; index < 10000; index += 1) {
    const candidate = `A${index}`.slice(0, maxLength);
    if (!used.has(candidate.toLowerCase())) {
      return candidate;
    }
  }

  return `A${Date.now() % 1000}`.slice(0, maxLength);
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

export function extractQuestionErrorIndices(errors: Record<string, string>): number[] {
  const indices = new Set<number>();

  for (const key of Object.keys(errors)) {
    const match = /^questions\.(\d+)\./.exec(key);
    if (match) {
      indices.add(Number(match[1]));
    }
  }

  return [...indices].sort((a, b) => a - b);
}

export function errorsForQuestion(errors: Record<string, string>, index: number): Record<string, string> {
  const prefix = `questions.${index}.`;
  const scoped: Record<string, string> = {};

  for (const [key, message] of Object.entries(errors)) {
    if (key.startsWith(prefix)) {
      scoped[key.slice(prefix.length)] = message;
    }
  }

  return scoped;
}

export function localeFromQuestionErrors(errors: Record<string, string>): 'lt' | 'en' | null {
  const keys = Object.keys(errors);
  if (keys.some(key => key.endsWith('.lt'))) {
    return 'lt';
  }
  if (keys.some(key => key.endsWith('.en'))) {
    return 'en';
  }
  return null;
}

export function hasAdvancedQuestionErrors(errors: Record<string, string>): boolean {
  return Object.keys(errors).some(key =>
    key === 'title'
    || key === 'group_name'
    || key.startsWith('group_name.')
    || /^options\.\d+\.code$/.test(key),
  );
}
