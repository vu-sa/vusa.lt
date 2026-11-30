import { describe, expect, it } from 'vitest';

import { SurveyQuestionType } from '@/Types/enums';

import {
  emptyLocalizedText,
  errorsForQuestion,
  extractQuestionErrorIndices,
  generateAnswerCode,
  generateQuestionCode,
  hasAdvancedQuestionErrors,
  LIST_OPTION_CODE_MAX,
  localeFromQuestionErrors,
  maxAnswerCodeLength,
  MULTI_OPTION_CODE_MAX,
  normalizeAnswerCodesForType,
  QUESTION_CODE_MAX,
  sanitizeCode,
} from '../questionCodes';

describe('questionCodes', () => {
  it('sanitizes codes to letters and digits and enforces leading letter when required', () => {
    expect(sanitizeCode('123 Q-1_a!', QUESTION_CODE_MAX, true)).toBe('Q1a');
    expect(sanitizeCode('123_ab-c', LIST_OPTION_CODE_MAX, false)).toBe('123ab');
    expect(sanitizeCode('A'.repeat(40), QUESTION_CODE_MAX, true)).toHaveLength(QUESTION_CODE_MAX);
  });

  it('generates sequential unique question codes ignoring case', () => {
    expect(generateQuestionCode([])).toBe('Q1');
    expect(generateQuestionCode(['Q1', 'q2'])).toBe('Q3');
    expect(generateQuestionCode(['Q1', 'Q3'])).toBe('Q2');
  });

  it('uses and deduplicates preferred question codes within max length', () => {
    expect(generateQuestionCode([], 'Course_Rating!')).toBe('CourseRating');
    expect(generateQuestionCode(['CourseRating'], 'Course_Rating')).toBe('CourseRating2');
    expect(generateQuestionCode(['courserating', 'CourseRating2'], 'CourseRating')).toBe('CourseRating3');

    const longCode = 'A'.repeat(QUESTION_CODE_MAX);
    const deduped = generateQuestionCode([longCode], longCode);
    expect(deduped).toHaveLength(QUESTION_CODE_MAX);
    expect(deduped.endsWith('2')).toBe(true);
  });

  it('generates answer codes respecting type-specific length limits', () => {
    expect(maxAnswerCodeLength(SurveyQuestionType.SingleChoice)).toBe(LIST_OPTION_CODE_MAX);
    expect(maxAnswerCodeLength(SurveyQuestionType.MultipleChoice)).toBe(MULTI_OPTION_CODE_MAX);

    expect(generateAnswerCode([], SurveyQuestionType.SingleChoice)).toBe('A1');
    expect(generateAnswerCode(['A1', 'a2'], SurveyQuestionType.SingleChoice)).toBe('A3');

    const truncated = generateAnswerCode([], SurveyQuestionType.SingleChoice, 'VERY_LONG_OPTION');
    expect(truncated).toBe('VERYL');
    expect(truncated).toHaveLength(LIST_OPTION_CODE_MAX);

    const collision = generateAnswerCode(['VERYL'], SurveyQuestionType.SingleChoice, 'VERY_LONG_OPTION');
    expect(collision).toBe('VERY2');
    expect(collision).toHaveLength(LIST_OPTION_CODE_MAX);
  });

  it('normalizes existing option codes when switching to single-choice List', () => {
    const normalized = normalizeAnswerCodesForType(
      [
        { code: 'OPTION_ALPHA', label: { lt: 'Pirmas', en: 'First' } },
        { code: 'OPTION_BETA', label: { lt: 'Antras', en: 'Second' } },
        { code: 'OPTION_GAMMA', label: { lt: 'Trečias', en: 'Third' } },
      ],
      SurveyQuestionType.SingleChoice,
    );

    const codes = normalized.map(option => option.code);
    expect(codes).toEqual(['OPTIO', 'OPTI2', 'OPTI3']);
    expect(new Set(codes.map(code => code.toLowerCase())).size).toBe(3);
    expect(codes.every(code => code.length <= LIST_OPTION_CODE_MAX)).toBe(true);
  });

  it('extracts, scopes and classifies server validation errors', () => {
    const errors = {
      'questions.2.question.en': 'Required',
      'questions.0.title': 'Duplicate',
      'questions.0.options.1.code': 'Too long',
      'questions': 'General error',
    };

    expect(extractQuestionErrorIndices(errors)).toEqual([0, 2]);
    expect(errorsForQuestion(errors, 0)).toEqual({
      'title': 'Duplicate',
      'options.1.code': 'Too long',
    });
    expect(localeFromQuestionErrors(errorsForQuestion(errors, 2))).toBe('en');
    expect(localeFromQuestionErrors(errorsForQuestion(errors, 0))).toBeNull();
    expect(hasAdvancedQuestionErrors(errorsForQuestion(errors, 0))).toBe(true);
    expect(hasAdvancedQuestionErrors(errorsForQuestion(errors, 2))).toBe(false);
    expect(emptyLocalizedText({ lt: 'Labas' })).toEqual({ lt: 'Labas', en: '' });
  });
});
