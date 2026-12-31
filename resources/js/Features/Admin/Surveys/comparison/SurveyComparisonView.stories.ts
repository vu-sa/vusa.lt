import preview from '#storybook/preview';
import { ALL_QUESTION_TYPES } from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { SurveyQuestionType } from '@/Types/enums';

import SurveyComparisonView from './SurveyComparisonView.vue';
import type { SurveyComparisonData } from './types';

const none = { changed: 0, added: 0, removed: 0, moved: 0 };

const source = {
  name: { lt: 'Metinė dėstymo kokybės apklausa', en: 'Annual teaching survey' },
  number: 2,
};

const comparisonWithChanges: SurveyComparisonData = {
  source,
  counts: {
    questions: { changed: 1, added: 1, removed: 0, moved: 0 },
    sections: none,
    settings: 1,
  },
  is_anonymity_removed: true,
  settings: [
    {
      part: 'is_anonymous',
      status: 'changed',
      old: { lt: 'Taip', en: 'Yes' },
      new: { lt: 'Ne', en: 'No' },
    },
  ],
  sections: [
    {
      id: 'sec-1',
      status: 'same',
      is_moved: false,
      source,
      title: { lt: 'Dėstymo kokybė', en: 'Teaching quality' },
      changes: [],
      questions: [
        {
          id: 'q-1',
          status: 'changed',
          is_moved: false,
          source,
          code: 'K1',
          type: SurveyQuestionType.SingleChoice,
          text: { lt: 'Kaip vertini paskaitų aiškumą?', en: 'How clear were the lectures?' },
          changes: [
            {
              part: 'question',
              status: 'changed',
              old: { lt: 'Kaip vertini paskaitas?', en: 'How do you rate lectures?' },
              new: { lt: 'Kaip vertini paskaitų aiškumą?', en: 'How clear were the lectures?' },
            },
          ],
        },
        {
          id: 'q-2',
          status: 'added',
          is_moved: false,
          source: null,
          code: 'K2',
          type: SurveyQuestionType.LongText,
          text: { lt: 'Ką pasiūlytum patobulinti?', en: 'What would you improve?' },
          changes: [],
        },
      ],
    },
  ],
};

/** Diff view comparing a survey's settings, sections and questions against its originating template version. */
const meta = preview.meta({
  title: 'Admin/Surveys/Survey comparison',
  component: SurveyComparisonView,
  globals: { surface: 'admin' },
  args: {
    comparison: comparisonWithChanges,
    questionTypes: ALL_QUESTION_TYPES,
  },
});

export default meta;

export const WithChanges = meta.story();

export const Identical = meta.story({
  args: {
    comparison: {
      source,
      counts: { questions: none, sections: none, settings: 0 },
      is_anonymity_removed: false,
      settings: [],
      sections: [
        {
          id: 'sec-1',
          status: 'same',
          is_moved: false,
          source,
          title: { lt: 'Dėstymo kokybė', en: 'Teaching quality' },
          changes: [],
          questions: [
            {
              id: 'q-1',
              status: 'same',
              is_moved: false,
              source,
              code: 'K1',
              type: SurveyQuestionType.SingleChoice,
              text: { lt: 'Kaip vertini paskaitas?', en: 'How do you rate lectures?' },
              changes: [],
            },
          ],
        },
      ],
    },
  },
});

export const DarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});
