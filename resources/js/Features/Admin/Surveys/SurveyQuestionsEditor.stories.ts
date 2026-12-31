import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import {
  ALL_QUESTION_TYPES,
  makeServerQuestion,
  makeServerSection,
  makeTemplateChoice,
  makeTemplateVersion,
  TEST_SCALES,
} from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { formStage } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { SurveyQuestionType } from '@/Types/enums';

import { SurveyEditorHarness } from './__tests__/surveyEditorHarness';
import { clearStoredDraft } from './surveyDraftStorage';

const sampleSections = [
  makeServerSection({
    id: 'sec-1',
    title: { lt: 'Dėstymo kokybė', en: 'Teaching quality' },
    intro: { lt: 'Įvertink rudens semestro paskaitas ir seminarus.', en: '' },
    questions: [
      makeServerQuestion({
        id: 'q-1',
        title: 'K1',
        type: SurveyQuestionType.YesNo,
        is_required: true,
        question: {
          lt: 'Ar lankei bent pusę paskaitų?',
          en: 'Did you attend at least half of the lectures?',
        },
      }),
      makeServerQuestion({
        id: 'q-2',
        title: 'K2',
        type: SurveyQuestionType.LikertMatrix,
        question: { lt: 'Įvertink šiuos dalyko aspektus', en: 'Rate the following aspects' },
        options: TEST_SCALES.scales[0]!.points,
        rows: [
          { code: 'R1', label: { lt: 'Dėstytojo pasiruošimas', en: 'Lecturer preparation' } },
          { code: 'R2', label: { lt: 'Vertinimo aiškumas', en: 'Grading clarity' } },
        ],
        visible_if: {
          match: 'all',
          rules: [{ question_id: 'q-1', row: null, operator: 'is', value: 'Y' }],
        },
      }),
    ],
  }),
];

/** Section and question editor supporting multilingual text, visibility rules, routing and reordering. */
const meta = preview.meta({
  title: 'Admin/Surveys/Survey questions editor',
  component: SurveyEditorHarness,
  globals: { surface: 'admin' },
  decorators: [formStage()],
  parameters: {
    docs: { story: { inline: false, height: '640px' } },
  },
  args: {
    saveUrl: '/mocked-route/surveys.syncQuestions',
    draftKey: 'story-survey-1',
    pickerContext: { surveyId: 'survey-1' },
    initialSections: sampleSections,
    questionTypes: ALL_QUESTION_TYPES,
    scales: TEST_SCALES,
    editable: true,
    kind: 'survey',
  },
});

export default meta;

export const Editable = meta.story();

export const ReadOnly = meta.story({
  args: { editable: false },
});

export const AddAndReorder = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(canvas.getByTestId('add-question'));
    await expect(canvas.getAllByTestId('editable-question-item')).toHaveLength(3);
    await userEvent.click(canvas.getByTestId('toggle-reorder'));
    await expect(canvas.getAllByTestId('reorder-question-item')).toHaveLength(3);
  },
});

export const AuthoringPhone = meta.story({
  ...phoneStory,
  beforeEach: ({ args }) => clearStoredDraft(args.draftKey),
  args: {
    draftKey: 'story-survey-phone',
    initialSections: [
      ...sampleSections,
      makeServerSection({
        id: 'sec-2',
        title: { lt: 'Papildomi klausimai', en: 'Follow-up questions' },
        questions: [makeServerQuestion({ id: 'q-3', title: 'K3' })],
      }),
    ],
  },
  parameters: {
    ...phoneStory.parameters,
    apiRoutes: {
      'surveyTemplates.choices': { success: true, data: [makeTemplateChoice()] },
      'surveyTemplates.versions.show': { success: true, data: makeTemplateVersion() },
    },
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const section = within(canvas.getAllByTestId('survey-section-band')[0]!);
    await userEvent.click(section.getByTestId('open-template-picker'));
    const picker = within(await screen.findByTestId('template-picker-dialog'));
    await userEvent.click(await picker.findByTestId('template-choice-tpl-1'));

    await waitFor(() =>
      expect(screen.queryByTestId('template-picker-dialog')).not.toBeInTheDocument(),
    );
    await expect(section.getAllByTestId('editable-question-item')).toHaveLength(3);

    await userEvent.click(section.getByTestId('toggle-section-routing'));
    const routing = within(section.getByTestId('section-routing-panel'));
    await userEvent.click(routing.getByTestId('section-branching-checkbox'));
    const decider = routing.getByTestId('section-decider-select');
    const inserted = within(decider).getByRole('option', {
      name: /Kaip vertini kursą|How do you rate the course/,
    });
    await userEvent.selectOptions(decider, inserted);
    const branch = within(routing.getAllByTestId('section-branch-row')[0]!).getByRole('combobox');
    await userEvent.selectOptions(branch, 'end');

    await expect(branch).toHaveValue('end');
  },
});
