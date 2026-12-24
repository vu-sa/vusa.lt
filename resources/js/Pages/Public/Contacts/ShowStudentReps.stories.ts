import { expect, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { allRepresentativeTypes, representativeTypes, repRoot } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ShowStudentReps from './ShowStudentReps.vue';

type State = 'grouped' | 'allUnits' | 'empty';
const page = publicPage({ component: 'Public/Contacts/ShowStudentReps', pageProps: { tenantSwitchTarget: 'same-page' } });

const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Contacts/Student representatives',
  component: ShowStudentReps as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'inline-radio', options: ['grouped', 'allUnits', 'empty'] } },
  args: { state: 'grouped' },
  render: renderPage<{ state: State }>(ShowStudentReps, {
    props: ({ state }) => state === 'allUnits'
      ? { types: allRepresentativeTypes, categoryType: repRoot, showAllTenants: true }
      : { types: state === 'empty' ? [] : representativeTypes },
  }),
});

export default meta;

export const Grouped = meta.story({
  parameters: { tenant: 'unit' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const search = await canvas.findByRole('searchbox');
    await userEvent.type(search, 'Povandeniniai šachmatai');
    await expect(await canvas.findByText('Rezultatų nerasta')).toBeVisible();
    await userEvent.clear(search);
    await userEvent.type(search, 'Nora Mėlynė');
    await expect(await canvas.findByRole('link', { name: /Duomenų analitikos/ })).toBeVisible();
    await userEvent.clear(search);
  },
});
export const AllUnits = meta.story({ args: { state: 'allUnits' } });
export const Empty = meta.story({ args: { state: 'empty' }, parameters: { tenant: 'unit' } });
export const Phone = meta.story({ ...phoneStory, parameters: { ...phoneStory.parameters, tenant: 'unit' } });
