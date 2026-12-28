import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStates,
  collectionStory,
  databaseCollection,
  paginated,
  problemCategories,
  problemInstitutions,
  problemRows,
  problemTrash,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexProblem from './IndexProblem.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  reader: collectionStates.reader,
  trash: collectionStates.trash,
};

type State = keyof typeof states;

const rows = (state: State) =>
  state === 'trash' ? problemTrash : state === 'empty' ? [] : problemRows(state !== 'reader');

/**
 * Representatives use this collection to track reported student problems, filter by status or unit and preview details.
 * Open a problem record to update its progress, discuss it or link it to a goal.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexProblem, {
    routeName: 'problems.index',
    collection: 'problems',
    entity: 'problem',
    states,
    initial: 'results',
    trashRows: problemTrash,
    props: (state) => {
      const data = rows(state);

      return {
        data,
        meta: paginated(data).meta,
        categories: problemCategories,
        institutions: problemInstitutions,
        showDeleted: state === 'trash',
        deletedCount: problemTrash.length,
      };
    },
    routes: (state) =>
      databaseCollection('problems', rows(state), (row) => ({
        status: row.status,
        category: row.categories.map((category) => String(category.id)),
        'tenant.id': String(row.tenant_id),
      })),
  }),
  title: 'Admin/Goals and problems/Problem list',
  component: IndexProblem as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
