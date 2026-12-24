import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStates,
  collectionStory,
  institutionRows,
  institutionTrash,
  noMatchQuery,
  searchCollection,
  tenantScope,
  trashQuery,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexInstitution from './IndexInstitution.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  reader: collectionStates.reader,
  loading: collectionStates.loading,
  trash: collectionStates.trash,
};

type State = keyof typeof states;

const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexInstitution, {
    routeName: 'institutions.index',
    collection: 'institutions',
    entity: 'institution',
    states,
    initial: 'results',
    query: state => ({
      view: 'table',
      ...(state === 'empty' ? noMatchQuery : state === 'trash' ? trashQuery : {}),
    }),
    props: state => ({
      ...tenantScope,
      statusUpdateScope: { all: state !== 'reader', tenantIds: [] },
      deletedCount: institutionTrash.length,
      followedInstitutionIds: [institutionRows[1]!.id],
      ownInstitutionIds: [institutionRows[2]!.id],
      attentionInstitutionIds: [institutionRows[3]!.id],
      publicMeetingTypeIds: [1],
    }),
    routes: state => searchCollection('institutions', institutionRows, state, institutionTrash),
  }),
  title: 'Admin/Collections/Representation/Institutions',
  component: IndexInstitution as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Loading = meta.story({ args: { state: 'loading' } });
export const NoMatch = meta.story({ args: { state: 'empty' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
