import { expect, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage, representativeWorkspaces } from '@/mocks/adminPageStory';
import {
  emptyLearningPathData,
  knowledgeReading,
  learningCoordinators,
  learningPathData,
} from '@/mocks/learningFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import ShowLearningPath from './ShowLearningPath.vue';

type State = 'populated' | 'setupDone' | 'empty';

const setupDone = {
  ...learningPathData,
  setup: learningPathData.setup.map((step) => ({ ...step, state: 'done' as const })),
};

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
  argTypes: { state: { control: 'inline-radio', options: ['populated', 'setupDone', 'empty'] } },
  args: { state: 'populated' },
  render: renderPage<{ state: State }>(ShowLearningPath, {
    props: ({ state }) => ({
      path:
        state === 'empty'
          ? emptyLearningPathData
          : state === 'setupDone'
            ? setupDone
            : learningPathData,
      reading: state === 'empty' ? { items: [], selfLearned: [] } : knowledgeReading,
      coordinators: learningCoordinators,
    }),
  }),
});

export default meta;

export const Default = meta.story();
/** A finished setup folds to one line; the rows are a click away. */
export const SetupDone = meta.story({
  args: { state: 'setupDone' },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    const trigger = await canvas.findByRole('button', { name: /pasiruošk mano vu sa/i });
    await expect(trigger).toHaveAttribute('aria-expanded', 'false');
    await userEvent.click(trigger);
    await waitFor(() =>
      expect(
        canvasElement.querySelectorAll('[data-slot="learning-setup"] [data-step]'),
      ).toHaveLength(3),
    );
  },
});
export const Empty = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });
