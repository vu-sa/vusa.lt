import preview from '#storybook/preview';
import { pageForm } from '@/mocks/formStory';

import EditSeasonSettings from './EditSeasonSettings.vue';

/** Dates and limits of the Advent season. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/Settings/Season',
  component: EditSeasonSettings,
  globals: { surface: 'admin' },
  argTypes: {
    enabled: { control: false },
    starts_on: { control: false },
    tree_locks_on: { control: false },
    ends_on: { control: false },
    ornament_adjust_minutes: { control: false },
    ornament_cooldown_hours: { control: false },
  },
  args: {
    canEdit: true,
    enabled: true,
    starts_on: '11-29',
    tree_locks_on: '12-27',
    ends_on: '01-06',
    ornament_adjust_minutes: 15,
    ornament_cooldown_hours: 24,
  },
});

export default meta;

export const Default = meta.story();

export const ReadOnly = meta.story({ args: { canEdit: false } });
