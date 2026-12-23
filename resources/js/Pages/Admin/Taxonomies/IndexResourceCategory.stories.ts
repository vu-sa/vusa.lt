import preview from '#storybook/preview';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import IndexResourceCategory from './IndexResourceCategory.vue';

/** Categories that group reservable resources. */
const meta = preview.meta({
  ...pageForm({ pageProps: { auth: { ...defaultPageProps().auth, can: { index: {}, create: { resource: true }, forceDelete: {} } } } }),
  title: 'Admin/Collections/Types and categories/Resource categories',
  component: IndexResourceCategory,
  globals: { surface: 'admin' },
  argTypes: {
    resourceCategories: { control: false },
  },
  args: {
    abilities: { update: true, delete: true },
    resourceCategories: {
      data: [
        { id: 1, name: text('Garso technika', 'Sound equipment'), description: text('Kolonėlės, mikrofonai, pultai.'), icon: null, resources_count: 12, ...timestamps },
        { id: 2, name: text('Baldai', 'Furniture'), description: text('Stalai, kėdės ir palapinės.'), icon: null, resources_count: 5, ...timestamps },
      ] as never,
      meta: { total: 2, per_page: 50, current_page: 1, last_page: 1 },
    },
  },
});

export default meta;

export const List = meta.story();
