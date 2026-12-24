import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { topicEvents, topicItem, topicNews, topicPages } from '@/mocks/publicContentFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import TopicPage from './TopicPage.vue';

type State = 'all' | 'oneSection' | 'empty';

const pageConfig = publicPage({ component: 'Public/TopicPage' });

/** Topic aggregation page collecting pages, news and upcoming events tagged under one topic. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...pageConfig,
  title: 'Public/Pages/Topic',
  component: TopicPage as Component,
  globals: { surface: 'public' },
  argTypes: {
    state: { control: 'inline-radio', options: ['all', 'oneSection', 'empty'] },
  },
  args: { state: 'all' },
  parameters: {
    ...pageConfig.parameters,
    controls: { include: ['state'] },
  },
  render: renderPage<{ state: State }>(TopicPage, {
    props: ({ state }) => ({
      topic: topicItem,
      pages: state === 'all' ? topicPages : [],
      news: state === 'empty' ? [] : topicNews,
      events: state === 'all' ? topicEvents : [],
    }),
  }),
});

export default meta;

export const AllSections = meta.story();

export const OneSection = meta.story({
  args: { state: 'oneSection' },
});

export const Empty = meta.story({
  args: { state: 'empty' },
});

export const Phone = meta.story({ ...phoneStory });
