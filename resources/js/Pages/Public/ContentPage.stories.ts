import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import {
  contentPageResolvedParts,
  defaultContentPage,
  longTitleContentPage,
  wideContentPage,
} from '@/mocks/publicContentFixtures';
import { publicPageProps } from '@/mocks/publicPageProps';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ContentPage from './ContentPage.vue';

type State = 'default' | 'fullWidth' | 'longTitle';

const SUPPORT_NAV_ITEM_ID = 22;

const contentPageNavigation = publicPageProps().mainNavigation.map(item =>
  item.name === 'Studijos ir mokslas'
    ? {
        ...item,
        id: 20,
        parent_id: 0,
        links: item.links.map(column => column.map(link =>
          link.url === '/lt/finansine-parama'
            ? { ...link, id: SUPPORT_NAV_ITEM_ID, parent_id: 20 }
            : link)),
      }
    : item);

const pageConfig = publicPage({
  component: 'Public/ContentPage',
  pageProps: { mainNavigation: contentPageNavigation },
});

/** Published content page with masthead, table of contents rail, child links and update footer. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...pageConfig,
  title: 'Public/Pages/Content page',
  component: ContentPage as Component,
  globals: { surface: 'public' },
  argTypes: {
    state: { control: 'inline-radio', options: ['default', 'fullWidth', 'longTitle'] },
  },
  args: { state: 'default' },
  parameters: {
    ...pageConfig.parameters,
    controls: { include: ['state'] },
  },
  render: renderPage<{ state: State }>(ContentPage, {
    props: ({ state }) => ({
      navigationItemId: state === 'default' ? SUPPORT_NAV_ITEM_ID : null,
      page: state === 'fullWidth'
        ? wideContentPage
        : state === 'longTitle'
          ? longTitleContentPage
          : defaultContentPage,
      resolvedParts: state === 'fullWidth' ? {} : contentPageResolvedParts,
    }),
  }),
});

export default meta;

export const WithContentsList = meta.story();

export const FullWidth = meta.story({
  args: { state: 'fullWidth' },
});

export const LongTitle = meta.story({
  args: { state: 'longTitle' },
});

export const Phone = meta.story({ ...phoneStory });
