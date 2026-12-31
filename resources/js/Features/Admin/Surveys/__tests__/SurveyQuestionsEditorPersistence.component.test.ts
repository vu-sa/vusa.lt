import { router, useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import FormLocaleSwitch from '@/Components/Patterns/FormLocaleSwitch.vue';
import { commonStubs } from '@/tests/stubs';
import { SurveyQuestionType } from '@/Types/enums';

import { surveyDraftKey } from '../surveyDraftStorage';
import type { SurveySection } from '../types';
import { SurveyEditorHarness } from './surveyEditorHarness';
import {
  ALL_QUESTION_TYPES,
  makeServerQuestion,
  makeServerSection,
  TEST_SCALES,
} from './testFixtures';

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
  AlertDialogCancel: {
    template: '<button type="button" data-testid="alert-cancel"><slot /></button>',
  },
};

function triggerRouterBefore(event: unknown): void {
  (router as unknown as { __triggerBefore: (payload: unknown) => void }).__triggerBefore(event);
}

interface MockedForm {
  sections: unknown[];
  put: ReturnType<typeof vi.fn>;
}

import type { SurveyEditorState } from '../useSurveyEditor';

const lastCreatedForm = (): MockedForm =>
  vi.mocked(useForm).mock.results.at(-1)?.value as MockedForm;

