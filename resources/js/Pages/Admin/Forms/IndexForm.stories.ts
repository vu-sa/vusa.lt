import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStates,
  collectionStory,
  databaseCollection,
  formRows,
  formTrash,
  paginated,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexForm from './IndexForm.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  reader: collectionStates.reader,
  trash: collectionStates.trash,
};

type State = keyof typeof states;

const rows = (state: State) =>
  state === 'trash' ? formTrash : state === 'empty' ? [] : formRows(state !== 'reader');

/**
 * Organisers use this collection to browse registration forms, see submission counts and open public links.
 * Open the form builder to edit a form's fields and publishing schedule.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexForm, {
    routeName: 'forms.index',
    collection: 'forms',
    entity: 'form',
    states,
    initial: 'results',
    trashRows: formTrash,
    props: (state) => ({
      forms: paginated(rows(state)),
      showDeleted: state === 'trash',
      deletedCount: formTrash.length,
      can: { create: state !== 'reader' },
    }),
    routes: (state) =>
      databaseCollection('forms', rows(state), (row) => ({
        'tenant.id': String(row.tenant.id),
      })),
  }),
  title: 'Admin/Registrations/Form list',
  component: IndexForm as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
