import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage, representativeWorkspaces } from '@/mocks/adminPageStory';
import {
  emptyLearningPathData,
  learningCoordinators,
  learningInstitutionContacts,
  learningPathData,
} from '@/mocks/learningFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import ShowLearningPath from './ShowLearningPath.vue';

type State = 'populated' | 'empty';

/**
 * Student representatives follow this staged learning path across their term, with assigned Wiki reading and meeting-preparation checklists.
 * Open an individual learning step to read detailed instructions and contacts.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({
    routeName: 'learningPath.show',
    pageProps: { adminNavigation: { workspaces: representativeWorkspaces } },
  }),
  title: 'Admin/Learning and wiki/Learning path',
  component: ShowLearningPath as Component,
  globals: { surface: 'admin' },
  argTypes: { state: { control: 'inline-radio', options: ['populated', 'empty'] } },
  args: { state: 'populated' },
  render: renderPage<{ state: State }>(ShowLearningPath, {
    props: ({ state }) => ({
      path: state === 'empty' ? emptyLearningPathData : learningPathData,
      coordinators: learningCoordinators,
      institutionContacts: learningInstitutionContacts,
    }),
  }),
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });
