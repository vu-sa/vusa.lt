import type { Component } from 'vue';

import preview from '#storybook/preview';
import { collectionStates, collectionStory } from '@/mocks/adminCollectionFixtures';
import {
  knowledgeLibraryItems,
  learningSectionOptions,
  learningSectionScopes,
} from '@/mocks/learningFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import { LearningAudienceType } from '@/Types/enums';

import IndexKnowledgeItem from './IndexKnowledgeItem.vue';

const states = {
  results: collectionStates.results,
  empty: collectionStates.empty,
  reader: collectionStates.reader,
};

type State = keyof typeof states;

/**
 * Curators use this collection to manage Wiki terms and materials, spot outdated or broken sources and organise sections.
 * Open the Wiki home to browse and search articles as a student representative.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(IndexKnowledgeItem, {
    routeName: 'knowledgeItems.index',
    collection: 'knowledgeItems',
    states,
    initial: 'results',
    props: (state) => ({
      items: state === 'empty' ? [] : knowledgeLibraryItems(state !== 'reader'),
      sections: learningSectionOptions,
      audienceTypes: Object.values(LearningAudienceType),
      sectionScopes: learningSectionScopes(state !== 'reader'),
      canCreate: state !== 'reader',
    }),
  }),
  title: 'Admin/Learning and wiki/Knowledge item list',
  component: IndexKnowledgeItem as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
