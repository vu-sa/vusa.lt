import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { publicGoalsList } from '@/mocks/publicContentFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import IndexGoals from './IndexGoals.vue';

type State = 'populated' | 'empty';

const pageConfig = publicPage({ component: 'Public/Goals/IndexGoals', tenant: 'unit' });

/** Public goals directory for a unit, grouped by term with status tags. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...pageConfig,
  title: 'Public/Goals/Directory',
  component: IndexGoals as Component,
  globals: { surface: 'public' },
  argTypes: {
    state: { control: 'inline-radio', options: ['populated', 'empty'] },
  },
  args: { state: 'populated' },
  parameters: {
    ...pageConfig.parameters,
    controls: { include: ['state'] },
  },
  render: renderPage<{ state: State }>(IndexGoals, {
    props: ({ state }) => ({
      goals: state === 'populated' ? publicGoalsList : [],
    }),
  }),
});

export default meta;

export const Default = meta.story();

export const Empty = meta.story({
  args: { state: 'empty' },
});

export const Phone = meta.story({ ...phoneStory });
