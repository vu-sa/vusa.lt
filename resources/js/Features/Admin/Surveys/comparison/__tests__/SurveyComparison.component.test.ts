import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import { ALL_QUESTION_TYPES } from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { SurveyQuestionType } from '@/Types/enums';

import { comparisonLines } from '../comparisonSummary';
import SurveyComparisonView from '../SurveyComparisonView.vue';
import type { ComparisonQuestion, SurveyComparisonData } from '../types';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const none = { changed: 0, added: 0, removed: 0, moved: 0 };

function question(overrides: Partial<ComparisonQuestion> = {}): ComparisonQuestion {
  return {
    id: 'q',
    code: 'K1',
    type: SurveyQuestionType.ShortText,
    text: { lt: 'Klausimas', en: '' },
    status: 'same',
    is_moved: false,
    source: { name: { lt: 'Šablonas', en: '' }, number: 2 },
    changes: [],
    ...overrides,
  };
}

function comparison(
  questions: ComparisonQuestion[],
  overrides: Partial<SurveyComparisonData> = {},
): SurveyComparisonData {
  return {
    source: { name: { lt: 'Šablonas', en: '' }, number: 2 },
    counts: { questions: none, sections: none, settings: 0 },
    is_anonymity_removed: false,
    settings: [],
    sections: [
      {
        id: 's',
        title: { lt: 'Skiltis', en: '' },
        status: 'same',
        is_moved: false,
        source: null,
        changes: [],
        questions,
      },
    ],
    ...overrides,
  };
}

const mountView = (data: SurveyComparisonData) =>
  mount(SurveyComparisonView, {
    props: { comparison: data, questionTypes: ALL_QUESTION_TYPES },
  });

const edited = question({
  status: 'changed',
  changes: [
    {
      part: 'question',
      status: 'changed',
      old: { lt: 'Kaip sekasi?', en: 'How are you?' },
      new: { lt: 'Kaip sekasi studijose?', en: 'How are you?' },
    },
  ],
});

describe('SurveyComparisonView', () => {
  it('marks the changed words and hides unchanged questions until asked', async () => {
    const wrapper = mountView(comparison([question({ id: 'same' }), edited]));

    expect(wrapper.findAll('[data-testid="comparison-question"]')).toHaveLength(1);
    expect(wrapper.get('ins').text()).toContain('studijose');

    await wrapper.get('[data-testid="comparison-only-changes"]').trigger('click');
    await nextTick();
    expect(wrapper.findAll('[data-testid="comparison-question"]')).toHaveLength(2);
  });

  it('names a change that exists only in the other language and shows that language', () => {
    const wrapper = mountView(
      comparison([
        question({
          status: 'changed',
          changes: [
            {
              part: 'question',
              status: 'changed',
              old: { lt: 'Tas pats', en: 'Old' },
              new: { lt: 'Tas pats', en: 'New' },
            },
          ],
        }),
      ]),
    );

    expect(wrapper.find('[data-testid="comparison-other-locale"]').exists()).toBe(true);
    expect(wrapper.get('ins').text()).toContain('New');
    expect(wrapper.get('del').text()).toContain('Old');
  });

  it('keeps removed and moved questions visible with their marks', () => {
    const wrapper = mountView(
      comparison([question({ id: null, status: 'removed' }), question({ is_moved: true })]),
    );

    expect(wrapper.find('[data-testid="comparison-mark-removed"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="comparison-mark-moved"]').exists()).toBe(true);
  });

  it('calls out anonymity and says when nothing changed', () => {
    const wrapper = mountView(comparison([question()], { is_anonymity_removed: true }));

    expect(wrapper.find('[data-testid="comparison-anonymity"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="comparison-question"]').exists()).toBe(false);
  });
});

describe('comparisonLines', () => {
  it('lists only the kinds of change that happened', () => {
    const data = comparison([], {
      counts: { questions: { ...none, changed: 3, removed: 1 }, sections: none, settings: 2 },
    });

    expect(
      comparisonLines(
        data,
        (key) => key,
        (key, count) => `${key}=${count}`,
      ),
    ).toEqual([
      'surveys.tabs.questions: surveys.comparison.questions_changed=3 · surveys.comparison.questions_removed=1',
      'surveys.comparison.settings_changed=2',
    ]);
  });
});
