import { router, useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import FormLocaleSwitch from '@/Components/Patterns/FormLocaleSwitch.vue';
import { nextTick } from 'vue';

import { commonStubs } from '@/tests/stubs';
import { SurveyQuestionType } from '@/Types/enums';

import SurveyQuestionRow from '../SurveyQuestionRow.vue';
import SurveyQuestionsEditor from '../SurveyQuestionsEditor.vue';
import type { QuestionTypeOption, SurveyQuestion, TemplateEdit } from '../types';
import { surveyQuestionDraftKey } from '../useSurveyQuestions';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const QUESTION_TYPES: QuestionTypeOption[] = [
  { value: SurveyQuestionType.ShortText, label: 'Trumpas tekstas', hasOptions: false },
  { value: SurveyQuestionType.SingleChoice, label: 'Vienas pasirinkimas', hasOptions: true },
  { value: SurveyQuestionType.MultipleChoice, label: 'Keli pasirinkimai', hasOptions: true },
];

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
  AlertDialogCancel: {
    template: '<button type="button" data-testid="alert-cancel"><slot /></button>',
  },
};

function makeQuestion(overrides: Partial<SurveyQuestion> = {}): SurveyQuestion {
  return {
    id: 'q-1',
    survey_question_template_id: null,
    title: 'Q1',
    type: SurveyQuestionType.ShortText,
    group_name: { lt: 'Klausimai', en: 'Questions' },
    question: { lt: 'Pirmas klausimas', en: 'First question' },
    help: { lt: '', en: '' },
    options: null,
    is_required: false,
    order: 0,
    ...overrides,
  };
}

function makeTemplate(overrides: Partial<TemplateEdit> = {}): TemplateEdit {
  return {
    id: 'tpl-1',
    tenant_id: null,
    is_active: true,
    title: 'Q1',
    type: SurveyQuestionType.SingleChoice,
    group_name: { lt: 'Kokybė', en: 'Quality' },
    question: { lt: 'Kaip vertini kursą?', en: 'How do you rate the course?' },
    help: { lt: 'Pasirink vieną', en: 'Choose one' },
    options: [
      { code: 'LONG_OPT_A', label: { lt: 'Puikiai', en: 'Great' } },
      { code: 'LONG_OPT_B', label: { lt: 'Gerai', en: 'Good' } },
    ],
    is_required: true,
    order: 0,
    ...overrides,
  };
}

function triggerRouterBefore(event: unknown): void {
  (router as unknown as { __triggerBefore: (payload: unknown) => void }).__triggerBefore(event);
}

interface MockedForm {
  questions: unknown[];
  errors: Record<string, string>;
  put: ReturnType<typeof vi.fn>;
}

