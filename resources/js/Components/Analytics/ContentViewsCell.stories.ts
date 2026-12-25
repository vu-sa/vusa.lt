import preview from '#storybook/preview';

import ContentViewsCell from './ContentViewsCell.vue';

/** 30-day views in the news, pages and events lists. The column starts hidden. */
const meta = preview.meta({
  title: 'Admin/Statistics/Embedded/Views column',
  component: ContentViewsCell,
  globals: { surface: 'admin' },
  args: { state: { status: 'ready', views: 634 } },
  decorators: [() => ({ template: '<div class="w-28 p-4 text-sm"><story /></div>' })],
});

export default meta;

export const Count = meta.story();

/** Outside the site's most visited pages, so unknown rather than zero. */
export const Unknown = meta.story({ args: { state: { status: 'ready', views: null } } });

export const Loading = meta.story({ args: { state: { status: 'loading' } } });
