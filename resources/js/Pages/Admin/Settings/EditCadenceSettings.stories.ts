import preview from '#storybook/preview';
import { cadences } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import EditCadenceSettings from './EditCadenceSettings.vue';

/** Shared cadence dates and the settings actions that manage them. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Settings/Cadences',
  component: EditCadenceSettings,
  globals: { surface: 'admin' },
  args: { canEdit: true, cadences },
});

export default meta;

export const Default = meta.story();

export const ReadOnly = meta.story({ args: { canEdit: false } });
