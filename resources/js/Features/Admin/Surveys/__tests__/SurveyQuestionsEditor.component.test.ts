import { router, useForm } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import { apiRequest } from '@/Composables/useApi';
import { commonStubs } from '@/tests/stubs';
import { SurveyQuestionType } from '@/Types/enums';

import SurveyQuestionsEditor from '../SurveyQuestionsEditor.vue';
import type {
  QuestionTypeOption,
  SurveyEditorKind,
  SurveyScaleOptions,
  SurveySection,
  SurveyTemplateChoice,
  SurveyTreeSettings,
} from '../types';
import {
  ALL_QUESTION_TYPES,
  makeServerQuestion,
  makeServerSection,
  makeTemplateChoice,
  makeTemplateVersion,
  TEST_SCALES,
} from './testFixtures';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useApi', () => ({
  apiRequest: vi.fn(),
  useApi: vi.fn(),
  useApiMutation: vi.fn(),
}));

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

interface MockedForm {
  sections: unknown[];
  revision?: number;
  settings?: SurveyTreeSettings | null;
  errors: Record<string, string>;
  processing: boolean;
  put: ReturnType<typeof vi.fn>;
  transform: ReturnType<typeof vi.fn>;
}

const lastCreatedForm = (): MockedForm =>
  vi.mocked(useForm).mock.results.at(-1)?.value as MockedForm;

const okResult = <T>(data: T) => ({
  ok: true,
  status: 200,
  headers: null,
  data,
  body: { success: true, data },
  message: null,
  errors: null,
  meta: null,
});

