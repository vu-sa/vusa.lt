import { expect, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import { tenants } from '@/mocks/formFixtures';
import { trainings } from '@/mocks/learningFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import IndexTraining from './IndexTraining.vue';

type State = 'editor' | 'reader' | 'long' | 'empty';

const long = Array.from({ length: 12 }, (_, index) => ({
  ...trainings[index % 3]!,
  id: `training-${index}`,
  date: `${2026 - Math.floor(index / 4)}-0${9 - (index % 4)}-12`,
}));

/** Trainings that took place, newest first; each opens the page with its files and links. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({ routeName: 'trainings.index' }),
  title: 'Admin/Trainings/Training list',
  component: IndexTraining as Component,
  globals: { surface: 'admin' },
  argTypes: { state: { control: 'inline-radio', options: ['editor', 'reader', 'long', 'empty'] } },
  args: { state: 'reader' },
  render: renderPage<{ state: State }>(IndexTraining, {
    props: ({ state }) => ({
      trainings: state === 'empty' ? [] : state === 'long' ? long : trainings,
      creating: state === 'editor' ? { canTargetEverywhere: true, tenants } : null,
    }),
  }),
});

export default meta;

export const Default = meta.story();
export const Phone = meta.story({ ...phoneStory });
export const Empty = meta.story({ args: { state: 'empty' } });

export const Searched = meta.story({
  args: { state: 'long' },
  play: async ({ canvasElement }) => {
    await userEvent.type(within(canvasElement).getByRole('searchbox'), '2025');
    await expect(canvasElement.querySelectorAll('[data-year]')).toHaveLength(1);
  },
});

/** The form opens in a sheet; a link is one row with a name and an address. */
export const Create = meta.story({
  args: { state: 'editor' },
  play: async ({ canvasElement }) => {
    await userEvent.click(canvasElement.querySelector('[data-testid="create-training"]')!);
    const sheet = within(await within(document.body).findByRole('dialog'));
    await userEvent.click(sheet.getByTestId('add-training-link'));
    await expect(sheet.getByTestId('training-link-url')).toBeVisible();
  },
});
