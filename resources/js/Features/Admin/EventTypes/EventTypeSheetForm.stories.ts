import preview from '#storybook/preview';
import { text, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import EventTypeSheetForm from './EventTypeSheetForm.vue';

/** Kind of calendar event. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(EventTypeSheetForm, 'Atidaryti formą'),
  title: 'Admin/Types and categories/Event type form',
  component: EventTypeSheetForm,
  globals: { surface: 'admin' },
  args: {
    open: false,
    eventType: null,
  },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: {
    eventType: {
      id: 1,
      name: text('Stovykla', 'Camp'),
      slug: 'stovykla',
      description: text('Kelių dienų išvyka.', 'A trip of several days.'),
      is_active: true,
      ...timestamps,
    } as never,
  },
});
