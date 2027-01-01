import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick, ref } from 'vue';

import { useApi } from '@/Composables/useApi';
import { ALL_QUESTION_TYPES } from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { SurveyQuestionType } from '@/Types/enums';

import SurveyResultsTab from '../SurveyResultsTab.vue';
import type { ResultQuestion } from '../types';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useApi', () => ({ useApi: vi.fn() }));

const execute = vi.fn();

function question(overrides: Partial<ResultQuestion> = {}): ResultQuestion {
  return {
    id: 'q-1',
    code: 'K1',
    type: SurveyQuestionType.SingleChoice,
    text: 'Ką veiki?',
    shown: 10,
    answered: 8,
    choices: [
      { code: 'A1', label: 'Studijuoju', count: 6 },
      { code: 'A2', label: 'Dirbu', count: 2 },
    ],
    average: null,
    median: null,
    min: null,
    max: null,
    rows: [],
    texts: [],
    text_total: 0,
    ...overrides,
  };
}

function mountTab(data: unknown, error: string | null = null, questions?: ResultQuestion[]) {
  const value = data ?? {
    is_available: true,
    completed: 10,
    fetched_at: '2026-11-30T10:00:00Z',
    sections: [{ id: 's', title: 'Skiltis', questions }],
  };
  vi.mocked(useApi).mockReturnValue({
    data: ref(error ? null : value),
    error: ref(error),
    isFetching: ref(false),
    execute,
  } as never);

  return mount(SurveyResultsTab, {
    props: {
      surveyId: 'survey-1',
      isAnonymous: true,
      questionTypes: ALL_QUESTION_TYPES,
      stats: { completed: 10, incomplete: 10, total: 20 },
    },
  });
}

describe('SurveyResultsTab', () => {
  beforeEach(() => vi.clearAllMocks());

  it('shows shares of those who answered as text and as bar widths', () => {
    const wrapper = mountTab(null, null, [question()]);

    expect(wrapper.get('[data-testid="result-bars"]').text()).toContain('75 %');
    expect(wrapper.findAll('[data-testid="result-bar"]')[1]!.attributes('style')).toContain('25%');
    expect(wrapper.text()).toContain('50 %');
  });

  it('says when a question was not shown to everyone or to anyone', () => {
    const everyone = mountTab(null, null, [question()])
      .get('[data-testid="result-answered"]')
      .text();
    const some = mountTab(null, null, [question({ shown: 4, answered: 4 })])
      .get('[data-testid="result-answered"]')
      .text();
    expect(some).not.toBe(everyone);

    const never = mountTab(null, null, [question({ shown: 0, answered: 0 })]);
    expect(never.find('[data-testid="result-bars"]').exists()).toBe(false);
  });

  it('shows no answers while there are too few', () => {
    const wrapper = mountTab({ is_available: false, minimum: 5 });

    expect(wrapper.find('[data-testid="refresh-results"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="result-question"]').exists()).toBe(false);
  });

  it('shows the message and retries when LimeSurvey cannot be reached', async () => {
    const wrapper = mountTab(null, 'Nepavyko gauti atsakymų');

    expect(wrapper.get('[role="alert"]').text()).toContain('Nepavyko gauti atsakymų');
    await wrapper.get('[data-testid="retry-results"]').trigger('click');
    expect(execute).toHaveBeenCalledOnce();
  });

  it('lists a few texts and reveals the rest', async () => {
    const texts = Array.from({ length: 12 }, (_, index) => `Tekstas ${index}`);
    const wrapper = mountTab(null, null, [
      question({ type: SurveyQuestionType.LongText, choices: [], texts, text_total: 12 }),
    ]);

    expect(wrapper.findAll('[data-testid="result-texts"] li')).toHaveLength(8);
    await wrapper.get('[data-testid="show-all-texts"]').trigger('click');
    expect(wrapper.findAll('[data-testid="result-texts"] li')).toHaveLength(12);
  });

  it('reads responses one at a time', async () => {
    const wrapper = mountTab(null, null, [question()]);
    vi.mocked(useApi).mockReturnValue({
      data: ref({
        is_available: true,
        position: 1,
        total: 10,
        submitted_at: null,
        sections: [
          {
            id: 's',
            title: 'Skiltis',
            questions: [
              {
                id: 'q-1',
                code: 'K1',
                text: 'Ką veiki?',
                shown: true,
                answers: [{ label: null, value: 'Studijuoju' }],
              },
              { id: 'q-2', code: 'K2', text: 'Kur?', shown: false, answers: [] },
            ],
          },
        ],
      }),
      error: ref(null),
      isFetching: ref(false),
      execute,
    } as never);

    await wrapper.findAll('[role="radio"]')[1]!.trigger('click');
    const url = vi.mocked(useApi).mock.calls.at(-1)![0] as { value: string };
    const first = url.value;

    expect(wrapper.get('[data-testid="result-responses"]').text()).toContain('Studijuoju');
    expect(wrapper.get('[data-testid="previous-response"]').attributes('disabled')).toBeDefined();
    await wrapper.get('[data-testid="next-response"]').trigger('click');
    await nextTick();
    expect(url.value).not.toBe(first);
    expect(wrapper.get('[data-testid="result-responses"]').text()).not.toContain('Studijuoju');
  });
});
