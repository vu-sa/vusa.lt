import preview from '#storybook/preview';
import { dutyTypes, institutionTypes, responsibilities } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import EditSystemPurposesSettings from './EditSystemPurposesSettings.vue';

/** Which responsibility and duty type stands for each system role. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Settings/System purposes',
  component: EditSystemPurposesSettings,
  globals: { surface: 'admin' },
  argTypes: {
    purposes: { control: false },
    dutyTypes: { control: false },
    boardTypeId: { control: false },
  },
  args: {
    canEdit: true,
    purposes: [
      {
        key: 'reservation_handling',
        label: 'Rezervacijų administravimas',
        drives: 'Gauna pranešimus apie naujas rezervacijas.',
        responsibility_id: 'role-1',
      },
    ],
    responsibilities,
    dutyTypes: [
      {
        key: 'coordinator',
        label: 'Koordinatoriai',
        drives: 'Rodomi viešuose kontaktuose.',
        type_id: 3,
        effective_type_id: 3,
      },
    ],
    dutyTypeOptions: dutyTypes,
    boardTypeId: 5,
    institutionTypeOptions: institutionTypes,
  },
});

export default meta;

export const Default = meta.story();

export const ReadOnly = meta.story({ args: { canEdit: false } });
