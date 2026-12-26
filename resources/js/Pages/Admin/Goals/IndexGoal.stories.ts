import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStates,
  collectionStory,
  goalRows,
} from '@/mocks/adminCollectionFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import IndexGoal from './IndexGoal.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  reader: collectionStates.reader,
};

type State = keyof typeof states;

/**
 * Representatives use this collection to track unit goals across cadences and check their status and linked problems.
 * Open a goal record to manage its steps or link student problems.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexGoal, {
    routeName: 'goals.index',
    collection: 'goals',
    entity: 'goal',
    states,
    initial: 'results',
    props: state => ({
      goals: state === 'empty' ? [] : goalRows(state !== 'reader'),
      canCreate: state !== 'reader',
    }),
  }),
  title: 'Admin/Goals and problems/Goal list',
  component: IndexGoal as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
