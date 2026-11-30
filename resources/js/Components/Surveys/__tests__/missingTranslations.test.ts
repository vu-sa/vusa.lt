import { describe, expect, it } from 'vitest';

import { SurveyQuestionType } from '@/Types/enums';

import { missingByQuestion, missingTexts } from '../missingTranslations';
import type { EditorQuestion } from '../types';

function question(overrides: Partial<EditorQuestion> = {}): EditorQuestion {
  return {
    localKey: 'q',
    survey_question_template_id: null,
    title: 'Q1',
    type: SurveyQuestionType.ShortText,
    group_name: { lt: 'Grupė', en: 'Group' },
    question: { lt: 'Klausimas', en: 'Question' },
    help: { lt: '', en: '' },
    is_required: false,
    options: [],
    ...overrides,
  };
}

describe('missingTranslations', () => {
  it('counts help only once the other language has it', () => {
    expect(missingTexts(question(), 'en', false)).toBe(0);
    expect(missingTexts(question({ help: { lt: 'Pagalba', en: ' ' } }), 'en', false)).toBe(1);
  });

  it('counts options only for types that use them', () => {
    const options = [{ code: 'A1', label: { lt: 'Taip', en: '' } }];

    expect(missingTexts(question({ options }), 'en', true)).toBe(1);
    expect(missingTexts(question({ options }), 'en', false)).toBe(0);
  });

  it('counts a shared group heading once, unless a neighbour translates it', () => {
    const untranslated = question({ group_name: { lt: 'Grupė', en: '' } });
    const none = () => false;

    expect(missingByQuestion([untranslated, untranslated], 'en', none)).toEqual([1, 0]);
    expect(missingByQuestion([untranslated, question()], 'en', none)).toEqual([0, 0]);
    expect(missingByQuestion([untranslated, question({ group_name: { lt: 'Kita', en: 'Other' } }), untranslated], 'en', none)).toEqual([1, 0, 1]);
  });
});
