import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';

import CadenceRowForm from './CadenceRowForm.vue';

/** Start and end of a term, edited in place in a list. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin/Institutions/Cadence form',
  component: CadenceRowForm,
  globals: { surface: 'admin' },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: { modelValue: { start_date: '2026-07-01', end_date: '2027-06-30' } },
});

/** A boundary taken from a meeting of the institution. */
export const FromMeeting = meta.story({
  args: {
    modelValue: {
      start_date: '2026-06-12',
      end_date: '2027-06-11',
      start_meeting_id: 'meeting-1',
      end_meeting_id: null,
    },
    institutionId: 'inst-1',
    anchors: {
      start: {
        id: 'meeting-1',
        title: 'Rinkiminis posėdis',
        start_time: '2026-06-12T15:00:00Z',
        institution_id: 'inst-1',
      },
      end: null,
    },
  },
});

export const BothFromMeetings = FromMeeting.extend({
  args: {
    modelValue: {
      start_date: '2026-06-12',
      end_date: '2027-06-11',
      start_meeting_id: 'meeting-1',
      end_meeting_id: 'meeting-2',
    },
    anchors: {
      start: {
        id: 'meeting-1',
        title: 'Rinkiminis posėdis',
        start_time: '2026-06-12T15:00:00Z',
        institution_id: 'inst-1',
      },
      end: {
        id: 'meeting-2',
        title: 'Ataskaitinis posėdis',
        start_time: '2027-06-11T14:00:00Z',
        institution_id: 'inst-1',
      },
    },
  },
});

/** The meeting of another body is named, since its title alone would mislead. */
export const AnotherBodysMeeting = FromMeeting.extend({
  args: {
    modelValue: {
      start_date: '2026-05-16',
      end_date: '2027-05-15',
      start_meeting_id: 'meeting-3',
      end_meeting_id: null,
    },
    anchors: {
      start: {
        id: 'meeting-3',
        title: 'Ataskaitinė-rinkiminė konferencija',
        start_time: '2026-05-16T07:00:00Z',
        institution_id: 'inst-conference',
        institution_name: 'VU SA konferencija',
      },
      end: null,
    },
  },
});

/** The server refuses dates that another cadence already covers. */
export const Overlapping = Edit.extend({
  args: { errors: { start_date: 'Persidengia su kadencija 2025-07-01 – 2026-07-31.' } },
});

export const Saving = Edit.extend({ args: { processing: true } });
