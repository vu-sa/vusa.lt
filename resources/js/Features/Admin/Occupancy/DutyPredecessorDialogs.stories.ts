import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import DutyPredecessorDialogs from './DutyPredecessorDialogs.vue';

/** Links the duty whose work this one took over, from the duty record's history. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(DutyPredecessorDialogs, 'Susieti ankstesnę pareigybę'),
  title: 'Admin/Forms/People/Link previous duty',
  component: DutyPredecessorDialogs,
  globals: { surface: 'admin' },
  args: { open: false, foldTarget: null, dutyId: 'duty-1', suggestedLinkDate: '2026-07-01' },
});

export default meta;

export const Link = meta.story();
