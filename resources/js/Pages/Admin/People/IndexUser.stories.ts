import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStates,
  collectionStory,
  databaseCollection,
  paginated,
  userRows,
  userTrash,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexUser from './IndexUser.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  reader: collectionStates.reader,
  trash: collectionStates.trash,
};

type State = keyof typeof states;

const rows = (state: State) => (state === 'trash' ? userTrash : state === 'empty' ? [] : userRows);

/**
 * Staff use this collection to find organisation members, review their duty history and merge duplicate accounts.
 * Open a member record to inspect or edit one person's assignments.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexUser, {
    routeName: 'users.index',
    collection: 'users',
    entity: 'user',
    states,
    initial: 'results',
    trashRows: userTrash,
    props: (state) => ({
      users: paginated(rows(state)),
      deletedCount: userTrash.length,
    }),
    routes: (state) =>
      databaseCollection('users', rows(state), (row) => ({
        membership: row.is_current ? 'current' : 'former',
      })),
  }),
  title: 'Admin/People/Member list',
  component: IndexUser as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
