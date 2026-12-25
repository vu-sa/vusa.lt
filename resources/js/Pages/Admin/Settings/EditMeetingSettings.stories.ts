import preview from '#storybook/preview';
import { institutionTypes } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import EditMeetingSettings from './EditMeetingSettings.vue';

/** Institution types whose meetings are public. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/Settings/Meetings',
  component: EditMeetingSettings,
  globals: { surface: 'admin' },
  argTypes: {
    selected_type_ids: { control: false },
  },
  args: {
    canEdit: true,
    selected_type_ids: [2],
    available_types: institutionTypes,
  },
});

export default meta;

export const Default = meta.story();

export const ReadOnly = meta.story({ args: { canEdit: false } });
