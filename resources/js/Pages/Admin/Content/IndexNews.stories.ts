import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStates,
  collectionStory,
  newsRows,
  newsTrash,
  searchCollection,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexNews from './IndexNews.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  noMatch: collectionStates.noMatch,
  reader: collectionStates.reader,
  loading: collectionStates.loading,
  trash: collectionStates.trash,
};

type State = keyof typeof states;

/**
 * Website editors use this collection to find, preview and change the publication status of articles.
 * Open the news form to edit an article or the public archive to read published news.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexNews, {
    routeName: 'news.index',
    collection: 'news',
    entity: 'news',
    states,
    initial: 'results',
    trashRows: newsTrash,
    props: (state) => ({ canBulkEdit: state !== 'reader', deletedCount: newsTrash.length }),
    routes: (state) => searchCollection('news', newsRows, state, newsTrash),
  }),
  title: 'Admin/Content/News list',
  component: IndexNews as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Loading = meta.story({ args: { state: 'loading' } });
export const Empty = meta.story({ args: { state: 'empty' } });
export const NoMatch = meta.story({ args: { state: 'noMatch' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
