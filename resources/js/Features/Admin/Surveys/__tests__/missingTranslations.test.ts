import { describe, expect, it } from 'vite-plus/test';

import { SurveyQuestionType } from '@/Types/enums';

import {
  missingByTree,
  missingQuestionTexts,
  missingSectionOwnTexts,
  missingSettingsTexts,
} from '../missingTranslations';
import { createDefaultSection, createEmptyQuestion } from '../surveyTree';
import { QUESTION_TYPE_MAP } from './testFixtures';

const typeInfoFor = (type: string) => ({
  hasOptions: QUESTION_TYPE_MAP[type]?.hasOptions ?? false,
  hasRows: QUESTION_TYPE_MAP[type]?.hasRows ?? false,
});

describe('missingTranslations', () => {
  it('counts question text, help when other language has it, option labels, scale points and matrix rows', () => {
    const base = createEmptyQuestion([], SurveyQuestionType.ShortText);
    base.question = { lt: 'Klausimas', en: 'Question' };
    expect(missingQuestionTexts(base, 'en', { hasOptions: false, hasRows: false })).toBe(0);

    base.help = { lt: 'Pagalba', en: '' };
    expect(missingQuestionTexts(base, 'en', { hasOptions: false, hasRows: false })).toBe(1);

    const matrix = createEmptyQuestion([], SurveyQuestionType.LikertMatrix);
    matrix.question = { lt: 'Įvertink', en: '' };
    matrix.options = [
      { code: '1', label: { lt: 'Blogai', en: 'Bad' } },
      { code: '2', label: { lt: 'Gerai', en: '' } },
    ];
    matrix.rows = [
      { code: 'R1', label: { lt: 'Paskaitos', en: '' } },
      { code: 'R2', label: { lt: 'Seminarai', en: '' } },
    ];
    expect(missingQuestionTexts(matrix, 'en', { hasOptions: true, hasRows: true })).toBe(4);
    expect(missingQuestionTexts(matrix, 'lt', { hasOptions: true, hasRows: true })).toBe(0);
  });

  it('counts section title once per section, section intro when other language has it, and totals everything', () => {
    const sec1 = createDefaultSection({ lt: 'Pirma', en: '' });
    sec1.intro = { lt: 'Įvadas', en: '' };
    const q1 = createEmptyQuestion([], SurveyQuestionType.SingleChoice);
    q1.question = { lt: 'Ar dirbi?', en: 'Do you work?' };
    q1.options = [
      { code: 'A1', label: { lt: 'Taip', en: 'Yes' } },
      { code: 'A2', label: { lt: 'Ne', en: '' } },
    ];
    sec1.questions = [q1];

    const sec2 = createDefaultSection({ lt: 'Antra', en: 'Second' });
    const q2 = createEmptyQuestion(['K1'], SurveyQuestionType.ShortText);
    q2.question = { lt: 'Komentaras', en: '' };
    sec2.questions = [q2];

    expect(missingSectionOwnTexts(sec1, 'en')).toBe(2);
    expect(missingSectionOwnTexts(sec1, 'lt')).toBe(0);

    const enCounts = missingByTree([sec1, sec2], 'en', typeInfoFor);
    expect(enCounts.bySection).toEqual([2, 0]);
    expect(enCounts.byQuestion).toEqual([[1], [1]]);
    expect(enCounts.total).toBe(4);
  });

  it('counts missing survey template settings translations when the other language has text', () => {
    const settings = {
      description: { lt: 'Aprašymas', en: '' },
      welcome_text: { lt: '', en: 'Welcome' },
      is_anonymous: true,
    };

    expect(missingSettingsTexts(settings, 'en')).toBe(1);
    expect(missingSettingsTexts(settings, 'lt')).toBe(1);
    expect(missingSettingsTexts(null, 'lt')).toBe(0);
  });
});
