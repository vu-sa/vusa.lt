import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStates,
  collectionStory,
  pageRows,
  pageTrash,
  searchCollection,
  tenant,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexPages from './IndexPages.vue';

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
 * Website editors use this collection to find, preview and publish site pages.
 * Open the page form to change the content or the home page form to edit a unit's landing page.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexPages, {
    routeName: 'pages.index',
    collection: 'pages',
    entity: 'page',
    states,
    initial: 'results',
    trashRows: pageTrash,
    props: (state) => ({
      canBulkEdit: state !== 'reader',
      deletedCount: pageTrash.length,
      homepageTenants: state === 'reader' ? [] : [tenant],
    }),
    routes: (state) => searchCollection('pages', pageRows, state, pageTrash),
  }),
  title: 'Admin/Content/Page list',
  component: IndexPages as Component,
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
