import { expect } from 'storybook/test';

import preview from '#storybook/preview';
import { dutyTypes, institutionTypes, responsibilities, tenants, text } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import {
  LearningAudienceType,
  LearningImportance,
  LearningStage,
  LearningStepArea,
  LearningStepKind,
} from '@/Types/enums';

import LearningStepForm from './LearningStepForm.vue';

/** One step of a representative’s learning path. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Learning and wiki/Learning step form',
  component: LearningStepForm,
  globals: { surface: 'admin' },
  argTypes: {
    step: { control: false },
  },
  args: {
    audienceTypes: Object.values(LearningAudienceType),
    canTargetEverywhere: true,
    tenants,
    institutionTypes,
    dutyTypes,
    responsibilities,
  },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: {
    step: {
      id: 'step-1',
      title: text('Susipažink su institucijos nuostatais', 'Read the institution’s regulations'),
      description: text('<p>Juose rasi, kaip priimami sprendimai.</p>'),
      action_label: text('Atidaryti nuostatus', 'Open the regulations'),
      action_url: text('https://www.vusa.lt/nuostatai', ''),
      kind: LearningStepKind.Action,
      area: LearningStepArea.Representation,
      audiences: [
        {
          id: 'audience-1',
          type: LearningAudienceType.DutyType,
          source_id: '1',
          tenant_id: null,
          importance: LearningImportance.Essential,
          stage: LearningStage.BeforeStart,
          order: 0,
          label: 'Pareigybės tipas: Studentų atstovai',
        },
      ],
      order: 1,
      is_active: true,
      is_system: false,
    },
    canDelete: true,
  },
});

/** A setup step has no stage; the place is one question. */
export const SetupStep = meta.story({
  play: async ({ canvas, userEvent }) => {
    await userEvent.click(await canvas.findByTestId('step-place-setup'));
    await expect(canvas.getByTestId('step-place-setup')).toHaveAttribute('aria-pressed', 'true');
  },
});
