import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  agendaRows,
  collectionStates,
  collectionStory,
  searchCollection,
  tenantScope,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexAgendaItem from './IndexAgendaItem.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  noMatch: collectionStates.noMatch,
  reader: collectionStates.reader,
  loading: collectionStates.loading,
};

type State = keyof typeof states;

/**
 * Representatives use this admin collection to find agenda items across meetings.
 * Open a meeting record to work through the agenda for one sitting.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexAgendaItem, {
    routeName: 'agendaItems.index',
    collection: 'agenda_items',
    entity: 'meeting',
    states,
    initial: 'results',
    props: (state) => ({
      defaultTenantShortnames: state === 'empty' ? [] : tenantScope.defaultTenantShortnames,
    }),
    routes: (state) => searchCollection('agenda_items', agendaRows, state),
  }),
  title: 'Admin/Meetings/Agenda item list',
  component: IndexAgendaItem as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Loading = meta.story({ args: { state: 'loading' } });
export const Empty = meta.story({ args: { state: 'empty' } });
export const NoMatch = meta.story({ args: { state: 'noMatch' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
