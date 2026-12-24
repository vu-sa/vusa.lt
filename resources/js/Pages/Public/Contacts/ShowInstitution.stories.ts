import { expect, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { curatorContacts, curatorSections, currentYearMeetings, dutyTypeTabs, earlierYearMeetings, longInstitutionDescription, unitOffice } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ShowInstitution from './ShowInstitution.vue';

type State = 'full' | 'noContacts' | 'longDescription' | 'earlierMeetings';
const page = publicPage({ component: 'Public/Contacts/ShowInstitution', tenant: 'unit' });

const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Contacts/Institution',
  component: ShowInstitution as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'select', options: ['full', 'noContacts', 'longDescription', 'earlierMeetings'] } },
  args: { state: 'full' },
  render: renderPage<{ state: State }>(ShowInstitution, {
    props: ({ state }) => ({
      institution: state === 'longDescription' ? { ...unitOffice, description: longInstitutionDescription } : unitOffice,
      contacts: state === 'noContacts' ? [] : curatorContacts,
      dutyTypeTabs,
      activeDutyTypeTab: 'kuratoriai',
      curatorSections: state === 'noContacts' ? null : curatorSections,
      currentYearMeetings,
      previousYearsMeetings: state === 'earlierMeetings' ? earlierYearMeetings : [],
      hasMeetings: true,
      studentRepFormInfo: null,
      board: null,
    }),
  }),
});

export default meta;

export const Full = meta.story();
export const NoContacts = meta.story({ args: { state: 'noContacts' } });
export const LongDescription = meta.story({ args: { state: 'longDescription' } });
export const EarlierMeetings = meta.story({
  args: { state: 'earlierMeetings' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Rodyti ankstesnius mokslo metus' }));
    await expect(await canvas.findByRole('heading', { name: earlierYearMeetings[0]?.year_label })).toBeVisible();
  },
});
export const Phone = meta.story({ ...phoneStory });
