import preview from '#storybook/preview';
import { people, text, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import StepSheetForm from './StepSheetForm.vue';

/** One thing done towards a goal or a problem. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(StepSheetForm, 'Atidaryti formą'),
  title: 'Admin/Goals and problems/Goal step form',
  component: StepSheetForm,
  globals: { surface: 'admin' },
  args: {
    open: false,
    parent: { type: 'goal', id: 'goal-1' },
    step: null,
    linkOptions: [{ id: 'problem-1', title: 'Trūksta vietų bibliotekoje' }],
  },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: {
    step: {
      id: 'step-1',
      title: text('Išsiųstas raštas dekanui', 'Letter sent to the dean'),
      description: text('Prašoma atidaryti papildomą skaityklą.'),
      happened_on: '2026-11-03',
      goal_id: 'goal-1',
      problem_id: 'problem-1',
      url: 'https://www.vusa.lt',
      performers: people,
      ...timestamps,
    },
  },
});
