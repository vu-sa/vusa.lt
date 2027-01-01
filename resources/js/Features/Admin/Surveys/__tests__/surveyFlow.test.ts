import { describe, expect, it } from 'vite-plus/test';

import { SurveyQuestionType } from '@/Types/enums';

import {
  answerChoicesForQuestion,
  canMoveQuestion,
  canMoveSection,
  dependentsOfOption,
  dependentsOfQuestion,
  dependentsOfSection,
  operatorLabel,
  operatorsForQuestion,
  reachableSectionKeys,
  summarizeDestination,
  summarizeVisibility,
  treeProblems,
} from '../surveyFlow';
import { toEditorSections } from '../surveyTree';
import { makeServerQuestion, makeServerSection, QUESTION_TYPE_MAP } from './testFixtures';

const LABELS: Record<string, string> = {
  'common.yes': 'Taip',
  'common.no': 'Ne',
  'analytics.kinds.other': 'Kita',
  'surveys.editor.untitled_section': 'Be pavadinimo',
  'surveys.flow.next_section': 'kita skiltis',
  'surveys.flow.survey_end': 'apklausos pabaiga',
  'surveys.flow.shown_when': 'Rodoma, kai :summary',
  'surveys.flow.join_all': ' ir ',
  'surveys.flow.join_any': ' arba ',
  'surveys.flow.operators.is': 'yra',
  'surveys.flow.operators.is_not': 'nėra',
  'surveys.flow.operators.eq': 'lygu',
  'surveys.flow.operators.neq': 'nelygu',
  'surveys.flow.operators.any_of': 'yra viena iš',
  'surveys.flow.operators.includes': 'pažymėta',
  'surveys.flow.operators.excludes': 'nepažymėta',
  'surveys.flow.operators.gte': 'ne mažiau kaip',
  'surveys.flow.operators.lte': 'ne daugiau kaip',
  'surveys.flow.operators.answered': 'atsakyta',
  'surveys.flow.operators.not_answered': 'neatsakyta',
  'surveys.flow.dep_question_rule': ':code rodoma, kai :rule',
  'surveys.flow.dep_section_decider': ':section skilties kelias priklauso nuo :code',
  'surveys.flow.dep_section_destination': ':section skiltis veda į šią skiltį',
  'surveys.flow.blocked_by_earlier': 'Rodoma pagal :code',
  'surveys.flow.blocked_by_later': ':code rodoma pagal šį klausimą',
  'surveys.flow.blocked_by_decider': ':section skilties kelias priklauso nuo šio klausimo',
  'surveys.flow.blocked_section_route': ':from skiltis veda į :to skiltį',
  'surveys.flow.blocked_section_rule': ':to skilties klausimas priklauso nuo :from skilties',
};

const t = (key: string, params?: Record<string, string>) => {
  let out = LABELS[key] ?? key;
  for (const [k, v] of Object.entries(params ?? {})) {
    out = out.replace(`:${k}`, v);
  }
  return out;
};

const choiceOptions = [
  { code: 'A1', label: { lt: 'Pirmas', en: 'First' } },
  { code: 'A2', label: { lt: 'Antras', en: 'Second' } },
  { code: 'A3', label: { lt: 'Trečias', en: 'Third' } },
];

