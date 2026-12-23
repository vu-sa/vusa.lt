import { spyOn } from 'storybook/test';

import preview from '#storybook/preview';
import { tagUsage } from '@/Features/Admin/Tags/tagUsageFixture';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { EMPTY_API_BODY } from '@/mocks/emptyApi';
import { tags, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import IndexTag from './IndexTag.vue';

const tagRows = tags.map(tag => ({
  ...tag,
  name: text(tag.name),
  description: text(),
  ...timestamps,
  deleted_at: null,
  public_url: tag.is_topic ? `/lt/tema/${tag.alias}` : null,
}));
const pagination = { total: tagRows.length, per_page: 50, current_page: 1, last_page: 1 };
const apiData: Record<string, unknown> = {
  '/mock/api.v1.admin.tags.index': { items: tagRows, ...pagination },
  '/mock/api.v1.admin.tags.usage': tagUsage,
};

/** Tags and topics for news and events. */
const meta = preview.meta({
  ...pageForm({ pageProps: { auth: { ...defaultPageProps().auth, can: { index: {}, create: { tag: true }, forceDelete: {} } } } }),
  title: 'Admin/Collections/Types and categories/Tags',
  component: IndexTag,
  globals: { surface: 'admin' },
  argTypes: {
    tags: { control: false },
  },
  args: {
    abilities: { update: true, delete: true },
    tags: {
      data: tagRows as never,
      meta: pagination,
    },
    deletedCount: 0,
  },
  render: args => ({
    components: { IndexTag },
    setup() {
      // The form stage owns the fetch spy and restores it on unmount.
      spyOn(window, 'fetch').mockImplementation((input) => {
        const { pathname } = new URL(input instanceof Request ? input.url : input, window.location.origin);
        return Promise.resolve(Response.json({ ...EMPTY_API_BODY, data: apiData[pathname] ?? EMPTY_API_BODY.data }));
      });
      return { args };
    },
    template: '<IndexTag v-bind="args" />',
  }),
});

export default meta;

export const List = meta.story();
