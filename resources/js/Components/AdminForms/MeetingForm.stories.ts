import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';
import { MeetingKind, MeetingType } from '@/Types/enums';

import MeetingForm from './MeetingForm.vue';

const meeting: InstanceType<typeof MeetingForm>['$props']['meeting'] = {
  id: '01K5K4HMGJMV7A1TX15BQVH4PC',
  start_time: '2026-09-28T14:30:00',
  type: MeetingType.InPerson,
  meeting_kind: null,
  inherited_meeting_kind: MeetingKind.Assembly,
  created_at: '2026-09-20T09:00:00.000Z',
  updated_at: '2026-09-20T09:00:00.000Z',
  description: { lt: 'Atstovų susitikimas', en: 'Representatives meeting' },
};

/** Sheet/page form for editing a meeting's own attributes (in-person, remote, or email). */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(MeetingForm, 'Redaguoti posėdį'),
  title: 'Admin/Forms/Representation/Meeting',
  component: MeetingForm,
  globals: { surface: 'admin' },
  args: { open: false, meeting },
});

export default meta;

export const InPerson = meta.story();

export const EmailMeeting = meta.story({
  args: {
    meeting: {
      ...meeting,
      type: MeetingType.Email,
    },
  },
});
