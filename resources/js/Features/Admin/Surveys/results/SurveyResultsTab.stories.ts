import { trans as $t } from 'laravel-vue-i18n';
import { expect, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { ALL_QUESTION_TYPES } from '@/Features/Admin/Surveys/__tests__/testFixtures';
import type { ApiRoutes } from '@/mocks/emptyApi';
import { formStage } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';
import { SurveyQuestionType } from '@/Types/enums';

import SurveyResultsTab from './SurveyResultsTab.vue';
import type { SurveyResponseResult, SurveyResultsData } from './types';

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

const individualAnswers = [
  'Aiškūs paskaitų pavyzdžiai',
  'Daugiau laiko diskusijoms',
  'Naudingos praktinės užduotys',
];
let responseTotal = 2;

export const IndividualResponses = meta.story({
  beforeEach: () => {
    responseTotal = 2;
  },
  args: { stats: null },
  parameters: {
    apiRoutes: {
      'surveys.results.index': () => ({
        success: true,
        data: { ...sampleResults, completed: responseTotal },
      }),
      'surveys.results.show': (_request, url) => {
        const position = Number(url.searchParams.get('position'));
        const data: SurveyResponseResult = {
          is_available: true,
          position,
          total: responseTotal,
          submitted_at: null,
          sections: [
            {
              id: 'sec-1',
              title: 'Dėstymo kokybė',
              questions: [
                {
                  id: 'q-1',
                  code: 'K1',
                  text: 'Kas padėtų mokytis?',
                  shown: true,
                  answers: [{ label: null, value: individualAnswers[position - 1]! }],
                },
              ],
            },
          ],
        };
        return { success: true, data };
      },
    } satisfies ApiRoutes,
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(
      await canvas.findByRole('radio', { name: $t('surveys.results.responses') }),
    );
    await expect(await canvas.findByText(individualAnswers[0]!)).toBeVisible();
    await userEvent.click(canvas.getByTestId('next-response'));
    await expect(await canvas.findByText(individualAnswers[1]!)).toBeVisible();
    await expect(canvas.getByTestId('next-response')).toBeDisabled();

    responseTotal = 3;
    await userEvent.click(canvas.getByTestId('refresh-results'));
    await waitFor(() => expect(canvas.getByTestId('next-response')).toBeEnabled());
    await userEvent.click(canvas.getByTestId('next-response'));
    await expect(await canvas.findByText(individualAnswers[2]!)).toBeVisible();
  },
});
