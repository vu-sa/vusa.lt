import preview from '#storybook/preview';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { eventTypes, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import IndexEventType from './IndexEventType.vue';

/** Kinds of calendar event; a stopped one is muted. */
const meta = preview.meta({
  ...pageForm({ pageProps: { auth: { ...defaultPageProps().auth, can: { index: {}, create: { eventType: true }, forceDelete: {} } } } }),
  title: 'Admin/Collections/Types and categories/Event types',
  component: IndexEventType,
  globals: { surface: 'admin' },
  argTypes: {
    eventTypes: { control: false },
  },
  args: {
    abilities: { update: true, delete: true, restore: true },
    eventTypes: {
      data: eventTypes.map((type, index) => ({ ...type, name: text(type.name), is_active: index < 2, ...timestamps })) as never,
      meta: { total: 3, per_page: 50, current_page: 1, last_page: 1, from: 1, to: 3 },
    },
    deletedCount: 0,
  },
});

export default meta;

export const List = meta.story();
