import { expect, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import {
  allRepresentativeTypes,
  directoryTabs,
  representativeTypes,
} from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ShowStudentReps from './ShowStudentReps.vue';

type State = 'grouped' | 'allUnits' | 'oneType' | 'empty';
const page = publicPage({
  component: 'Public/Contacts/ShowStudentReps',
  pageProps: { tenantSwitchTarget: 'same-page' },
});

/**
 * Students use this public Contacts page to find representatives by name or institution and narrow the list by unit.
 * Use the institution directory to look up an organization's contacts.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Contacts/Student representatives',
  component: ShowStudentReps as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: {
    state: { control: 'inline-radio', options: ['grouped', 'allUnits', 'oneType', 'empty'] },
  },
  args: { state: 'grouped' },
  render: renderPage<{ state: State }>(ShowStudentReps, {
    props: ({ state }) => {
      const everyUnit = state === 'allUnits' || state === 'oneType';
      const committees = allRepresentativeTypes[0]!;

      return {
        types:
          state === 'empty'
            ? []
            : state === 'allUnits'
              ? allRepresentativeTypes
              : state === 'oneType'
                ? [committees]
                : representativeTypes,
        categoryType:
          state === 'oneType'
            ? {
                id: committees.id,
                slug: committees.slug,
                title: committees.title,
                description: null,
              }
            : null,
        unit: everyUnit ? null : 'mif',
        tabs: directoryTabs,
        activeTab: 'student-representatives',
      };
    },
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
/** 187 committees at once: six show, the rest open in place. */
export const AllUnits = meta.story({
  args: { state: 'allUnits' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Rodyti visus (187)' }));
    await expect(await canvas.findByRole('link', { name: /\(187\)/ })).toBeVisible();
    await userEvent.click(canvas.getByRole('button', { name: 'Rodyti mažiau' }));
  },
});
export const OneType = meta.story({ args: { state: 'oneType' } });
export const Empty = meta.story({ args: { state: 'empty' }, parameters: { tenant: 'unit' } });
export const Phone = meta.story({
  ...phoneStory,
  parameters: { ...phoneStory.parameters, tenant: 'unit' },
});
