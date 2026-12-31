import preview from '#storybook/preview';
import type { SurveyComparisonData } from '@/Features/Admin/Surveys';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import SurveyDecisionDialog from './SurveyDecisionDialog.vue';

const none = { changed: 0, added: 0, removed: 0, moved: 0 };

const comparisonWithWarning: SurveyComparisonData = {
  source: { name: { lt: 'Metinė dėstymo kokybės apklausa', en: '' }, number: 2 },
  counts: { questions: { ...none, changed: 2, added: 1 }, sections: none, settings: 1 },
  is_anonymity_removed: true,
  settings: [],
  sections: [],
};

/** Reviewer dialog for approving or rejecting a submitted survey with optional comparison summary. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(SurveyDecisionDialog, 'Priimti sprendimą'),
  title: 'Admin/Surveys/Survey decision',
  component: SurveyDecisionDialog,
  globals: { surface: 'admin' },
  args: {
    open: false,
    surveyId: 'survey-1',
    surveyName: 'Rudens semestro dėstymo kokybės apklausa',
    submission: 1,
    initialDecision: 'approved',
    comparison: null,
  },
});

export default meta;

export const Approve = meta.story();

export const Reject = meta.story({
  args: { initialDecision: 'rejected' },
});

export const WithTemplateChanges = meta.story({
  args: { comparison: comparisonWithWarning },
});
