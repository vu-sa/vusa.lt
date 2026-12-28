import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import { tenants } from '@/mocks/formFixtures';
import { trainingEditData, trainingPage } from '@/mocks/learningFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import ShowTraining from './ShowTraining.vue';

type State = 'editor' | 'reader' | 'empty';

/** One training: what it was about, its files and its links. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({ routeName: 'trainings.show' }),
  title: 'Admin/Trainings/Training',
  component: ShowTraining as Component,
  globals: { surface: 'admin' },
  argTypes: { state: { control: 'inline-radio', options: ['editor', 'reader', 'empty'] } },
  args: { state: 'reader' },
  render: renderPage<{ state: State }>(ShowTraining, {
    props: ({ state }) => ({
      training:
        state === 'empty'
          ? { ...trainingPage, description: '', links: [], files: [] }
          : trainingPage,
      linkedPages: {},
      editing:
        state === 'editor'
          ? { training: trainingEditData, canTargetEverywhere: true, tenants }
          : null,
      canDelete: state === 'editor',
    }),
  }),
});

export default meta;

export const Reader = meta.story();
export const Editor = meta.story({ args: { state: 'editor' } });
export const Empty = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });
