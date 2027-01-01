import { describe, expect, it } from 'vite-plus/test';

import { SurveyQuestionType } from '@/Types/enums';

import { collectTemplateMeta } from '../surveyEditorDraft';
import {
  adoptServerIds,
  buildSavedKeyLayout,
  convertQuestionType,
  createDefaultSection,
  createEmptyQuestion,
  fromSerializedSections,
  moveQuestionStep,
  moveSectionStep,
  positionalSnapshot,
  serializeSections,
  toEditorSections,
} from '../surveyTree';
import {
  makeServerQuestion,
  makeServerSection,
  QUESTION_TYPE_MAP,
  TEST_SCALES,
} from './testFixtures';

describe('surveyTree', () => {
  it('round-trips server sections to editor state and serializes payload with key only on section destinations', () => {
    const serverSections = [
      makeServerSection({
        id: 'sec-1',
        title: { lt: 'Pradžia', en: 'Start' },
        next: { type: 'next', section_id: null },
        decides_by_question_id: 'q-1',
        branches: [
          { code: 'Y', to: { type: 'section', section_id: 'sec-2' } },
          { code: 'N', to: { type: 'end', section_id: null } },
        ],
        questions: [
          makeServerQuestion({
            id: 'q-1',
            title: 'K1',
            type: SurveyQuestionType.YesNo,
            is_required: true,
          }),
        ],
      }),
      makeServerSection({
        id: 'sec-2',
        title: { lt: 'Detalės', en: 'Details' },
        order: 1,
        next: { type: 'end', section_id: null },
        questions: [
          makeServerQuestion({
            id: 'q-2',
            title: 'K2',
            type: SurveyQuestionType.Number,
            number_min: 1,
            number_max: 10,
            is_integer: true,
            visible_if: {
              match: 'all',
              rules: [{ question_id: 'q-1', row: null, operator: 'is', value: 'Y' }],
            },
          }),
        ],
      }),
    ];

    const editor = toEditorSections(serverSections);
    expect(editor[0]?.decidesByKey).toBe(editor[0]?.questions[0]?.localKey);
    expect(editor[0]?.branches[0]?.to).toEqual({
      type: 'section',
      sectionKey: editor[1]?.localKey,
    });
    expect(editor[1]?.questions[0]?.visible_if?.rules[0]?.questionKey).toBe(
      editor[0]?.questions[0]?.localKey,
    );

    const payload = serializeSections(editor, QUESTION_TYPE_MAP);
    expect(payload[0]?.next).toEqual({ type: 'next' });
    expect('key' in payload[0]!.next).toBe(false);
    expect(payload[0]?.branches[0]?.to).toEqual({ type: 'section', key: editor[1]?.localKey });
    expect(payload[0]?.branches[1]?.to).toEqual({ type: 'end' });
    expect('key' in payload[0]!.branches[1]!.to).toBe(false);
    expect(payload[1]?.questions[0]?.visible_if).toEqual({
      match: 'all',
      rules: [
        { question: editor[0]?.questions[0]?.localKey, row: null, operator: 'is', value: 'Y' },
      ],
    });
  });

  it('sends template links as {version_id, key} and preserves them through edits, moves and draft restore', () => {
    const linkSec = {
      version_id: 'ver-sec-1',
      key: 'src-sec',
      name: 'Skilties šablonas',
      number: 3,
    };
    const linkQ = { version_id: 'ver-q-1', key: 'src-q', name: 'Klausimo šablonas', number: 2 };

    const editor = toEditorSections([
      makeServerSection({
        id: 'sec-1',
        template: linkSec,
        questions: [
          makeServerQuestion({ id: 'q-1', title: 'K1', template: linkQ }),
          makeServerQuestion({ id: 'q-2', title: 'K2', template: null }),
        ],
      }),
      makeServerSection({
        id: 'sec-2',
        order: 1,
        questions: [],
      }),
    ]);

    editor[0]!.questions[0]!.question.lt = 'Pakeistas tekstas';
    moveQuestionStep(editor, 0, 0, 1);
    moveSectionStep(editor, 0, 1);

    const serialized = serializeSections(editor, QUESTION_TYPE_MAP);
    expect(serialized[1]?.template).toEqual({ version_id: 'ver-sec-1', key: 'src-sec' });
    expect(serialized[1]?.questions[1]?.template).toEqual({ version_id: 'ver-q-1', key: 'src-q' });
    expect('name' in (serialized[1]!.template ?? {})).toBe(false);

    const meta = collectTemplateMeta(editor);
    const restored = fromSerializedSections(serialized, meta);
    expect(restored[1]?.template).toEqual(linkSec);
    expect(restored[1]?.questions[1]?.template).toEqual(linkQ);
    expect(restored[1]?.questions[1]?.question.lt).toBe('Pakeistas tekstas');
  });

  it('produces identical positional snapshots regardless of server ids or local keys', () => {
    const first = toEditorSections([
      makeServerSection({
        id: 'sec-a',
        decides_by_question_id: 'q-a',
        branches: [{ code: 'Y', to: { type: 'section', section_id: 'sec-b' } }],
        questions: [
          makeServerQuestion({ id: 'q-a', type: SurveyQuestionType.YesNo, is_required: true }),
        ],
      }),
      makeServerSection({
        id: 'sec-b',
        order: 1,
        questions: [
          makeServerQuestion({
            id: 'q-b',
            title: 'K2',
            visible_if: {
              match: 'all',
              rules: [{ question_id: 'q-a', row: null, operator: 'is', value: 'Y' }],
            },
          }),
        ],
      }),
    ]);

    const second = toEditorSections([
      makeServerSection({
        id: 'sec-999',
        decides_by_question_id: 'q-999',
        branches: [{ code: 'Y', to: { type: 'section', section_id: 'sec-888' } }],
        questions: [
          makeServerQuestion({ id: 'q-999', type: SurveyQuestionType.YesNo, is_required: true }),
        ],
      }),
      makeServerSection({
        id: 'sec-888',
        order: 1,
        questions: [
          makeServerQuestion({
            id: 'q-888',
            title: 'K2',
            visible_if: {
              match: 'all',
              rules: [{ question_id: 'q-999', row: null, operator: 'is', value: 'Y' }],
            },
          }),
        ],
      }),
    ]);

    expect(positionalSnapshot(first, QUESTION_TYPE_MAP)).toBe(
      positionalSnapshot(second, QUESTION_TYPE_MAP),
    );
  });

  it('adopts server ids by saved position while preserving text typed and questions added mid-save', () => {
    const sec = createDefaultSection({ lt: 'Skiltis', en: 'Section' });
    const q1 = createEmptyQuestion([], SurveyQuestionType.ShortText);
    q1.question.lt = 'Pirmas';
    sec.questions.push(q1);

    const current = [sec];
    const savedLayout = buildSavedKeyLayout(current);

    q1.question.lt = 'Pirmas (pataisytas rašant)';
    const q2 = createEmptyQuestion(['K1'], SurveyQuestionType.ShortText);
    q2.question.lt = 'Pridėtas kol saugojo';
    sec.questions.push(q2);

    const serverResponse = [
      makeServerSection({
        id: 'ulid-sec-1',
        title: { lt: 'Skiltis', en: 'Section' },
        questions: [
          makeServerQuestion({ id: 'ulid-q-1', title: 'K1', question: { lt: 'Pirmas', en: '' } }),
        ],
      }),
    ];

    adoptServerIds(current, savedLayout, serverResponse);

    expect(sec.id).toBe('ulid-sec-1');
    expect(q1.id).toBe('ulid-q-1');
    expect(q1.question.lt).toBe('Pirmas (pataisytas rašant)');
    expect(q2.id).toBeNull();
    expect(q2.question.lt).toBe('Pridėtas kol saugojo');
  });

  it('moves questions across section borders and moves sections', () => {
    const sec1 = createDefaultSection({ lt: 'Pirma', en: '' });
    const sec2 = createDefaultSection({ lt: 'Antra', en: '' });
    const q1 = createEmptyQuestion([], SurveyQuestionType.ShortText);
    const q2 = createEmptyQuestion(['K1'], SurveyQuestionType.ShortText);
    sec1.questions = [q1];
    sec2.questions = [q2];
    const tree = [sec1, sec2];

    expect(moveQuestionStep(tree, 1, 0, -1)).toEqual({ sectionIndex: 0, questionIndex: 1 });
    expect(sec1.questions.map((q) => q.title)).toEqual(['K1', 'K2']);
    expect(sec2.questions).toHaveLength(0);

    expect(moveQuestionStep(tree, 0, 1, 1)).toEqual({ sectionIndex: 1, questionIndex: 0 });
    expect(sec1.questions.map((q) => q.title)).toEqual(['K1']);
    expect(sec2.questions.map((q) => q.title)).toEqual(['K2']);

    expect(moveSectionStep(tree, 0, 1)).toBe(1);
    expect(tree.map((s) => s.title.lt)).toEqual(['Antra', 'Pirma']);
  });

  it('keeps compatible options across choice types and scales across Likert types, otherwise starts clean', () => {
    const q = createEmptyQuestion([], SurveyQuestionType.MultipleChoice);
    q.options = [
      { code: 'LONG_ONE', label: { lt: 'Vienas', en: 'One' } },
      { code: 'LONG_TWO', label: { lt: 'Du', en: 'Two' } },
    ];
    q.has_other = true;

    convertQuestionType(q, SurveyQuestionType.SingleChoice, TEST_SCALES);
    expect(q.options.map((o) => o.code)).toEqual(['LONGO', 'LONGT']);
    expect(q.has_other).toBe(true);

    convertQuestionType(q, SurveyQuestionType.Likert, TEST_SCALES);
    expect(q.has_other).toBe(false);
    expect(q.options).toHaveLength(5);
    expect(q.options[0]?.label.lt).toBe('Visiškai nesutinku');

    convertQuestionType(q, SurveyQuestionType.LikertMatrix, TEST_SCALES);
    expect(q.options).toHaveLength(5);
    expect(q.rows).toHaveLength(2);
    expect(q.rows.map((r) => r.code)).toEqual(['R1', 'R2']);

    convertQuestionType(q, SurveyQuestionType.Number, TEST_SCALES);
    expect(q.options).toEqual([]);
    expect(q.rows).toEqual([]);
  });
});