describe('SurveyQuestionsEditor', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.clearAllMocks();
    window.sessionStorage.clear();
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  function mountEditor(
    props: Partial<{
      saveUrl: string;
      draftKey: string;
      pickerContext: { surveyId?: string; tenantId?: number | null };
      initialSections: SurveySection[];
      initialSettings: SurveyTreeSettings | null;
      questionTypes: QuestionTypeOption[];
      scales: SurveyScaleOptions;
      editable: boolean;
      kind: SurveyEditorKind;
    }> = {},
  ) {
    wrapper = mount(SurveyQuestionsEditor, {
      props: {
        saveUrl: '/mocked-route/surveys.syncQuestions',
        draftKey: 'survey:survey-1',
        pickerContext: { surveyId: 'survey-1' },
        initialSections: [makeServerSection({ questions: [] })],
        questionTypes: ALL_QUESTION_TYPES,
        scales: TEST_SCALES,
        editable: true,
        kind: 'survey',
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

  it('renders read-only sections with linked template meta, visibility and routing lines', () => {
    mountEditor({
      editable: false,
      initialSections: [
        makeServerSection({
          id: 'sec-1',
          title: { lt: 'Pradžia', en: 'Start' },
          intro: { lt: 'Trumpas įvadas', en: '' },
          template: { version_id: 'ver-s1', key: 'src-s1', name: 'Įvadinė skiltis', number: 2 },
          decides_by_question_id: 'q-1',
          branches: [{ code: 'Y', to: { type: 'section', section_id: 'sec-2' } }],
          questions: [
            makeServerQuestion({
              id: 'q-1',
              title: 'K1',
              type: SurveyQuestionType.YesNo,
              is_required: true,
              question: { lt: 'Ar dirbi?', en: '' },
              template: { version_id: 'ver-q1', key: 'src-q1', name: 'Darbo klausimas', number: 1 },
            }),
            makeServerQuestion({
              id: 'q-2',
              title: 'K2',
              type: SurveyQuestionType.Number,
              number_min: 1,
              number_max: 40,
              is_integer: true,
              question: { lt: 'Valandos', en: '' },
              visible_if: {
                match: 'all',
                rules: [{ question_id: 'q-1', row: null, operator: 'is', value: 'Y' }],
              },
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
    expect(wrapper.get('[data-testid="readonly-section-template-meta"]').text()).toContain(
      'surveys.editor.from_template_version',
    );
    expect(wrapper.get('[data-testid="readonly-question-template-meta"]').text()).toContain(
      'surveys.editor.from_template_version',
    );
    expect(wrapper.find('[data-testid="readonly-question-visibility"]').exists()).toBe(true);
    expect(wrapper.findAll('[data-testid="readonly-section-routing"]')).toHaveLength(2);
  });

  it('inserts a linked question from the template picker, regenerates codes and shows quiet template meta', async () => {
    const choice = makeTemplateChoice({
      id: 'tpl-1',
      version_id: 'ver-1',
      name: 'Kurso vertinimas',
      version_number: 2,
    });
    const version = makeTemplateVersion({ id: 'ver-1', template_id: 'tpl-1', number: 2 });
    vi.mocked(apiRequest)
      .mockResolvedValueOnce(okResult<SurveyTemplateChoice[]>([choice]))
      .mockResolvedValueOnce(okResult(version));

    mountEditor({
      initialSections: [makeServerSection({ questions: [makeServerQuestion({ title: 'K1' })] })],
    });

    await wrapper.get('[data-testid="open-template-picker"]').trigger('click');
    await flushPromises();

    await wrapper.get('[data-testid="template-choice-tpl-1"]').trigger('click');
    await flushPromises();

    expect(
      (wrapper.get('[data-testid="question-code-input"]').element as HTMLInputElement).value,
    ).toBe('K12');
    expect(wrapper.find('[data-testid="question-template-meta"]').exists()).toBe(true);
    const codes = wrapper
      .findAll('[data-testid="option-code-input"]')
      .map((i) => (i.element as HTMLInputElement).value);
    expect(codes.every((c) => c.length <= 5)).toBe(true);
  });

  it('shows unlink action on unsaved template errors and clears only that row link', async () => {
    const choice = makeTemplateChoice({ id: 'tpl-1', version_id: 'ver-1' });
    const version = makeTemplateVersion({ id: 'ver-1', template_id: 'tpl-1' });
    vi.mocked(apiRequest)
      .mockResolvedValueOnce(okResult<SurveyTemplateChoice[]>([choice]))
      .mockResolvedValueOnce(okResult(version));

    mountEditor({
      initialSections: [
        makeServerSection({
          questions: [
            makeServerQuestion({
              id: 'q-saved',
              title: 'K1',
              template: { version_id: 'ver-old', key: 'k-old', name: 'Senas', number: 1 },
            }),
          ],
        }),
      ],
    });

    await wrapper.get('[data-testid="open-template-picker"]').trigger('click');
    await flushPromises();
    await wrapper.get('[data-testid="template-choice-tpl-1"]').trigger('click');
    await flushPromises();

    const form = lastCreatedForm();
    form.put.mockImplementationOnce(
      (_url: string, options?: { onError?: (errors: Record<string, string>) => void }) => {
        const serverErrors = {
          'sections.0.questions.1.template': 'Šis šablonas čia nepasiekiamas.',
        };
        form.errors = serverErrors;
        options?.onError?.(serverErrors);
      },
    );

    await wrapper.get('[data-testid="save-questions"]').trigger('click');
    await nextTick();

    expect(wrapper.get('[data-testid="template-link-error"]').text()).toContain(
      'Šis šablonas čia nepasiekiamas.',
    );
    await wrapper.get('[data-testid="unlink-template"]').trigger('click');
    await nextTick();

    expect(wrapper.find('[data-testid="template-link-error"]').exists()).toBe(false);
    // Saved row keeps its link; only the unsaved row's link was cleared.
    expect(wrapper.findAll('[data-testid="question-template-meta"]')).toHaveLength(1);
  });

  it('keeps unsaved work and drafts on a refused save (flash.error or validation error)', async () => {
    mountEditor({
      initialSections: [
        makeServerSection({ questions: [makeServerQuestion({ id: 'q-1', title: 'K1' })] }),
      ],
    });

    await wrapper.get('[data-testid="add-question"]').trigger('click');
    const form = lastCreatedForm();
    form.put.mockImplementationOnce(
      (_url: string, options?: { onSuccess?: (page: unknown) => void }) => {
        options?.onSuccess?.({ props: { flash: { error: 'Leidimo nėra' } } });
      },
    );

    await wrapper.get('[data-testid="save-questions"]').trigger('click');
    await nextTick();

    expect(wrapper.find('[data-testid="questions-unsaved-indicator"]').exists()).toBe(true);
    expect(window.sessionStorage.getItem('survey-editor-draft:v3:survey:survey-1')).not.toBeNull();
  });

  it('enforces section template and question template kind restrictions', async () => {
    mountEditor({
      kind: 'template-section',
      saveUrl: '/mocked-route/surveyTemplates.content',
      draftKey: 'survey-template:tpl-sec',
      initialSections: [],
    });

    expect(wrapper.findAll('[data-testid="survey-section-band"]')).toHaveLength(1);
    expect(wrapper.find('[data-testid="add-section"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="add-section-from-template"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="section-overflow-trigger"]').exists()).toBe(false);
    // Single-section routing shows only next + end.
    await wrapper.get('[data-testid="toggle-section-routing"]').trigger('click');
    const destOptions = wrapper
      .get('[data-testid="section-default-destination"]')
      .findAll('option')
      .map((o) => o.attributes('value'));
    expect(destOptions).toEqual(['next', 'end']);

    wrapper.unmount();

    mountEditor({
      kind: 'template-question',
      saveUrl: '/mocked-route/surveyTemplates.content',
      draftKey: 'survey-template:tpl-q',
      initialSections: [],
    });

    expect(wrapper.find('[data-testid="question-template-editor"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="survey-section-band"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="add-visibility-condition"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="remove-question"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="toggle-reorder"]').exists()).toBe(false);
  });

  it('shows a stale revision banner with reload action that calls router.reload', async () => {
    mountEditor({
      kind: 'template-section',
      saveUrl: '/mocked-route/surveyTemplates.content',
      draftKey: 'survey-template:tpl-sec',
      initialSections: [makeServerSection()],
    });

    await wrapper.get('[data-testid="add-question"]').trigger('click');
    const form = lastCreatedForm();
    form.put.mockImplementationOnce(
      (_url: string, options?: { onError?: (errors: Record<string, string>) => void }) => {
        const serverErrors = { revision: 'Šablonas jau pakeistas.' };
        form.errors = serverErrors;
        options?.onError?.(serverErrors);
      },
    );

    await wrapper.get('[data-testid="save-questions"]').trigger('click');
    await nextTick();

    expect(wrapper.get('[data-testid="stale-revision-banner"]').text()).toContain(
      'Šablonas jau pakeistas.',
    );
    await wrapper.get('[data-testid="reload-stale-revision"]').trigger('click');
    expect(router.reload).not.toHaveBeenCalled();
    await wrapper.get('[data-slot="confirm-dialog-action"]').trigger('click');
    expect(router.reload).toHaveBeenCalledTimes(1);
  });

  it('adds a visibility condition on a later question and shows the summary on the row', async () => {
    mountEditor({
      initialSections: [
        makeServerSection({
          questions: [
            makeServerQuestion({
              id: 'q-1',
              title: 'K1',
              type: SurveyQuestionType.YesNo,
              question: { lt: 'Ar dirbi?', en: '' },
            }),
            makeServerQuestion({
              id: 'q-2',
              title: 'K2',
              type: SurveyQuestionType.ShortText,
              question: { lt: 'Kur dirbi?', en: '' },
            }),
          ],
        }),
      ],
    });

    const toggles = wrapper.findAll('[data-testid="toggle-question-row"]');
    await toggles[0]!.trigger('click');
    expect(wrapper.find('[data-testid="add-visibility-condition"]').exists()).toBe(false);

    await toggles[1]!.trigger('click');
    await wrapper.get('[data-testid="add-visibility-condition"]').trigger('click');
    expect(wrapper.findAll('[data-testid="visibility-rule-row"]')).toHaveLength(1);

    await wrapper.get('[data-testid="save-questions"]').trigger('click');
    const form = lastCreatedForm();
    const savedSections = form.sections as {
      questions: {
        visible_if: { match: string; rules: { operator: string; value: string }[] } | null;
      }[];
    }[];
    expect(savedSections[0]?.questions[1]?.visible_if).toMatchObject({
      match: 'all',
      rules: [{ operator: 'is', value: 'Y' }],
    });
  });

  it('asks for destructive confirmation when removing a depended-on question and cleans up dependent rules', async () => {
    mountEditor({
      initialSections: [
        makeServerSection({
          questions: [
            makeServerQuestion({
              id: 'q-1',
              title: 'K1',
              type: SurveyQuestionType.YesNo,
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
      ],
    });

    await wrapper.findAll('[data-testid="remove-question"]')[0]!.trigger('click');
    expect(wrapper.find('[data-testid="alert-dialog"]').exists()).toBe(true);

    await wrapper.get('[data-slot="confirm-dialog-action"]').trigger('click');
    expect(wrapper.findAll('[data-testid="editable-question-item"]')).toHaveLength(1);
    expect(wrapper.find('[data-testid="question-row-visibility"]').exists()).toBe(false);
  });
});
