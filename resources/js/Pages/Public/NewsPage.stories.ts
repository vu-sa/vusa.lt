import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import {
  article,
  articleTranslationUrl,
  relatedArticles,
  sparseArticle,
  withDirectorySettings,
} from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import NewsPage from './NewsPage.vue';

type State = 'published' | 'sparse';
const page = publicPage({
  component: 'Public/NewsPage',
  pageProps: { otherLangURL: articleTranslationUrl },
});

/**
 * Readers open an article from the public news archive to read its published content.
 * Use the archive to browse or search across articles.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/News/Article page',
  component: NewsPage as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'inline-radio', options: ['published', 'sparse'] } },
  args: { state: 'published' },
  render: withDirectorySettings(
    renderPage<{ state: State }>(NewsPage, {
      props: ({ state }) => ({
        article: state === 'sparse' ? sparseArticle : article,
        relatedArticles: state === 'sparse' ? [] : relatedArticles,
        resolvedParts: {},
      }),
    }),
    ({ state }) => ({
      pageProps: { otherLangURL: state === 'sparse' ? null : articleTranslationUrl },
    }),
  ),
});

export default meta;

export const Published = meta.story();
export const Sparse = meta.story({
  args: { state: 'sparse' },
  parameters: { pageProps: { otherLangURL: null } },
});
export const Phone = meta.story({ ...phoneStory });
