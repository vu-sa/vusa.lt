import { describe, expect, it } from 'vitest';

import { SurveyQuestionType } from '@/Types/enums';

import { codesByQuestion, followRenamedCodes } from '../surveyCleanup';
import { toEditorSections } from '../surveyTree';

import { makeServerQuestion, makeServerSection } from './testFixtures';

function sectionsWithRule() {
  return toEditorSections([makeServerSection({
    id: 'sec-1',
    decides_by_question_id: 'q-1',
    branches: [{ code: 'A1', to: { type: 'end', section_id: null } }],
    questions: [
      makeServerQuestion({
        id: 'q-1',
        title: 'K1',
        type: SurveyQuestionType.SingleChoice,
        options: [{ code: 'A1', label: { lt: 'a', en: '' } }, { code: 'A2', label: { lt: 'b', en: '' } }],
      }),
      makeServerQuestion({
        id: 'q-2',
        title: 'K2',
        visible_if: { match: 'all', rules: [{ question_id: 'q-1', row: null, operator: 'any_of', value: ['A1', 'A2'] }] },
      }),
    ],
  })]);
}

describe('followRenamedCodes', () => {
  it('moves rules and branches along with a retyped answer code', () => {
    const sections = sectionsWithRule();
    const before = codesByQuestion(sections);
    sections[0]!.questions[0]!.options[0]!.code = 'TAIP';
    followRenamedCodes(sections, before, codesByQuestion(sections));

    expect(sections[0]!.branches[0]!.code).toBe('TAIP');
    expect(sections[0]!.questions[1]!.visible_if!.rules[0]!.value).toEqual(['TAIP', 'A2']);
  });

  it('leaves rules alone when the new code already belongs to another answer', () => {
    const sections = sectionsWithRule();
    const before = codesByQuestion(sections);
    sections[0]!.questions[0]!.options[0]!.code = 'A2';
    followRenamedCodes(sections, before, codesByQuestion(sections));

    expect(sections[0]!.branches[0]!.code).toBe('A1');
  });
});
