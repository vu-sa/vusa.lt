import preview from '#storybook/preview';
import { ALL_QUESTION_TYPES } from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { formStage } from '@/mocks/formStory';
import { SurveyQuestionType } from '@/Types/enums';

import SurveyResultsTab from './SurveyResultsTab.vue';
import type { SurveyResultsData } from './types';

const sampleResults: SurveyResultsData = {
  is_available: true,
  completed: 42,
  fetched_at: '2026-09-20T10:30:00Z',
  sections: [
    {
      id: 'sec-1',
      title: 'Dėstymo kokybė',
      questions: [
        {
          id: 'q-1',
          code: 'K1',
          type: SurveyQuestionType.SingleChoice,
          text: 'Kaip vertini paskaitų aiškumą?',
          shown: 42,
          answered: 40,
          choices: [
            { code: 'A1', label: 'Puikiai', count: 22 },
            { code: 'A2', label: 'Gerai', count: 14 },
            { code: 'A3', label: 'Reikia tobulinti', count: 4 },
          ],
          average: null,
          median: null,
          min: null,
          max: null,
          rows: [],
          texts: [],
          text_total: 0,
        },
        {
          id: 'q-2',
          code: 'K2',
          type: SurveyQuestionType.LikertMatrix,
          text: 'Įvertink šiuos dalyko aspektus',
          shown: 42,
          answered: 38,
          choices: [],
          average: null,
          median: null,
          min: null,
          max: null,
          rows: [
            {
              code: 'R1',
              label: 'Dėstytojo pasiruošimas',
              answered: 38,
              average: 4.4,
              median: 5,
              choices: [
                { code: '1', label: 'Visiškai nesutinku', count: 1 },
                { code: '2', label: 'Nesutinku', count: 2 },
                { code: '3', label: 'Neutralu', count: 4 },
                { code: '4', label: 'Sutinku', count: 10 },
                { code: '5', label: 'Visiškai sutinku', count: 21 },
              ],
            },
            {
              code: 'R2',
              label: 'Vertinimo aiškumas',
              answered: 37,
              average: 3.9,
              median: 4,
              choices: [
                { code: '1', label: 'Visiškai nesutinku', count: 2 },
                { code: '2', label: 'Nesutinku', count: 4 },
                { code: '3', label: 'Neutralu', count: 7 },
                { code: '4', label: 'Sutinku', count: 11 },
                { code: '5', label: 'Visiškai sutinku', count: 13 },
              ],
            },
          ],
          texts: [],
          text_total: 0,
        },
      ],
    },
  ],
};

/** Live survey statistics and response browser fetched on demand from LimeSurvey. */
const meta = preview.meta({
  title: 'Admin/Surveys/Survey results',
  component: SurveyResultsTab,
  globals: { surface: 'admin' },
  decorators: [
    formStage({
      apiRoutes: {
        'surveys.results.index': { success: true, data: sampleResults },
      },
    }),
  ],
  parameters: {
    docs: { story: { inline: false, height: '640px' } },
  },
  args: {
    surveyId: 'survey-1',
    isAnonymous: true,
    questionTypes: ALL_QUESTION_TYPES,
    stats: { completed: 42, incomplete: 8, total: 50 },
  },
});

export default meta;

export const Statistics = meta.story();

export const TooFewResponses = meta.story({
  parameters: {
    apiRoutes: {
      'surveys.results.index': { success: true, data: { is_available: false, minimum: 5 } },
    },
  },
  args: {
    stats: { completed: 2, incomplete: 1, total: 3 },
  },
});

export const DarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});