function lastCreatedForm(): MockedForm {
  return vi.mocked(useForm).mock.results.at(-1)?.value as MockedForm;
}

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
    initialQuestions: SurveyQuestion[];
    questionTypes: QuestionTypeOption[];
    questionTemplates: TemplateEdit[];
    editable: boolean;
  }> = {}) {
    wrapper = mount(SurveyQuestionsEditor, {
      props: {
        surveyId: 'survey-1',
        initialQuestions: [],
        questionTypes: QUESTION_TYPES,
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

  it('renders read-only list with no mutating controls when editable is false', () => {
    mountEditor({
      editable: false,
      initialQuestions: [makeQuestion()],
    });

    expect(wrapper.find('[data-testid="questions-locked-notice"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="questions-readonly-list"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="add-question"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="save-questions"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('Pirmas klausimas');
  });

  it('adds questions with unique codes, default group "Klausimai", and expands one row at a time', async () => {
    mountEditor();

    await wrapper.get('[data-testid="add-question"]').trigger('click');
    expect(wrapper.findAll('[data-testid="editable-question-item"]')).toHaveLength(1);
    expect(wrapper.findAll('[data-testid="expanded-question-panel"]')).toHaveLength(1);
    expect((wrapper.get('[data-testid="question-code-input"]').element as HTMLInputElement).value).toBe('Q1');
    expect((wrapper.get('#survey-q-0-group').element as HTMLInputElement).value).toBe('Klausimai');

    await wrapper.get('[data-testid="add-question"]').trigger('click');
    expect(wrapper.findAll('[data-testid="editable-question-item"]')).toHaveLength(2);
    expect(wrapper.findAll('[data-testid="expanded-question-panel"]')).toHaveLength(1);
    expect((wrapper.get('[data-testid="question-code-input"]').element as HTMLInputElement).value).toBe('Q2');
  });

  it('adds a question from the bank with a deduplicated code and 5-char normalized List option codes', async () => {
    mountEditor({
      initialQuestions: [makeQuestion({ title: 'Q1' })],
      questionTemplates: [makeTemplate({ id: 'tpl-1', title: 'Q1' })],
    });

    await wrapper.get('[data-testid="open-bank-picker"]').trigger('click');
    await wrapper.get('[data-testid="bank-template-tpl-1"]').trigger('click');

    expect(wrapper.findAll('[data-testid="editable-question-item"]')).toHaveLength(2);
    expect((wrapper.get('[data-testid="question-code-input"]').element as HTMLInputElement).value).toBe('Q12');

    const optionCodeInputs = wrapper.findAll('[data-testid="option-code-input"]');
    expect(optionCodeInputs).toHaveLength(2);
    const codes = optionCodeInputs.map(input => (input.element as HTMLInputElement).value);
    expect(codes.every(code => code.length <= 5)).toBe(true);
    expect(new Set(codes).size).toBe(2);
  });

  it('reorders questions with up/down buttons in reorder mode', async () => {
    mountEditor({
      initialQuestions: [
        makeQuestion({ id: 'q-1', title: 'Q1', question: { lt: 'Pirmas', en: '' } }),
        makeQuestion({ id: 'q-2', title: 'Q2', question: { lt: 'Antras', en: '' } }),
      ],
    });

    await wrapper.get('[data-testid="toggle-reorder"]').trigger('click');
    expect(wrapper.find('[data-testid="questions-reorder-list"]').exists()).toBe(true);

    const upButtons = wrapper.findAll('[data-testid="move-question-up"]');
    const downButtons = wrapper.findAll('[data-testid="move-question-down"]');
    expect(upButtons[0]?.attributes('disabled')).toBeDefined();
    expect(downButtons[1]?.attributes('disabled')).toBeDefined();

    await downButtons[0]!.trigger('click');
    const items = wrapper.findAll('[data-testid="reorder-question-item"]');
    expect(items[0]?.text()).toContain('Antras');
    expect(items[1]?.text()).toContain('Pirmas');
  });

  it('counts the empty texts of the shown language, in total and per question', async () => {
    mountEditor({
      initialQuestions: [
        makeQuestion({ id: 'q-1', title: 'Q1', group_name: { lt: 'Grupė', en: 'Group' }, question: { lt: 'Pirmas', en: 'First' } }),
        makeQuestion({
          id: 'q-2',
          title: 'Q2',
          type: SurveyQuestionType.SingleChoice,
          group_name: { lt: 'Grupė', en: '' },
          question: { lt: 'Antras', en: '' },
          options: [{ code: 'A1', label: { lt: 'Taip', en: 'Yes' } }, { code: 'A2', label: { lt: 'Ne', en: '' } }],
        }),
      ],
    });
    const notice = () => wrapper.get('[data-testid="form-page-missing-locale"]');

    expect(notice().classes()).toContain('invisible');

    await wrapper.get('[data-testid="form-locale-en"]').trigger('click');

    expect(notice().classes()).not.toContain('invisible');
    expect(wrapper.getComponent(FormLocaleSwitch).props()).toMatchObject({ missingCounts: { lt: 0, en: 2 } });
    expect(wrapper.findAllComponents(SurveyQuestionRow).map(row => row.props('missing'))).toEqual([0, 2]);
    expect(wrapper.findAll('[data-testid="question-row-missing"]')).toHaveLength(1);
  });

  it('shows the other language under each field that has it', async () => {
    mountEditor({
      initialQuestions: [makeQuestion({
        type: SurveyQuestionType.SingleChoice,
        group_name: { lt: 'Grupė', en: '' },
        question: { lt: 'Kaip sekasi?', en: '' },
        help: { lt: '', en: '' },
        options: [{ code: 'A1', label: { lt: 'Gerai', en: 'Well' } }],
      })],
    });
    await wrapper.get('[data-testid="toggle-question-row"]').trigger('click');
    const others = () => wrapper.findAll('[data-testid="other-locale-text"]').map(text => [text.attributes('lang'), text.text()]);

    expect(others()).toEqual([['en', 'EN:Well']]);
    expect(wrapper.find('[data-testid="advanced-missing"]').exists()).toBe(false);

    await wrapper.get('[data-testid="form-locale-en"]').trigger('click');

    expect(others()).toEqual([['lt', 'LT:Kaip sekasi?'], ['lt', 'LT:Gerai'], ['lt', 'LT:Grupė']]);
    expect(wrapper.find('[data-testid="advanced-missing"]').exists()).toBe(true);
  });

  it('opens the failing question, switches locale and exits reorder mode on server validation error', async () => {
    mountEditor({
      initialQuestions: [
        makeQuestion({ id: 'q-1', title: 'Q1', question: { lt: 'Pirmas', en: 'First' } }),
        makeQuestion({ id: 'q-2', title: 'Q2', question: { lt: 'Antras', en: '' } }),
      ],
    });

    await wrapper.get('[data-testid="toggle-reorder"]').trigger('click');
    await wrapper.findAll('[data-testid="move-question-down"]')[0]!.trigger('click');

    const form = lastCreatedForm();
    form.put.mockImplementationOnce((_url: string, options?: { onError?: (errors: Record<string, string>) => void }) => {
      const serverErrors = { 'questions.1.question.en': 'English text is required' };
      form.errors = serverErrors;
      options?.onError?.(serverErrors);
    });

    await wrapper.get('[data-testid="save-questions"]').trigger('click');
    await nextTick();

    expect(wrapper.find('[data-testid="questions-reorder-list"]').exists()).toBe(false);
    const items = wrapper.findAll('[data-testid="editable-question-item"]');
    expect(items[1]?.find('[data-testid="expanded-question-panel"]').exists()).toBe(true);
    expect(items[1]?.text()).toContain('English text is required');
    expect(wrapper.get('[data-testid="form-locale-en"]').attributes('aria-pressed')).toBe('true');
  });

  it('guards against leaving with unsaved changes and re-arms after the confirmed visit finishes, cancels or fails', async () => {
    mountEditor({
      initialQuestions: [makeQuestion()],
    });

    const makeNavEvent = () => ({
      detail: { visit: { method: 'get', prefetch: false, url: new URL('https://vusa.test/mano/surveys') } },
      preventDefault: vi.fn(),
    });

    const cleanEvent = makeNavEvent();
    triggerRouterBefore(cleanEvent);
    expect(cleanEvent.preventDefault).not.toHaveBeenCalled();

    await wrapper.get('[data-testid="add-question"]').trigger('click');
    expect(wrapper.emitted('dirtyChange')?.at(-1)).toEqual([true]);

    for (const callbackName of ['onFinish', 'onCancel', 'onError'] as const) {
      const dirtyEvent = makeNavEvent();
      triggerRouterBefore(dirtyEvent);
      await nextTick();

      expect(dirtyEvent.preventDefault).toHaveBeenCalledTimes(1);
      expect(wrapper.find('[data-testid="alert-dialog"]').exists()).toBe(true);

      vi.mocked(router.visit).mockImplementationOnce(((_url: string, options?: Record<string, () => void>) => {
        options?.[callbackName]?.();
      }) as never);

      await wrapper.get('[data-slot="confirm-dialog-action"]').trigger('click');
      expect(router.visit).toHaveBeenCalledWith(
        'https://vusa.test/mano/surveys',
        expect.objectContaining({
          onFinish: expect.any(Function),
          onCancel: expect.any(Function),
          onError: expect.any(Function),
        }),
      );

      // Guard must be active again once the confirmed visit ended.
      const followUp = makeNavEvent();
      triggerRouterBefore(followUp);
      expect(followUp.preventDefault).toHaveBeenCalledTimes(1);
    }
  });

  it('persists dirty drafts in sessionStorage, restores them on remount with a notice, and clears on discard or save', async () => {
    const initial = [makeQuestion({ id: 'q-1', title: 'Q1', question: { lt: 'Originalus', en: '' } })];
    mountEditor({ surveyId: 'survey-7', initialQuestions: initial });

    await wrapper.get('[data-testid="add-question"]').trigger('click');
    await wrapper.get('#survey-q-1-question').setValue('Neišsaugotas klausimas');
    await nextTick();

    const storedRaw = window.sessionStorage.getItem(surveyQuestionDraftKey('survey-7'));
    expect(storedRaw).not.toBeNull();

    // Simulate leaving via browser Back and returning on a fresh mount.
    wrapper.unmount();
    mountEditor({ surveyId: 'survey-7', initialQuestions: initial });

    expect(wrapper.find('[data-testid="restored-draft-notice"]').exists()).toBe(true);
    expect(wrapper.findAll('[data-testid="editable-question-item"]')).toHaveLength(2);
    expect(wrapper.text()).toContain('Neišsaugotas klausimas');

    // Discard restores server questions and clears sessionStorage.
    await wrapper.get('[data-testid="discard-restored-draft"]').trigger('click');
    expect(wrapper.find('[data-testid="restored-draft-notice"]').exists()).toBe(false);
    expect(wrapper.findAll('[data-testid="editable-question-item"]')).toHaveLength(1);
    expect(window.sessionStorage.getItem(surveyQuestionDraftKey('survey-7'))).toBeNull();

    // Saving also clears the stored draft.
    await wrapper.get('[data-testid="add-question"]').trigger('click');
    await nextTick();
    expect(window.sessionStorage.getItem(surveyQuestionDraftKey('survey-7'))).not.toBeNull();

    const form = lastCreatedForm();
    form.put.mockImplementationOnce((_url: string, options?: { onSuccess?: () => void }) => {
      options?.onSuccess?.();
    });

    await wrapper.get('[data-testid="save-questions"]').trigger('click');
    await nextTick();
    expect(window.sessionStorage.getItem(surveyQuestionDraftKey('survey-7'))).toBeNull();
  });

  it('ignores and clears a stored draft whose base snapshot is older than the server questions', async () => {
    const original = [makeQuestion({ id: 'q-1', title: 'Q1', question: { lt: 'Senas klausimas', en: '' } })];
    mountEditor({ surveyId: 'survey-8', initialQuestions: original });

    await wrapper.get('[data-testid="add-question"]').trigger('click');
    await nextTick();
    expect(window.sessionStorage.getItem(surveyQuestionDraftKey('survey-8'))).not.toBeNull();

    wrapper.unmount();

    const updatedServerQuestions = [
      makeQuestion({ id: 'q-1', title: 'Q1', question: { lt: 'Atnaujintas serveryje', en: '' } }),
    ];
    mountEditor({ surveyId: 'survey-8', initialQuestions: updatedServerQuestions });

    expect(wrapper.find('[data-testid="restored-draft-notice"]').exists()).toBe(false);
    expect(wrapper.findAll('[data-testid="editable-question-item"]')).toHaveLength(1);
    expect(wrapper.text()).toContain('Atnaujintas serveryje');
    expect(window.sessionStorage.getItem(surveyQuestionDraftKey('survey-8'))).toBeNull();
  });

  it('drops options only on save when a question changes to a type without options', async () => {
    mountEditor({
      initialQuestions: [
        makeQuestion({
          id: 'q-1',
          title: 'Q1',
          type: SurveyQuestionType.MultipleChoice,
          options: [
            { code: 'LONG_CODE_1', label: { lt: 'Taip', en: 'Yes' } },
            { code: 'LONG_CODE_2', label: { lt: 'Ne', en: 'No' } },
          ],
        }),
      ],
    });

    await wrapper.get('[data-testid="toggle-question-row"]').trigger('click');

    // Switching to List auto-shortens >5 char option codes.
    await wrapper.get('#survey-q-0-type').setValue(SurveyQuestionType.SingleChoice);
    const listCodes = wrapper.findAll('[data-testid="option-code-input"]').map(i => (i.element as HTMLInputElement).value);
    expect(listCodes.every(code => code.length <= 5)).toBe(true);

    // Switching to ShortText keeps options in memory while editing, then drops them on save.
    await wrapper.get('#survey-q-0-type').setValue(SurveyQuestionType.ShortText);
    await wrapper.get('#survey-q-0-type').setValue(SurveyQuestionType.SingleChoice);
    expect(wrapper.findAll('[data-testid="question-option-row"]')).toHaveLength(2);

    await wrapper.get('#survey-q-0-type').setValue(SurveyQuestionType.ShortText);
    await wrapper.get('[data-testid="save-questions"]').trigger('click');

    const form = lastCreatedForm();
    expect(form.put).toHaveBeenCalledWith(
      expect.stringContaining('/mocked-route/surveys.syncQuestions'),
      expect.objectContaining({
        preserveScroll: true,
      }),
    );
    expect(form.questions).toEqual([
      expect.objectContaining({
        title: 'Q1',
        type: SurveyQuestionType.ShortText,
        options: null,
      }),
    ]);
  });
});
