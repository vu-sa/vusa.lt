import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  cartFixture,
  collectionStates,
  collectionStory,
  databaseCollection,
  managedReservationScope,
  paginated,
  reservationRows,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexReservation from './IndexReservation.vue';

const states = {
  results: collectionStates.results,
  loading: 'Atnaujinama',
  empty: collectionStates.empty,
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
    query: state => state === 'merge' ? { merge: '1' } : state === 'empty' ? { search: 'žvaigždėlapis' } : {},
    props: state => ({
      reservations: paginated(state === 'empty' ? [] : reservationRows(state !== 'member')),
      managesResources: state !== 'member',
      onlyOwn: state === 'member',
      filters: [],
      sorting: [],
      reservationCart: state === 'member' ? null : cartFixture,
    }),
    sharedProps: state => ({ reservationCart: state === 'member' ? null : cartFixture }),
    routes: state => databaseCollection('reservations', state === 'loading' ? 'pending' : reservationRows(state !== 'member'), row => ({
      state: row.resources.map(resource => resource.pivot.state),
      scope: managedReservationScope(row),
      overdue: row.resources.some(resource => resource.pivot.state === 'lent') ? 'true' : 'false',
      period: Date.parse(row.end_time) < Date.now() ? 'past' : 'upcoming',
    })),
  }),
  title: 'Admin/Collections/Reservations/Reservations',
  component: IndexReservation as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Refreshing = meta.story({ args: { state: 'loading' } });
export const NoMatch = meta.story({ args: { state: 'empty' } });
export const Member = meta.story({ args: { state: 'member' } });
export const MergeSelection = meta.story({ args: { state: 'merge' } });
export const Phone = meta.story({ ...phoneStory });
