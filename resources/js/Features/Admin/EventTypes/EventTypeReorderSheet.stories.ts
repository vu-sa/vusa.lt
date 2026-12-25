import preview from '#storybook/preview';
import { eventTypes } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import EventTypeReorderSheet from './EventTypeReorderSheet.vue';

/** Order in which event types are offered. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(EventTypeReorderSheet, 'Keisti tvarką'),
  title: 'Admin/Forms/Types and categories/Event type order',
  component: EventTypeReorderSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    eventTypes,
  },
});

export default meta;

export const Default = meta.story();
