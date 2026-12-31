import preview from '#storybook/preview';
import {
  ALL_QUESTION_TYPES,
  makeTemplateChoice,
} from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import SurveyTemplatePickerDialog from './SurveyTemplatePickerDialog.vue';

/** Dialog for inserting published question or section templates into a survey editor. */
const meta = preview.meta({
  ...sheetForm({
    apiRoutes: {
      'surveyTemplates.choices': {
        success: true,
        data: [
          makeTemplateChoice({
            id: 'tpl-1',
            name: 'Dėstymo aiškumo vertinimas',
            category: 'Studijų kokybė',
          }),
          makeTemplateChoice({
            id: 'tpl-2',
            name: 'Atviras grįžtamasis ryšys',
            category: 'Studijų kokybė',
          }),
          makeTemplateChoice({ id: 'tpl-3', name: 'Studijų programa', category: null }),
        ],
      },
    },
  }),
  ...overlayStory(SurveyTemplatePickerDialog, 'Pridėti iš šablono'),
  title: 'Admin/Surveys/Survey template picker',
  component: SurveyTemplatePickerDialog,
  globals: { surface: 'admin' },
  args: {
    open: false,
    context: { surveyId: 'survey-1' },
    allowedKinds: ['question', 'section'],
    questionTypes: ALL_QUESTION_TYPES,
    locale: 'lt',
  },
});

export default meta;

export const Default = meta.story();

export const Empty = meta.story({
  parameters: {
    apiRoutes: {
      'surveyTemplates.choices': { success: true, data: [] },
    },
  },
});
