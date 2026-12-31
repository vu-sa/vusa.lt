import { describe, expect, it } from 'vite-plus/test';

import { SurveyQuestionType } from '@/Types/enums';

import {
  emptyLocalizedText,
  errorsForQuestion,
  errorsForSection,
  firstErrorLocation,
  generateAnswerCode,
  generateQuestionCode,
  generateRowCode,
  hasAdvancedQuestionErrors,
  isReservedQuestionCode,
  LIST_OPTION_CODE_MAX,
  localeFromErrors,
  maxAnswerCodeLength,
  MULTI_OPTION_CODE_MAX,
  normalizeAnswerCodesForType,
  QUESTION_CODE_MAX,
  sanitizeCode,
  sectionHasRoutingErrors,
} from '../questionCodes';

describe('questionCodes', () => {
  it('sanitizes codes and detects LimeSurvey reserved question codes including Q+digits', () => {
    expect(sanitizeCode('123 K-1_a!', QUESTION_CODE_MAX, true)).toBe('K1a');
    expect(sanitizeCode('123_ab-c', LIST_OPTION_CODE_MAX, false)).toBe('123ab');
    expect(isReservedQuestionCode('Q1')).toBe(true);
    expect(isReservedQuestionCode('q42')).toBe(true);
    expect(isReservedQuestionCode('other')).toBe(true);
    expect(isReservedQuestionCode('submitdate')).toBe(true);
    expect(isReservedQuestionCode('K1')).toBe(false);
    expect(isReservedQuestionCode('Question')).toBe(false);
  });

  it('generates K-prefixed unique question codes and rejects reserved preferred codes', () => {
    expect(generateQuestionCode([])).toBe('K1');
    expect(generateQuestionCode(['K1', 'k2'])).toBe('K3');
    expect(generateQuestionCode(['K1', 'K3'])).toBe('K2');
    expect(generateQuestionCode([], 'Q1')).toBe('K1');
    expect(generateQuestionCode(['K1'], 'other')).toBe('K2');
    expect(generateQuestionCode([], 'Course_Rating!')).toBe('CourseRating');
    expect(generateQuestionCode(['CourseRating'], 'Course_Rating')).toBe('CourseRating2');
  });

  it('generates 5-char answer codes for every option type except multiple_choice and R-codes for rows', () => {
    expect(maxAnswerCodeLength(SurveyQuestionType.SingleChoice)).toBe(LIST_OPTION_CODE_MAX);
    expect(maxAnswerCodeLength(SurveyQuestionType.Dropdown)).toBe(LIST_OPTION_CODE_MAX);
    expect(maxAnswerCodeLength(SurveyQuestionType.Likert)).toBe(LIST_OPTION_CODE_MAX);
    expect(maxAnswerCodeLength(SurveyQuestionType.MultipleChoice)).toBe(MULTI_OPTION_CODE_MAX);

    expect(generateAnswerCode([], SurveyQuestionType.SingleChoice)).toBe('A1');
    expect(generateAnswerCode(['A1'], SurveyQuestionType.Dropdown, 'other')).toBe('A2');
    expect(generateAnswerCode([], SurveyQuestionType.Dropdown, 'VERY_LONG_OPTION')).toBe('VERYL');

    expect(generateRowCode([])).toBe('R1');
    expect(generateRowCode(['R1', 'r2'])).toBe('R3');
    expect(generateRowCode([], 'comment')).toBe('R1');
  });

  it('normalizes existing option codes when switching to a 5-char option type', () => {
    const normalized = normalizeAnswerCodesForType(
      [
        { code: 'OPTION_ALPHA', label: { lt: 'Pirmas', en: 'First' } },
        { code: 'OPTION_BETA', label: { lt: 'Antras', en: 'Second' } },
      ],
      SurveyQuestionType.Dropdown,
    );

    expect(normalized.map((option) => option.code)).toEqual(['OPTIO', 'OPTI2']);
  });

  it('scopes, locates and classifies section and question validation errors', () => {
    const errors = {
      'sections.1.title.en': 'English title required',
      'sections.1.next.key': 'Choose later section',
      'sections.0.questions.1.title': 'Duplicate code',
      'sections.0.questions.1.rows.0.code': 'Invalid row code',
      'sections.0.questions.1.options.0.code': 'Bad option code',
    };

    const sec1Errors = errorsForSection(errors, 1);
    expect(sec1Errors).toEqual({
      'title.en': 'English title required',
      'next.key': 'Choose later section',
    });
    expect(sectionHasRoutingErrors(sec1Errors)).toBe(true);
    expect(localeFromErrors(sec1Errors)).toBe('en');

    const qErrors = errorsForQuestion(errors, 0, 1);
    expect(hasAdvancedQuestionErrors(qErrors, false)).toBe(true);
    expect(hasAdvancedQuestionErrors({ 'options.0.code': 'err' }, true)).toBe(false);
    expect(hasAdvancedQuestionErrors({ 'rows.0.code': 'err' }, true)).toBe(true);

    expect(firstErrorLocation(errors)).toEqual({
      kind: 'question',
      sectionIndex: 0,
      questionIndex: 1,
      field: 'title',
      locale: null,
    });
    expect(firstErrorLocation({ 'sections.1.decides_by': 'Bad decider' })).toMatchObject({
      kind: 'section',
      sectionIndex: 1,
      isRouting: true,
    });
    expect(firstErrorLocation({ sections: 'Too many questions' })).toEqual({ kind: 'general' });
    expect(emptyLocalizedText({ lt: 'Labas' })).toEqual({ lt: 'Labas', en: '' });
  });
});
