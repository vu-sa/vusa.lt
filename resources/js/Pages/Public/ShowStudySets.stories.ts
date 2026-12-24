import { expect, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { studySetsByTenant, studySetTenants } from '@/mocks/publicContentFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ShowStudySets from './ShowStudySets.vue';

type State = 'faculty' | 'none';

const pageConfig = publicPage({ component: 'Public/ShowStudySets' });

/** Individual study sets grouped by faculty with client-side search, semester filter and course reviews. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...pageConfig,
  title: 'Public/Pages/Study sets',
  component: ShowStudySets as Component,
  globals: { surface: 'public' },
  argTypes: {
    state: { control: 'inline-radio', options: ['faculty', 'none'] },
  },
  args: { state: 'faculty' },
  parameters: {
    ...pageConfig.parameters,
    controls: { include: ['state'] },
  },
  render: renderPage<{ state: State }>(ShowStudySets, {
    props: ({ state }) => ({
      tenants: studySetTenants,
      studySetsByTenant: state === 'none' ? {} : studySetsByTenant,
    }),
  }),
});

export default meta;

export const OneFaculty = meta.story();

export const AllFaculties = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('checkbox', { name: 'Visi padaliniai' }));
    await expect(await canvas.findByText('Skaitmeninė humanitarika ir tekstynai')).toBeVisible();
  },
});

export const None = meta.story({
  args: { state: 'none' },
});

export const NoMatch = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.type(await canvas.findByRole('textbox', { name: 'Ieškoti dalykų ar komplektų...' }), 'neegzistuojantis');
    await expect(await canvas.findByText('Nerasta atitinkančių studijų komplektų.')).toBeVisible();
  },
});

export const Phone = meta.story({ ...phoneStory });
