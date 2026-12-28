import preview from '#storybook/preview';
import { text, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import TagSheetForm from './TagSheetForm.vue';
import { tagUsage } from './tagUsageFixture';

/** Tag or topic for news, pages and events. */
const meta = preview.meta({
  ...sheetForm({ apiData: tagUsage }),
  ...overlayStory(TagSheetForm, 'Atidaryti formą'),
  title: 'Admin/Types and categories/Tag form',
  component: TagSheetForm,
  globals: { surface: 'admin' },
  args: {
    open: false,
    tag: null,
  },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: {
    tag: {
      id: 1,
      name: text('Akademinė informacija', 'Academic information'),
      description: text('Studijų tvarka ir terminai.'),
      alias: 'akademine-informacija',
      is_topic: true,
      ...timestamps,
    },
  },
});

export const Phone = Edit.extend({ ...phoneStory });
