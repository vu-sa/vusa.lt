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
  reader: collectionStates.reader,
  trash: collectionStates.trash,
};

type State = keyof typeof states;

const rows = (state: State) => state === 'trash' ? bannerTrash : state === 'empty' ? [] : bannerRows;

const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexBanner, {
    routeName: 'banners.index',
    collection: 'banners',
    entity: 'banner',
    states,
    initial: 'results',
    rememberedSort: 'title:asc',
    props: state => ({ banners: paginated(rows(state)), showDeleted: state === 'trash', deletedCount: bannerTrash.length }),
    routes: state => databaseCollection('banners', state === 'loading' ? 'pending' : state === 'trash' ? bannerTrash : bannerRows, row => ({ is_active: String(row.is_active) })),
  }),
  title: 'Admin/Collections/Content/Banners',
  component: IndexBanner as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Refreshing = meta.story({ args: { state: 'loading' } });
export const NoMatch = meta.story({ args: { state: 'empty' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
