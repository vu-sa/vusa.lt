import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStates,
  collectionStory,
  databaseCollection,
  eventRows,
  eventTrash,
  eventTypes,
  paginated,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexCalendarEvents from './IndexCalendarEvents.vue';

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
  state === 'trash' ? eventTrash : state === 'empty' ? [] : eventRows;

/**
 * Website editors use this admin collection to find calendar entries, preview events and manage publication.
 * Visitors looking for events use the public calendar.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexCalendarEvents, {
    routeName: 'calendar.index',
    collection: 'calendar',
    entity: 'calendar',
    states,
    initial: 'results',
    trashRows: eventTrash,
    rememberedSort: 'date:asc',
    sharedProps: () => ({ eventTypes }),
    props: (state) => ({
      calendar: paginated(state === 'noMatch' ? [] : rows(state)),
      eventTypes,
      deletedCount: eventTrash.length,
    }),
    routes: (state) =>
      databaseCollection('calendar', state === 'loading' ? 'pending' : rows(state), (row) => ({
        event_type_id: row.event_type_id !== null ? String(row.event_type_id) : '',
        is_draft: row.is_draft ? '1' : '0',
        untyped: row.event_type_id === null ? 'true' : 'false',
      })),
  }),
  title: 'Admin/Content/Calendar event list',
  component: IndexCalendarEvents as Component,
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