describe('surveyFlow', () => {
  it('computes reachability matching PHP SurveyFlow cases: linear, branch/rejoin, end, exhaustive choice and exhaustive yes/no', () => {
    const linear = toEditorSections([
      makeServerSection({ id: 'first' }),
      makeServerSection({
        id: 'last',
        order: 1,
        questions: [makeServerQuestion({ id: 'q-2', title: 'K2' })],
      }),
    ]);
    expect(reachableSectionKeys(linear, QUESTION_TYPE_MAP)).toEqual(linear.map((s) => s.localKey));

    const branchAndRejoin = toEditorSections([
      makeServerSection({
        id: 'first',
        next: { type: 'section', section_id: 'last' },
        decides_by_question_id: 'k1',
        branches: [{ code: 'A1', to: { type: 'next', section_id: null } }],
        questions: [
          makeServerQuestion({
            id: 'k1',
            title: 'K1',
            type: SurveyQuestionType.SingleChoice,
            is_required: true,
            options: choiceOptions,
          }),
        ],
      }),
      makeServerSection({
        id: 'nested',
        order: 1,
        decides_by_question_id: 'k2',
        branches: [{ code: 'A1', to: { type: 'section', section_id: 'rejoin' } }],
        questions: [
          makeServerQuestion({
            id: 'k2',
            title: 'K2',
            type: SurveyQuestionType.SingleChoice,
            is_required: true,
            options: choiceOptions,
          }),
        ],
      }),
      makeServerSection({
        id: 'default',
        order: 2,
        questions: [makeServerQuestion({ id: 'k3', title: 'K3' })],
      }),
      makeServerSection({
        id: 'rejoin',
        order: 3,
        next: { type: 'section', section_id: 'last' },
        questions: [makeServerQuestion({ id: 'k4', title: 'K4' })],
      }),
      makeServerSection({
        id: 'unreachable',
        order: 4,
        questions: [makeServerQuestion({ id: 'k5', title: 'K5' })],
      }),
      makeServerSection({
        id: 'last',
        order: 5,
        questions: [makeServerQuestion({ id: 'k6', title: 'K6' })],
      }),
    ]);
    expect(reachableSectionKeys(branchAndRejoin, QUESTION_TYPE_MAP)).toEqual([
      branchAndRejoin[0]!.localKey,
      branchAndRejoin[1]!.localKey,
      branchAndRejoin[2]!.localKey,
      branchAndRejoin[3]!.localKey,
      branchAndRejoin[5]!.localKey,
    ]);
    expect(treeProblems(branchAndRejoin, QUESTION_TYPE_MAP).unreachableSectionKeys).toEqual([
      branchAndRejoin[4]!.localKey,
    ]);

    const endBranch = toEditorSections([
      makeServerSection({
        id: 'first',
        next: { type: 'end', section_id: null },
        questions: [makeServerQuestion({ id: 'k1', title: 'K1' })],
      }),
      makeServerSection({
        id: 'dead',
        order: 1,
        questions: [makeServerQuestion({ id: 'k2', title: 'K2' })],
      }),
    ]);
    expect(reachableSectionKeys(endBranch, QUESTION_TYPE_MAP)).toEqual([endBranch[0]!.localKey]);

    const exhaustiveYesNo = toEditorSections([
      makeServerSection({
        id: 'first',
        decides_by_question_id: 'k1',
        branches: [
          { code: 'Y', to: { type: 'section', section_id: 'last' } },
          { code: 'N', to: { type: 'end', section_id: null } },
        ],
        questions: [
          makeServerQuestion({
            id: 'k1',
            title: 'K1',
            type: SurveyQuestionType.YesNo,
            is_required: true,
          }),
        ],
      }),
      makeServerSection({
        id: 'skipped',
        order: 1,
        questions: [makeServerQuestion({ id: 'k2', title: 'K2' })],
      }),
      makeServerSection({
        id: 'last',
        order: 2,
        questions: [makeServerQuestion({ id: 'k3', title: 'K3' })],
      }),
    ]);
    expect(reachableSectionKeys(exhaustiveYesNo, QUESTION_TYPE_MAP)).toEqual([
      exhaustiveYesNo[0]!.localKey,
      exhaustiveYesNo[2]!.localKey,
    ]);
  });

  it('returns operators, word labels and answer choices per question type', () => {
    const yesNo = { type: SurveyQuestionType.YesNo, options: [], has_other: false };
    expect(operatorsForQuestion(yesNo, QUESTION_TYPE_MAP)).toEqual([
      'is',
      'is_not',
      'answered',
      'not_answered',
    ]);
    expect(answerChoicesForQuestion(yesNo, 'lt', QUESTION_TYPE_MAP, t)).toEqual([
      { code: 'Y', label: 'Taip' },
      { code: 'N', label: 'Ne' },
    ]);

    const singleOther = {
      type: SurveyQuestionType.SingleChoice,
      options: choiceOptions.slice(0, 1),
      has_other: true,
    };
    expect(
      answerChoicesForQuestion(singleOther, 'lt', QUESTION_TYPE_MAP, t).map((c) => c.code),
    ).toEqual(['A1', '-oth-']);

    const multiOther = {
      type: SurveyQuestionType.MultipleChoice,
      options: choiceOptions.slice(0, 1),
      has_other: true,
    };
    expect(
      answerChoicesForQuestion(multiOther, 'lt', QUESTION_TYPE_MAP, t).map((c) => c.code),
    ).toEqual(['A1', 'other']);

    expect(operatorLabel('is', SurveyQuestionType.SingleChoice, t)).toBe('yra');
    expect(operatorLabel('is', SurveyQuestionType.Number, t)).toBe('lygu');
    expect(operatorLabel('is_not', SurveyQuestionType.FivePoint, t)).toBe('nelygu');
    expect(operatorLabel('includes', SurveyQuestionType.MultipleChoice, t)).toBe('pažymėta');
  });

  it('summarizes visibility rules, destinations, dependents and move constraints', () => {
    const sections = toEditorSections([
      makeServerSection({
        id: 'sec-1',
        title: { lt: 'Pradžia', en: 'Start' },
        decides_by_question_id: 'q-1',
        branches: [{ code: 'Y', to: { type: 'section', section_id: 'sec-2' } }],
        questions: [
          makeServerQuestion({
            id: 'q-1',
            title: 'K1',
            type: SurveyQuestionType.YesNo,
            question: { lt: 'Ar dirbi?', en: '' },
            is_required: true,
          }),
          makeServerQuestion({
            id: 'q-2',
            title: 'K2',
            visible_if: {
              match: 'all',
              rules: [{ question_id: 'q-1', row: null, operator: 'is', value: 'Y' }],
            },
          }),
        ],
      }),
      makeServerSection({
        id: 'sec-2',
        title: { lt: 'Darbas', en: 'Work' },
        order: 1,
        questions: [makeServerQuestion({ id: 'q-3', title: 'K3' })],
      }),
    ]);

    const q1Key = sections[0]!.questions[0]!.localKey;
    const summary = summarizeVisibility(
      sections[0]!.questions[1]!.visible_if,
      sections,
      'lt',
      QUESTION_TYPE_MAP,
      t,
    );
    expect(summary).toBe('Rodoma, kai K1 „Ar dirbi?“ – Taip');
    expect(
      summarizeDestination(
        { type: 'section', sectionKey: sections[1]!.localKey },
        sections,
        'lt',
        t,
      ),
    ).toBe('2. Darbas');

    const qDeps = dependentsOfQuestion(sections, q1Key, 'lt', QUESTION_TYPE_MAP, t);
    expect(qDeps.map((d) => d.label)).toEqual([
      '1 skilties kelias priklauso nuo K1',
      'K2 rodoma, kai K1 „Ar dirbi?“ – Taip',
    ]);
    expect(dependentsOfOption(sections, q1Key, 'Y', 'lt', QUESTION_TYPE_MAP, t)).toHaveLength(2);
    expect(
      dependentsOfSection(sections, sections[1]!.localKey, 'lt', QUESTION_TYPE_MAP, t).map(
        (d) => d.label,
      ),
    ).toEqual(['1 skiltis veda į šią skiltį']);

    expect(canMoveQuestion(sections, 0, 1, -1, t)).toEqual({
      allowed: false,
      reason: 'Rodoma pagal K1',
    });
    expect(canMoveQuestion(sections, 0, 0, 1, t)).toEqual({
      allowed: false,
      reason: 'K2 rodoma pagal šį klausimą',
    });
    expect(canMoveSection(sections, 0, 1, t)).toEqual({
      allowed: false,
      reason: '1 skiltis veda į 2 skiltį',
    });
  });
});
