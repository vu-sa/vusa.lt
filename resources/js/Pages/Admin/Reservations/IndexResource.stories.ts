import type { Component } from 'vue';

import preview from '#storybook/preview';
import { cartFixture, collectionStates, collectionStory, resourceAvailability, resourceRows, searchCollection, tenant } from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexResource from './IndexResource.vue';

const states = {
  results: collectionStates.results,
  loading: collectionStates.loading,
  empty: collectionStates.empty,
  noMatch: collectionStates.noMatch,
  reader: collectionStates.reader,
};

type State = keyof typeof states;

const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexResource, {
    routeName: 'resources.index',
    collection: 'resources',
    entity: 'resource',
    states,
    initial: 'results',
    props: state => ({
      reservationCart: state === 'reader' ? null : cartFixture,
      mainTenantId: tenant.id,
      managedTenantIds: state === 'reader' ? [] : [tenant.id],
    }),
    sharedProps: state => ({ reservationCart: state === 'reader' ? null : cartFixture }),
    routes: state => ({
      ...searchCollection('resources', resourceRows, state),
      ...resourceAvailability,
      '/mock/api.v1.admin.resources.preview': {
        data: { upcoming_reservations: [], previous_reservations: [], managers: [] },
      },
    }),
  }),
  title: 'Admin/Collections/Reservations/Resources',
  component: IndexResource as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Loading = meta.story({ args: { state: 'loading' } });
export const Empty = meta.story({ args: { state: 'empty' } });
export const NoMatch = meta.story({ args: { state: 'noMatch' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
