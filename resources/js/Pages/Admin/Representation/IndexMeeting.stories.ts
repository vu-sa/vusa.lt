import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStates,
  collectionStory,
  meetingRows,
  meetingTrash,
  recentMeeting,
  searchCollection,
  tenantScope,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexMeeting from './IndexMeeting.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  noMatch: collectionStates.noMatch,
  reader: collectionStates.reader,
  loading: collectionStates.loading,
  trash: collectionStates.trash,
  lag: 'Dar nepaieškoje',
};

type State = keyof typeof states;

/**
 * Representatives use this admin collection to find and preview meetings across institutions.
 * Open a meeting record to record agenda items or review votes.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexMeeting, {
    routeName: 'meetings.index',
    collection: 'meetings',
    entity: 'meeting',
    states,
    initial: 'results',
    trashRows: meetingTrash,
    props: (state) => ({
      defaultTenantShortnames:
        state === 'lag' || state === 'empty' ? [] : tenantScope.defaultTenantShortnames,
      deletedCount: meetingTrash.length,
      recentlyChanged: state === 'lag' ? [recentMeeting] : [],
    }),
    routes: (state) => searchCollection('meetings', meetingRows, state, meetingTrash),
  }),
  title: 'Admin/Meetings/Meeting list',
  component: IndexMeeting as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Loading = meta.story({ args: { state: 'loading' } });
export const Empty = meta.story({ args: { state: 'empty' } });
export const NoMatch = meta.story({ args: { state: 'noMatch' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const SearchLag = meta.story({ args: { state: 'lag' } });
export const Phone = meta.story({ ...phoneStory });
