import preview from '#storybook/preview';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { eventTypes, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import IndexEventType from './IndexEventType.vue';

/** Kinds of calendar event; a stopped one is muted. */
const meta = preview.meta({
  ...pageForm({
    pageProps: {
      auth: {
        ...defaultPageProps().auth,
        can: { index: {}, create: { eventType: true }, forceDelete: {} },
      },
    },
  }),
  title: 'Admin/Types and categories/Event type list',
  component: IndexEventType,
  globals: { surface: 'admin' },
  argTypes: {
    eventTypes: { control: false },
  },
  args: {
    abilities: { update: true, delete: true, restore: true },
    eventTypes: eventTypes.map((type, index) => ({
      ...type,
      name: text(type.name),
      is_active: index < 2,
      ...timestamps,
    })) as never,
    deletedCount: 0,
  },
});

export default meta;

export const List = meta.story();
