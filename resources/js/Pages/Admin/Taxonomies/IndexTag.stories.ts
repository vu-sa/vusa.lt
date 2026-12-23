import preview from '#storybook/preview';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { tags, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import IndexTag from './IndexTag.vue';

/** Tags and topics for news and events. */
const meta = preview.meta({
  ...pageForm({ pageProps: { auth: { ...defaultPageProps().auth, can: { index: {}, create: { tag: true }, forceDelete: {} } } } }),
  title: 'Admin/Forms/Types and categories/Tag list',
  component: IndexTag,
  globals: { surface: 'admin' },
  args: {
    abilities: { update: true, delete: true },
    tags: {
      data: tags.map(tag => ({ ...tag, name: text(tag.name), ...timestamps })) as never,
      meta: { total: 2, per_page: 50, current_page: 1, last_page: 1 },
    },
    deletedCount: 0,
  },
});

export default meta;

export const List = meta.story();
