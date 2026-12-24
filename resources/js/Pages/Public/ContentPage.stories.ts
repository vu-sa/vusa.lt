import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import {
  contentPageResolvedParts,
  defaultContentPage,
  longTitleContentPage,
  wideContentPage,
} from '@/mocks/publicContentFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ContentPage from './ContentPage.vue';

type State = 'default' | 'fullWidth' | 'longTitle';

const pageConfig = publicPage({ component: 'Public/ContentPage' });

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
      navigationItemId: 0,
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