describe('SurveyQuestionsEditor reorder, translations, guard and draft storage', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.clearAllMocks();
    window.sessionStorage.clear();
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  function editorState(): SurveyEditorState {
    return (wrapper.vm as unknown as { editor: SurveyEditorState }).editor;
  }

  function mountEditor(surveyId: string, initialSections: SurveySection[]) {
    wrapper = mount(SurveyEditorHarness, {
      props: {
        saveUrl: `/surveys/${surveyId}/questions`,
        draftKey: surveyId,
        initialSections,
        questionTypes: ALL_QUESTION_TYPES,
        scales: TEST_SCALES,
        editable: true,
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

  it('reorders questions across section borders, announces moves, and blocks moving past dependencies', async () => {
    mountEditor('survey-r', [
      makeServerSection({
        id: 'sec-1',
        title: { lt: 'Pirma', en: 'First' },
        questions: [
          makeServerQuestion({
            id: 'q-1',
            title: 'K1',
            type: SurveyQuestionType.YesNo,
            question: { lt: 'Pirmas', en: '' },
          }),
          makeServerQuestion({
            id: 'q-2',
            title: 'K2',
            question: { lt: 'Antras', en: '' },
            visible_if: {
              match: 'all',
              rules: [{ question_id: 'q-1', row: null, operator: 'is', value: 'Y' }],
            },
          }),
        ],
      }),
      makeServerSection({
        id: 'sec-2',
        title: { lt: 'Antra', en: 'Second' },
        order: 1,
        questions: [
          makeServerQuestion({ id: 'q-3', title: 'K3', question: { lt: 'Trečias', en: '' } }),
        ],
      }),
    ]);

    await wrapper.get('[data-testid="toggle-reorder"]').trigger('click');
    const upButtons = wrapper.findAll('[data-testid="move-question-up"]');
    const downButtons = wrapper.findAll('[data-testid="move-question-down"]');

    // K2 depends on K1 so moving K2 up or K1 down is disabled with a reason shown.
    expect(downButtons[0]?.attributes('disabled')).toBeDefined();
    expect(upButtons[1]?.attributes('disabled')).toBeDefined();
    expect(
      wrapper.findAll('[data-testid="reorder-question-blocked-reason"]').length,
    ).toBeGreaterThan(0);

    // K3 in section 2 can move up into section 1.
    await upButtons[2]!.trigger('click');
    const groups = wrapper.findAll('[data-testid="reorder-section-group"]');
    expect(groups[0]?.findAll('[data-testid="reorder-question-item"]')).toHaveLength(3);
    expect(wrapper.get('[data-testid="reorder-announcement"]').text()).not.toBe('');
  });

  it('counts missing translations across section title, intro, question, options and rows', async () => {
    mountEditor('survey-m', [
      makeServerSection({
        id: 'sec-1',
        title: { lt: 'Pirma', en: '' },
        intro: { lt: 'Įvadas', en: '' },
        questions: [
          makeServerQuestion({
            id: 'q-1',
            title: 'K1',
            type: SurveyQuestionType.SingleChoice,
            question: { lt: 'Klausimas', en: '' },
            options: [
              { code: 'A1', label: { lt: 'Taip', en: 'Yes' } },
              { code: 'A2', label: { lt: 'Ne', en: '' } },
            ],
          }),
        ],
      }),
    ]);

    await wrapper.get('[data-testid="form-locale-en"]').trigger('click');
    expect(
      (wrapper.getComponent(FormLocaleSwitch).props() as Record<string, unknown>)
        .missingLocaleCounts,
    ).toEqual({ lt: 0, en: 4 });
    expect(wrapper.find('[data-testid="section-header-missing"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="question-row-missing"]').exists()).toBe(true);
  });

  it('guards navigation with unsaved changes and re-arms after confirmed visit ends', async () => {
    mountEditor('survey-g', [makeServerSection()]);

    const makeNavEvent = () => ({
      detail: {
        visit: { method: 'get', prefetch: false, url: new URL('https://vusa.test/mano/surveys') },
      },
      preventDefault: vi.fn(),
    });

    const cleanEvent = makeNavEvent();
    triggerRouterBefore(cleanEvent);
    expect(cleanEvent.preventDefault).not.toHaveBeenCalled();

    await wrapper.get('[data-testid="add-question"]').trigger('click');
    expect(editorState().isDirty.value).toBe(true);

    for (const cb of ['onFinish', 'onCancel', 'onError'] as const) {
      const dirtyEvent = makeNavEvent();
      triggerRouterBefore(dirtyEvent);
      await nextTick();
      expect(dirtyEvent.preventDefault).toHaveBeenCalledTimes(1);

      vi.mocked(router.visit).mockImplementationOnce(((
        _url: string,
        opts?: Record<string, () => void>,
      ) => {
        opts?.[cb]?.();
      }) as never);

      await wrapper.get('[data-slot="confirm-dialog-action"]').trigger('click');
      const followUp = makeNavEvent();
      triggerRouterBefore(followUp);
      expect(followUp.preventDefault).toHaveBeenCalledTimes(1);
    }
  });

  it('persists drafts, restores them when server tree matches, and drops them when server ids differ', async () => {
    const initial = [
      makeServerSection({
        id: 'sec-1',
        questions: [makeServerQuestion({ id: 'q-1', question: { lt: 'Originalus', en: '' } })],
      }),
    ];
    mountEditor('survey-7', initial);

    await wrapper.get('[data-testid="add-question"]').trigger('click');
    await wrapper.get('#survey-s-0-q-1-question').setValue('Neišsaugotas klausimas');
    await nextTick();
    expect(window.sessionStorage.getItem(surveyDraftKey('survey-7'))).not.toBeNull();

    // Fresh mount with identical server tree restores the draft.
    wrapper.unmount();
    mountEditor('survey-7', initial);
    expect(wrapper.find('[data-testid="restored-draft-notice"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('Neišsaugotas klausimas');

    // Fresh mount with different server id drops the stale draft.
    wrapper.unmount();
    const differentServer = [
      makeServerSection({
        id: 'sec-new',
        questions: [makeServerQuestion({ id: 'q-new', question: { lt: 'Originalus', en: '' } })],
      }),
    ];
    mountEditor('survey-7', differentServer);
    expect(wrapper.find('[data-testid="restored-draft-notice"]').exists()).toBe(false);
    expect(window.sessionStorage.getItem(surveyDraftKey('survey-7'))).toBeNull();

    // Saving clears the stored draft.
    await wrapper.get('[data-testid="add-question"]').trigger('click');
    await nextTick();
    const form = lastCreatedForm();
    form.put.mockImplementationOnce((_url: string, options?: { onSuccess?: () => void }) => {
      options?.onSuccess?.();
    });
    await wrapper.get('[data-testid="save-questions"]').trigger('click');
    await nextTick();
    expect(window.sessionStorage.getItem(surveyDraftKey('survey-7'))).toBeNull();
  });

  it('keeps new questions without an id when a save is refused and the page props refresh anyway', async () => {
    const initial = [
      makeServerSection({ id: 'sec-1', questions: [makeServerQuestion({ id: 'q-1' })] }),
    ];
    mountEditor('survey-r', initial);
    await wrapper.get('[data-testid="add-question"]').trigger('click');

    const form = lastCreatedForm();
    form.put.mockImplementation(
      (_url: string, options?: Record<string, (value?: unknown) => void>) => {
        void wrapper.setProps({ initialSections: structuredClone(initial) } as never).then(() => {
          options?.onError?.({ 'sections.0.questions.1.question.lt': 'Privaloma' });
          options?.onFinish?.();
        });
      },
    );

    await wrapper.get('[data-testid="save-questions"]').trigger('click');
    await nextTick();
    await nextTick();
    await wrapper.get('[data-testid="save-questions"]').trigger('click');

    const { questions } = (
      form as unknown as { sections: { questions: { id: string | null }[] }[] }
    ).sections[0]!;
    expect(questions.map((question) => question.id)).toEqual(['q-1', null]);
  });

  it('sends the ids the server gave on the next save', async () => {
    const initial = [makeServerSection({ id: 'sec-1', questions: [] })];
    mountEditor('survey-s', initial);
    await wrapper.get('[data-testid="add-question"]').trigger('click');

    const form = lastCreatedForm();
    form.put.mockImplementation(
      (_url: string, options?: Record<string, (value?: unknown) => void>) => {
        void wrapper
          .setProps({
            initialSections: [
              makeServerSection({ id: 'sec-1', questions: [makeServerQuestion({ id: 'q-new' })] }),
            ],
          } as never)
          .then(() => {
            options?.onSuccess?.();
            options?.onFinish?.();
          });
      },
    );

    await wrapper.get('[data-testid="save-questions"]').trigger('click');
    await nextTick();
    await nextTick();
    await wrapper.get('[data-testid="add-question"]').trigger('click');
    await wrapper.get('[data-testid="save-questions"]').trigger('click');

    const { questions } = (
      form as unknown as { sections: { questions: { id: string | null }[] }[] }
    ).sections[0]!;
    expect(questions.map((question) => question.id)).toEqual(['q-new', null]);
  });

  it('keeps the draft dirty when a forbidden save comes back as a redirect with an error', async () => {
    mountEditor('survey-f', [makeServerSection({ id: 'sec-1', questions: [] })]);
    await wrapper.get('[data-testid="add-question"]').trigger('click');

    const onSaved = vi.fn();
    lastCreatedForm().put.mockImplementationOnce(
      (_url: string, options?: Record<string, (value?: unknown) => void>) => {
        options?.onSuccess?.({ props: { flash: { error: 'Neturi teisės' } } });
        options?.onFinish?.();
      },
    );
    editorState().saveQuestions(onSaved);
    await nextTick();

    expect(onSaved).not.toHaveBeenCalled();
    expect(editorState().isDirty.value).toBe(true);
  });
});
