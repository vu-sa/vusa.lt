import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  bannerRows,
  bannerTrash,
  collectionStates,
  collectionStory,
  databaseCollection,
  paginated,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexBanner from './IndexBanner.vue';

const states = {
  results: collectionStates.results,
  loading: 'Atnaujinama',
  empty: collectionStates.empty,
  noMatch: collectionStates.noMatch,
  reader: collectionStates.reader,
  trash: collectionStates.trash,
};

type State = keyof typeof states;

const rows = (state: State) =>
  state === 'trash' ? bannerTrash : state === 'empty' ? [] : bannerRows;

/**
 * Website editors use this collection to find partner banners and change which ones appear.
 * Open the banner form to edit its image or destination.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexBanner, {
    routeName: 'banners.index',
    collection: 'banners',
    entity: 'banner',
    states,
    initial: 'results',
    trashRows: bannerTrash,
    rememberedSort: 'title:asc',
    props: (state) => ({
      banners: paginated(state === 'noMatch' ? [] : rows(state)),
      showDeleted: state === 'trash',
      deletedCount: bannerTrash.length,
    }),
    routes: (state) =>
      databaseCollection('banners', state === 'loading' ? 'pending' : rows(state), (row) => ({
        is_active: String(row.is_active),
      })),
  }),
  title: 'Admin/Content/Banner list',
  component: IndexBanner as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Refreshing = meta.story({ args: { state: 'loading' } });
export const Empty = meta.story({ args: { state: 'empty' } });
export const NoMatch = meta.story({ args: { state: 'noMatch' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
