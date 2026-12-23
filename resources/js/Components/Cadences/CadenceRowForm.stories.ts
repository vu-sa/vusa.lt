import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';

import CadenceRowForm from './CadenceRowForm.vue';

/** Start and end of a term, edited in place in a list. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin/Forms/People/Cadence',
  component: CadenceRowForm,
  globals: { surface: 'admin' },
  args: {

  },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({ args: { modelValue: { start_date: '2026-07-01', end_date: '2027-06-30' } } });

/** A boundary taken from a meeting of the institution. */
export const FromMeeting = meta.story({
  args: {
    modelValue: { start_date: '2026-06-12', end_date: '2027-06-11', start_meeting_id: 'meeting-1', end_meeting_id: null },
    institutionId: 'inst-1',
    anchors: { start: { id: 'meeting-1', title: 'Rinkiminis posėdis', start_time: '2026-06-12T15:00:00Z', institution_id: 'inst-1' }, end: null },
  },
});
