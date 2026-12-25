import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import LinkProblemSheet from './LinkProblemSheet.vue';

/** Connects a problem to a goal. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(LinkProblemSheet, 'Susieti problemą'),
  title: 'Admin/Forms/Representation/Link problem',
  component: LinkProblemSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    goalId: 'goal-1',
    options: [{ id: 'problem-1', title: 'Trūksta vietų bibliotekoje', tenant: 'VU SA MIF' }],
  },
});

export default meta;

export const Default = meta.story();

export const Loading = meta.story({ args: { options: undefined } });
