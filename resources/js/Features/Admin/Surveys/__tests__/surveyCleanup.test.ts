import { describe, expect, it } from 'vite-plus/test';

import { SurveyQuestionType } from '@/Types/enums';

import { codesByQuestion, followRenamedCodes } from '../surveyCleanup';
import { planChangeType, planRemoveOption, planReplaceScale } from '../surveyConfirmActions';
import { toEditorSections } from '../surveyTree';
import {
  makeServerQuestion,
  makeServerSection,
  QUESTION_TYPE_MAP,
  TEST_SCALES,
} from './testFixtures';

function sectionsWithRule() {
  return toEditorSections([
    makeServerSection({
      id: 'sec-1',
      decides_by_question_id: 'q-1',
      branches: [{ code: 'A1', to: { type: 'end', section_id: null } }],
      questions: [
        makeServerQuestion({
          id: 'q-1',
          title: 'K1',
          type: SurveyQuestionType.SingleChoice,
          options: [
            { code: 'A1', label: { lt: 'a', en: '' } },
            { code: 'A2', label: { lt: 'b', en: '' } },
          ],
        }),
        makeServerQuestion({
          id: 'q-2',
          title: 'K2',
          visible_if: {
            match: 'all',
            rules: [{ question_id: 'q-1', row: null, operator: 'any_of', value: ['A1', 'A2'] }],
          },
        }),
      ],
    }),
  ]);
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

describe('scale changes', () => {
  function scaleSections() {
    return toEditorSections([
      makeServerSection({
        id: 'sec-1',
        questions: [
          makeServerQuestion({
            id: 'q-1',
            title: 'K1',
            type: SurveyQuestionType.Likert,
            options: ['1', '2', '3', 'NA'].map((code) => ({
              code,
              label: { lt: `t${code}`, en: '' },
            })),
          }),
          makeServerQuestion({
            id: 'q-2',
            title: 'K2',
            visible_if: {
              match: 'any',
              rules: [
                { question_id: 'q-1', row: null, operator: 'is', value: '3' },
                { question_id: 'q-1', row: null, operator: 'any_of', value: ['2', '3', 'NA'] },
                { question_id: 'q-1', row: null, operator: 'answered', value: null },
              ],
            },
          }),
        ],
      }),
    ]);
  }

  const context = (sections: ReturnType<typeof scaleSections>) => ({
    sections,
    locale: 'lt' as const,
    typeMap: QUESTION_TYPE_MAP,
    scales: TEST_SCALES,
    t: (key: string) => key,
  });

  it('moves rules on later points down when a point is removed', () => {
    const sections = scaleSections();
    const question = sections[0]!.questions[0]!;
    planRemoveOption(context(sections), 0, 0, 1, () => question.options.splice(1, 1))!.run();

    expect(sections[0]!.questions[1]!.visible_if!.rules.map((rule) => rule.value)).toEqual([
      '2',
      ['2', 'NA'],
      null,
    ]);
  });

  it('asks before replacing a scale that rules depend on, and keeps only answered rules', () => {
    const sections = scaleSections();
    const plan = planReplaceScale(context(sections), 0, 0, () => {});

    expect(plan).not.toBeNull();
    plan!.run();
    expect(sections[0]!.questions[1]!.visible_if!.rules.map((rule) => rule.operator)).toEqual([
      'answered',
    ]);
  });

  it('drops rules when a type change replaces the answers even if a code survives', () => {
    const sections = scaleSections();
    const plan = planChangeType(context(sections), 0, 0, SurveyQuestionType.FivePoint);

    expect(plan).not.toBeNull();
    plan!.run();
    expect(sections[0]!.questions[1]!.visible_if!.rules.map((rule) => rule.operator)).toEqual([
      'answered',
    ]);
  });
});
