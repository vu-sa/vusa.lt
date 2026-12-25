import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { goalEvaluated, goalNoSteps, goalWithSteps } from '@/mocks/publicContentFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ShowGoal from './ShowGoal.vue';

type State = 'withSteps' | 'noSteps' | 'evaluated';

const pageConfig = publicPage({ component: 'Public/Goals/ShowGoal', tenant: 'unit' });

/** Public goal detail page showing status, description, optional evaluation and chronological steps. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...pageConfig,
  title: 'Public/Goals/Goal',
  component: ShowGoal as Component,
  globals: { surface: 'public' },
  argTypes: {
    state: { control: 'inline-radio', options: ['withSteps', 'noSteps', 'evaluated'] },
  },
  args: { state: 'withSteps' },
  parameters: {
    ...pageConfig.parameters,
    controls: { include: ['state'] },
  },
  render: renderPage<{ state: State }>(ShowGoal, {
    props: ({ state }) => (state === 'noSteps'
      ? goalNoSteps
      : state === 'evaluated'
        ? goalEvaluated
        : goalWithSteps),
  }),
});

export default meta;

export const WithSteps = meta.story();

export const NoSteps = meta.story({
  args: { state: 'noSteps' },
});

export const Evaluated = meta.story({
  args: { state: 'evaluated' },
});

export const Phone = meta.story({ ...phoneStory });
