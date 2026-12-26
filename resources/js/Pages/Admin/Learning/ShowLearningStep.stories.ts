import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import {
  coordinatorLearningStep,
  learningCoordinators,
  learningInstitutionContacts,
  primaryLearningStep,
  wikiSummaries,
} from '@/mocks/learningFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import ShowLearningStep from './ShowLearningStep.vue';

type State = 'action' | 'coordinator';

/**
 * Detail page for one step of a representative's learning path, with completion tracking, audience notes and linked Wiki references.
 * Use the learning step form to edit a step's copy, kind and target audiences.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({ routeName: 'learningSteps.show' }),
  title: 'Admin/Learning and wiki/Learning step',
  component: ShowLearningStep as Component,
  globals: { surface: 'admin' },
  argTypes: { state: { control: 'inline-radio', options: ['action', 'coordinator'] } },
  args: { state: 'action' },
  render: renderPage<{ state: State }>(ShowLearningStep, {
    props: ({ state }) => ({
      step: state === 'coordinator' ? coordinatorLearningStep : primaryLearningStep,
      inPath: true,
      linkedPages: { 'item-kvorumas': wikiSummaries['item-kvorumas']! },
      coordinators: learningCoordinators,
      institutionContacts: learningInstitutionContacts,
      canUpdate: state === 'action',
    }),
  }),
});

export default meta;

export const Default = meta.story();
export const CoordinatorStep = meta.story({ args: { state: 'coordinator' } });
export const Phone = meta.story({ ...phoneStory });
