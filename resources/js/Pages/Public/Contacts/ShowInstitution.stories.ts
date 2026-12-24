import { expect, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { curatorContacts, curatorSections, currentYearMeetings, dutyTypeTabs, earlierYearMeetings, longInstitutionDescription, repInstitution, unitOffice } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ShowInstitution from './ShowInstitution.vue';

const states = ['full', 'curators', 'board', 'noContacts', 'longDescription', 'earlierMeetings'] as const;
type State = typeof states[number];
const page = publicPage({ component: 'Public/Contacts/ShowInstitution', tenant: 'unit' });
const board = { name: 'VU SA MIF valdyba', url: '/lt/kontaktai/mif-valdyba' };
const studentRepFormInfo = {
  formPath: '/lt/registracija/studentu-atstovai',
  institutionId: repInstitution.id,
  institutionName: repInstitution.name,
};
const boardContacts = curatorContacts.map((person, index) => ({
  ...person,
  duties: person.duties.slice(0, 1).map(duty => ({
    ...duty,
    id: 'mif-valdybos-narys',
    name: index === 0 ? 'Valdybos narė' : 'Valdybos narys',
    email: null,
    languages: null,
    pivot: { ...duty.pivot, study_programs: [] },
  })),
}));

const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Contacts/Institution',
  component: ShowInstitution as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'select', options: states } },
  args: { state: 'full' },
  render: renderPage<{ state: State }>(ShowInstitution, {
    props: ({ state }) => {
      const noContacts = state === 'noContacts';
      return {
        institution: state === 'longDescription' ? { ...unitOffice, description: longInstitutionDescription } : noContacts ? repInstitution : unitOffice,
        contacts: noContacts ? [] : state === 'board' ? boardContacts : curatorContacts,
        dutyTypeTabs: noContacts ? [] : dutyTypeTabs,
        activeDutyTypeTab: state === 'curators' ? 'kuratoriai' : state === 'board' ? 'valdyba' : 'all',
        curatorSections: state === 'curators' ? curatorSections : null,
        currentYearMeetings: noContacts ? null : currentYearMeetings,
        previousYearsMeetings: state === 'earlierMeetings' ? earlierYearMeetings : [],
        hasMeetings: !noContacts,
        studentRepFormInfo: noContacts ? studentRepFormInfo : null,
        board: state === 'board' ? board : null,
      };
    },
  }),
});

export default meta;

export const Full = meta.story();
export const Curators = meta.story({ args: { state: 'curators' } });
export const Board = meta.story({ args: { state: 'board' } });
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
