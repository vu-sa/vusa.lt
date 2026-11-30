import { useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';

import { commonStubs } from '@/tests/stubs';
import { SurveyQuestionType } from '@/Types/enums';

import SurveyQuestionsEditor from '../SurveyQuestionsEditor.vue';
import type { QuestionTypeOption, SurveyScaleOptions, SurveySection, TemplateEdit } from '../types';

import { ALL_QUESTION_TYPES, makeServerQuestion, makeServerSection, makeTemplate, TEST_SCALES } from './testFixtures';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const alertDialogStubs = {
  AlertDialog: {
    props: ['open'],
    emits: ['update:open'],
    template: '<div v-if="open" data-testid="alert-dialog"><slot /></div>',
  },
  AlertDialogContent: { template: '<div><slot /></div>' },
  AlertDialogHeader: { template: '<div><slot /></div>' },
  AlertDialogTitle: { template: '<h2><slot /></h2>' },
  AlertDialogDescription: { template: '<p><slot /></p>' },
  AlertDialogFooter: { template: '<div><slot /></div>' },
  AlertDialogCancel: { template: '<button type="button" data-testid="alert-cancel"><slot /></button>' },
};

interface MockedForm {
  sections: unknown[];
  errors: Record<string, string>;
  put: ReturnType<typeof vi.fn>;
}

const lastCreatedForm = (): MockedForm => vi.mocked(useForm).mock.results.at(-1)?.value as MockedForm;

describe('SurveyQuestionsEditor', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.clearAllMocks();
    window.sessionStorage.clear();
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  function mountEditor(props: Partial<{
    surveyId: string;
    initialSections: SurveySection[];
    questionTypes: QuestionTypeOption[];
    scales: SurveyScaleOptions;
    questionTemplates: TemplateEdit[];
    editable: boolean;
  }> = {}) {
    wrapper = mount(SurveyQuestionsEditor, {
      props: {
        surveyId: 'survey-1',
        initialSections: [makeServerSection({ questions: [] })],
        questionTypes: ALL_QUESTION_TYPES,
        scales: TEST_SCALES,
        questionTemplates: [],
        editable: true,
        ...props,
      },
      global: {
        stubs: {
          ...commonStubs,
          ...alertDialogStubs,
          LocaleFlag: { template: '<span />' },
        },
      },
    });
    return wrapper;
  }

  it('renders read-only sections with intro, type details, visibility and routing lines', () => {
    mountEditor({
      editable: false,
      initialSections: [
        makeServerSection({
          id: 'sec-1',
          title: { lt: 'Pradžia', en: 'Start' },
          intro: { lt: 'Trumpas įvadas', en: '' },
          decides_by_question_id: 'q-1',
          branches: [{ code: 'Y', to: { type: 'section', section_id: 'sec-2' } }],
          questions: [
            makeServerQuestion({ id: 'q-1', title: 'K1', type: SurveyQuestionType.YesNo, is_required: true, question: { lt: 'Ar dirbi?', en: '' } }),
            makeServerQuestion({
              id: 'q-2',
              title: 'K2',
              type: SurveyQuestionType.Number,
              number_min: 1,
              number_max: 40,
              is_integer: true,
              question: { lt: 'Valandos', en: '' },
              visible_if: { match: 'all', rules: [{ question_id: 'q-1', row: null, operator: 'is', value: 'Y' }] },
            }),
          ],
        }),
        makeServerSection({
          id: 'sec-2',
          title: { lt: 'Vertinimas', en: 'Rating' },
          order: 1,
          questions: [
            makeServerQuestion({
              id: 'q-3',
              title: 'K3',
              type: SurveyQuestionType.LikertMatrix,
              question: { lt: 'Įvertink', en: '' },
              options: TEST_SCALES.scales[0]!.points,
              rows: [{ code: 'R1', label: { lt: 'Paskaitos', en: '' } }],
            }),
          ],
        }),
      ],
    });

    expect(wrapper.find('[data-testid="questions-locked-notice"]').exists()).toBe(true);
    expect(wrapper.findAll('[data-testid="readonly-section-item"]')).toHaveLength(2);
    expect(wrapper.text()).toContain('Trumpas įvadas');
    expect(wrapper.text()).toContain('Paskaitos');
    expect(wrapper.find('[data-testid="readonly-question-visibility"]').exists()).toBe(true);
    expect(wrapper.findAll('[data-testid="readonly-section-routing"]')).toHaveLength(2);
  });

  it('generates K-prefixed codes, groups bank templates by category, and normalizes reserved codes', async () => {
    mountEditor({
      initialSections: [makeServerSection({ questions: [makeServerQuestion({ title: 'K1' })] })],
      questionTemplates: [makeTemplate({ id: 'tpl-1', title: 'Q1', category: { lt: 'Kokybė', en: 'Quality' } })],
    });

    await wrapper.get('[data-testid="add-question"]').trigger('click');
    expect((wrapper.get('[data-testid="question-code-input"]').element as HTMLInputElement).value).toBe('K2');

    await wrapper.get('[data-testid="open-bank-picker"]').trigger('click');
    expect(wrapper.get('[data-testid="bank-category-group"]').text()).toContain('Kokybė');

    await wrapper.get('[data-testid="bank-template-tpl-1"]').trigger('click');
    expect((wrapper.get('[data-testid="question-code-input"]').element as HTMLInputElement).value).toBe('K3');
    const codes = wrapper.findAll('[data-testid="option-code-input"]').map(i => (i.element as HTMLInputElement).value);
    expect(codes.every(c => c.length <= 5)).toBe(true);
  });

  it('adds a visibility condition on a later question and shows the summary on the row', async () => {
    mountEditor({
      initialSections: [
        makeServerSection({
          questions: [
            makeServerQuestion({ id: 'q-1', title: 'K1', type: SurveyQuestionType.YesNo, question: { lt: 'Ar dirbi?', en: '' } }),
            makeServerQuestion({ id: 'q-2', title: 'K2', type: SurveyQuestionType.ShortText, question: { lt: 'Kur dirbi?', en: '' } }),
          ],
        }),
      ],
    });

    // First question has no earlier questions, so no condition button appears.
    const toggles = wrapper.findAll('[data-testid="toggle-question-row"]');
    await toggles[0]!.trigger('click');
    expect(wrapper.find('[data-testid="add-visibility-condition"]').exists()).toBe(false);

    // Second question can add a condition referencing K1.
    await toggles[1]!.trigger('click');
    await wrapper.get('[data-testid="add-visibility-condition"]').trigger('click');
    expect(wrapper.findAll('[data-testid="visibility-rule-row"]')).toHaveLength(1);
    expect(wrapper.find('[data-testid="question-row-visibility"]').exists()).toBe(true);

    await wrapper.get('[data-testid="save-questions"]').trigger('click');
    const form = lastCreatedForm();
    const savedSections = form.sections as { questions: { visible_if: { match: string; rules: { operator: string; value: string }[] } | null }[] }[];
    expect(savedSections[0]?.questions[1]?.visible_if).toMatchObject({
      match: 'all',
      rules: [{ operator: 'is', value: 'Y' }],
    });
  });

  it('sets a section go-to with a deciding question and offers making an optional decider required inline', async () => {
    mountEditor({
      initialSections: [
        makeServerSection({
          id: 'sec-1',
          title: { lt: 'Pirma', en: 'First' },
          questions: [
            makeServerQuestion({ id: 'q-1', title: 'K1', type: SurveyQuestionType.YesNo, is_required: false, question: { lt: 'Ar gyveni bendrabutyje?', en: '' } }),
          ],
        }),
        makeServerSection({
          id: 'sec-2',
          title: { lt: 'Bendrabutis', en: 'Dorm' },
          order: 1,
          questions: [makeServerQuestion({ id: 'q-2', title: 'K2' })],
        }),
      ],
    });

    await wrapper.get('[data-testid="toggle-section-routing"]').trigger('click');
    expect(wrapper.find('[data-testid="section-routing-panel"]').exists()).toBe(true);

    await wrapper.get('[data-testid="section-branching-checkbox"]').trigger('click');
    const deciderSelect = wrapper.get('[data-testid="section-decider-select"]');
    const deciderOptionValue = deciderSelect.findAll('option')[1]!.attributes('value')!;
    await deciderSelect.setValue(deciderOptionValue);

    expect(wrapper.find('[data-testid="decider-make-required-notice"]').exists()).toBe(true);
    await wrapper.get('[data-testid="make-decider-required"]').trigger('click');
    expect(wrapper.find('[data-testid="decider-make-required-notice"]').exists()).toBe(false);

    await wrapper.get('[data-testid="branch-destination-N"]').setValue('end');
    expect(wrapper.findAll('[data-testid="section-branch-summary"]')).toHaveLength(1);
    expect(wrapper.find('[data-testid="question-row-decider"]').exists()).toBe(true);
  });

  it('asks for destructive confirmation when removing a depended-on question and cleans up dependent rules', async () => {
    mountEditor({
      initialSections: [
        makeServerSection({
          questions: [
            makeServerQuestion({ id: 'q-1', title: 'K1', type: SurveyQuestionType.YesNo, is_required: true }),
            makeServerQuestion({
              id: 'q-2',
              title: 'K2',
              visible_if: { match: 'all', rules: [{ question_id: 'q-1', row: null, operator: 'is', value: 'Y' }] },
            }),
          ],
        }),
      ],
    });

    expect(wrapper.find('[data-testid="question-row-visibility"]').exists()).toBe(true);
    await wrapper.findAll('[data-testid="remove-question"]')[0]!.trigger('click');

    expect(wrapper.find('[data-testid="alert-dialog"]').exists()).toBe(true);
    expect(wrapper.findAll('[data-testid="dependency-confirm-list"] li')).toHaveLength(1);

    await wrapper.get('[data-slot="confirm-dialog-action"]').trigger('click');
    expect(wrapper.findAll('[data-testid="editable-question-item"]')).toHaveLength(1);
    expect(wrapper.find('[data-testid="question-row-visibility"]').exists()).toBe(false);
  });

  it('supports scale presets with inline confirm after label edits, NA toggle, and matrix rows', async () => {
    mountEditor({
      initialSections: [
        makeServerSection({
          questions: [
            makeServerQuestion({
              id: 'q-1',
              title: 'K1',
              type: SurveyQuestionType.LikertMatrix,
              options: TEST_SCALES.scales[0]!.points.map(p => ({ code: p.code, label: { ...p.label } })),
              rows: [{ code: 'R1', label: { lt: 'Paskaitos', en: 'Lectures' } }],
            }),
          ],
        }),
      ],
    });

    await wrapper.get('[data-testid="toggle-question-row"]').trigger('click');
    expect(wrapper.findAll('[data-testid="question-row-item"]')).toHaveLength(1);
    expect(wrapper.findAll('[data-testid="scale-point-row"]')).toHaveLength(5);

    await wrapper.get('[data-testid="add-row"]').trigger('click');
    expect(wrapper.findAll('[data-testid="question-row-item"]')).toHaveLength(2);
    expect(wrapper.findAll('[data-testid="row-code-input"]').map(i => (i.element as HTMLInputElement).value)).toEqual(['R1', 'R2']);

    await wrapper.get('[data-testid="scale-no-opinion"]').trigger('click');
    await wrapper.get('#survey-s-0-q-0-option-0').setValue('Sava reikšmė');

    await wrapper.get('[data-testid="scale-preset-select"]').setValue('quality');
    expect(wrapper.find('[data-testid="scale-replace-confirm"]').exists()).toBe(true);

    await wrapper.get('[data-testid="confirm-scale-replace"]').trigger('click');
    expect((wrapper.get('#survey-s-0-q-0-option-0').element as HTMLInputElement).value).toBe('Labai prastai');
  });

  it('places server validation errors next to section, routing, question and rule controls and switches locale', async () => {
    mountEditor({
      initialSections: [
        makeServerSection({
          id: 'sec-1',
          title: { lt: 'Pirma', en: '' },
          questions: [
            makeServerQuestion({ id: 'q-1', title: 'K1', type: SurveyQuestionType.YesNo }),
            makeServerQuestion({
              id: 'q-2',
              title: 'K2',
              visible_if: { match: 'all', rules: [{ question_id: 'q-1', row: null, operator: 'is', value: 'Y' }] },
            }),
          ],
        }),
        makeServerSection({
          id: 'sec-2',
          title: { lt: 'Antra', en: 'Second' },
          order: 1,
          questions: [makeServerQuestion({ id: 'q-3', title: 'K3' })],
        }),
      ],
    });

    await wrapper.get('#survey-s-0-title').setValue('Pirma pakeista');
    const form = lastCreatedForm();
    form.put.mockImplementationOnce((_url: string, options?: { onError?: (errors: Record<string, string>) => void }) => {
      const serverErrors = {
        'sections': 'General sections error',
        'sections.0.decides_by': 'Invalid decider error',
        'sections.0.questions.1.question.en': 'English text required',
        'sections.0.questions.1.visible_if.rules.0.value': 'Bad rule value',
      };
      form.errors = serverErrors;
      options?.onError?.(serverErrors);
    });

    await wrapper.get('[data-testid="save-questions"]').trigger('click');
    await nextTick();

    expect(wrapper.get('[data-testid="questions-general-error"]').text()).toContain('General sections error');
    expect(wrapper.find('[data-testid="section-routing-panel"]').exists()).toBe(true);

    // Open second question to verify rule & question errors render next to their controls.
    await wrapper.findAll('[data-testid="toggle-question-row"]')[1]!.trigger('click');
    await wrapper.get('[data-testid="form-locale-en"]').trigger('click');
    expect(wrapper.text()).toContain('English text required');
    expect(wrapper.text()).toContain('Bad rule value');
  });
});
