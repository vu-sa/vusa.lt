import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  cartFixture,
  collectionStates,
  collectionStory,
  databaseCollection,
  managedReservationScope,
  noMatchQuery,
  paginated,
  reservationRows,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexReservation from './IndexReservation.vue';

const states = {
  results: collectionStates.results,
  loading: 'Atnaujinama',
  empty: collectionStates.empty,
  noMatch: collectionStates.noMatch,
  member: 'Dalyvis',
  merge: 'Jungimo pasirinkimas',
};

type State = keyof typeof states;

const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexReservation, {
    routeName: 'reservations.index',
    collection: 'reservations',
    entity: 'reservation',
    states,
    initial: 'results',
    rememberedSort: 'start_time:asc',
    query: state => state === 'merge' ? { merge: '1' } : state === 'noMatch' ? noMatchQuery : {},
    props: state => ({
      reservations: paginated(state === 'empty' || state === 'noMatch' ? [] : reservationRows(state !== 'member')),
      managesResources: state !== 'member',
      onlyOwn: state === 'member',
      filters: [],
      sorting: [],
      reservationCart: state === 'member' ? null : cartFixture,
    }),
    sharedProps: state => ({ reservationCart: state === 'member' ? null : cartFixture }),
    routes: state => databaseCollection('reservations', state === 'loading' ? 'pending' : state === 'empty' ? [] : reservationRows(state !== 'member'), (row) => {
      const now = Date.now();
      const staleCutoff = new Date(now);
      staleCutoff.setDate(staleCutoff.getDate() - 14);
      const periods = new Set(row.resources.flatMap(({ pivot }) => {
        if (!['created', 'reserved', 'lent'].includes(pivot.state)) return [];

        const end = pivot.end_time ? Date.parse(pivot.end_time) : Infinity;
        return [end >= now ? 'open' : end >= staleCutoff.getTime() ? 'late' : 'stale'];
      }));

      return {
        state: [...new Set(row.resources.map(resource => resource.pivot.state))],
        scope: managedReservationScope(row),
        overdue: periods.has('late') || periods.has('stale') ? '1' : [],
        period: [...periods],
      };
    }),
  }),
  title: 'Admin/Collections/Reservations/Reservations',
  component: IndexReservation as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Refreshing = meta.story({ args: { state: 'loading' } });
export const Empty = meta.story({ args: { state: 'empty' } });
export const NoMatch = meta.story({ args: { state: 'noMatch' } });
export const Member = meta.story({ args: { state: 'member' } });
export const MergeSelection = meta.story({ args: { state: 'merge' } });
export const Phone = meta.story({ ...phoneStory });
