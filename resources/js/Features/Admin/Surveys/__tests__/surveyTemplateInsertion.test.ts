import { describe, expect, it } from 'vite-plus/test';

import { SurveyQuestionType } from '@/Types/enums';

import {
  buildQuestionFromTemplate,
  buildSectionsFromTemplate,
  fromTemplateTree,
} from '../surveyTemplateInsertion';
import { makeTemplateChoice, makeTemplateVersion, QUESTION_TYPE_MAP } from './testFixtures';

describe('surveyTemplateInsertion', () => {
  it('builds a standalone question from a question template without wrapper section, regenerates taken codes and links it', () => {
    const choice = makeTemplateChoice({ name: 'Kurso kokybė', version_number: 3 });
    const version = makeTemplateVersion({ id: 'ver-9', number: 3 });

    const created = buildQuestionFromTemplate(choice, version, ['K1'], QUESTION_TYPE_MAP);

    expect(created).not.toBeNull();
    expect(created?.id).toBeNull();
    expect(created?.title).toBe('K12');
    expect(created?.options.every((opt) => opt.code.length <= 5)).toBe(true);
    expect(created?.template).toEqual({
      version_id: 'ver-9',
      key: 'tpl-q-1',
      name: 'Kurso kokybė',
      number: 3,
    });
    expect(created?.visible_if).toBeNull();
  });

  it('inserts a section template with remapped visibility rules, decider, branches, unique codes and links on every node', () => {
    const choice = makeTemplateChoice({
      id: 'tpl-sec',
      kind: 'section',
      name: 'Praktikos blokas',
      version_number: 4,
    });
    const version = makeTemplateVersion({
      id: 'ver-sec-4',
      template_id: 'tpl-sec',
      number: 4,
      tree: {
        settings: null,
        sections: [
          {
            key: 'src-sec-1',
            title: { lt: 'Praktika', en: 'Internship' },
            intro: { lt: 'Įvadas', en: 'Intro' },
            next: { type: 'next' },
            decides_by: 'src-q-1',
            branches: [{ code: 'Y', to: { type: 'end' } }],
            questions: [
              {
                key: 'src-q-1',
                title: 'K1',
                type: SurveyQuestionType.YesNo,
                question: { lt: 'Ar atlikai praktiką?', en: 'Did you do an internship?' },
                help: { lt: '', en: '' },
                options: null,
                rows: null,
                has_other: false,
                number_min: null,
                number_max: null,
                is_integer: false,
                is_required: true,
                visible_if: null,
              },
              {
                key: 'src-q-2',
                title: 'K2',
                type: SurveyQuestionType.ShortText,
                question: { lt: 'Kur?', en: 'Where?' },
                help: { lt: '', en: '' },
                options: null,
                rows: null,
                has_other: false,
                number_min: null,
                number_max: null,
                is_integer: false,
                is_required: false,
                visible_if: {
                  match: 'all',
                  rules: [{ question: 'src-q-1', row: null, operator: 'is', value: 'Y' }],
                },
              },
            ],
          },
        ],
      },
    });

    const [inserted] = buildSectionsFromTemplate(choice, version, ['K1', 'K2'], QUESTION_TYPE_MAP);

    expect(inserted).toBeDefined();
    expect(inserted!.id).toBeNull();
    expect(inserted!.localKey).not.toBe('src-sec-1');
    expect(inserted!.template).toEqual({
      version_id: 'ver-sec-4',
      key: 'src-sec-1',
      name: 'Praktikos blokas',
      number: 4,
    });
    expect(inserted!.questions.map((q) => q.title)).toEqual(['K12', 'K22']);
    expect(inserted!.decidesByKey).toBe(inserted!.questions[0]!.localKey);
    expect(inserted!.branches).toEqual([{ code: 'Y', to: { type: 'end', sectionKey: null } }]);
    expect(inserted!.questions[1]!.visible_if).toEqual({
      match: 'all',
      rules: [
        { questionKey: inserted!.questions[0]!.localKey, row: null, operator: 'is', value: 'Y' },
      ],
    });
    expect(inserted!.questions[0]!.template).toEqual({
      version_id: 'ver-sec-4',
      key: 'src-q-1',
      name: 'Praktikos blokas',
      number: 4,
    });
    expect(inserted!.questions[1]!.template).toEqual({
      version_id: 'ver-sec-4',
      key: 'src-q-2',
      name: 'Praktikos blokas',
      number: 4,
    });
  });

  it('converts a version tree into read-only editor sections with remapped cross-section destinations', () => {
    const sections = fromTemplateTree({
      settings: null,
      sections: [
        {
          key: 's1',
          title: { lt: 'Pirma', en: 'First' },
          intro: { lt: '', en: '' },
          next: { type: 'section', key: 's2' },
          decides_by: null,
          branches: [],
          questions: [],
        },
        {
          key: 's2',
          title: { lt: 'Antra', en: 'Second' },
          intro: { lt: '', en: '' },
          next: { type: 'end' },
          decides_by: null,
          branches: [],
          questions: [],
        },
      ],
    });

    expect(sections).toHaveLength(2);
    expect(sections[0]?.next).toEqual({ type: 'section', sectionKey: sections[1]?.localKey });
    expect(sections[1]?.next).toEqual({ type: 'end', sectionKey: null });
  });
});
