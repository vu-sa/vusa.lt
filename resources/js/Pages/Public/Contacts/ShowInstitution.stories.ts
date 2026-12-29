import { expect, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import {
  curatorContacts,
  curatorLeads,
  curatorSections,
  dutyTypeTabs,
  longInstitutionDescription,
  manyMeetingYears,
  meetingYears,
  repInstitution,
  unitOffice,
} from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ShowInstitution from './ShowInstitution.vue';

const states = [
  'full',
  'curators',
  'curatorsWithoutProgrammes',
  'board',
  'noContacts',
  'longDescription',
  'manyMeetings',
  'oneMeeting',
  'manyPeople',
  'noPhoto',
  'representativeBody',
] as const;
type State = (typeof states)[number];
const page = publicPage({ component: 'Public/Contacts/ShowInstitution', tenant: 'unit' });
const board = { name: 'VU SA MIF valdyba', url: '/lt/kontaktai/mif-valdyba' };
const studentRepFormInfo = {
  formPath: '/lt/registracija/studentu-atstovai',
  institutionId: repInstitution.id,
  institutionName: repInstitution.name,
};
const boardContacts = curatorContacts.map((person, index) => ({
  ...person,
  duties: person.duties.slice(0, 1).map((duty) => ({
    ...duty,
    id: 'mif-valdybos-narys',
    name: index === 0 ? 'Valdybos narė' : 'Valdybos narys',
    email: null,
    languages: null,
    pivot: { ...duty.pivot, study_programs: [] },
  })),
}));

/**
 * Visitors open this page from Contacts to find the people and meeting history of one institution.
 * Use the directory to browse several institutions.
 */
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
      const isBody = state === 'noContacts' || state === 'representativeBody';
      const office = {
        ...unitOffice,
        ...(state === 'longDescription' ? { description: longInstitutionDescription } : {}),
        ...(state === 'noPhoto' ? { image_url: null, image_media: null, description: null } : {}),
      };

      return {
        institution: isBody ? repInstitution : office,
        contacts:
          {
            noContacts: [],
            board: boardContacts,
            manyPeople: [0, 1, 2].flatMap((round) =>
              curatorContacts.map((person) => ({ ...person, id: `${person.id}-${round}` })),
            ),
            representativeBody: curatorContacts.slice(1),
          }[state as string] ?? curatorContacts,
        dutyTypeTabs: isBody ? [] : dutyTypeTabs,
        activeDutyTypeTab:
          state === 'curators' || state === 'curatorsWithoutProgrammes'
            ? 'kuratoriai'
            : state === 'board'
              ? 'valdyba'
              : 'all',
        curatorSections: state === 'curators' ? curatorSections : null,
        curatorLeads:
          state === 'curators' || state === 'curatorsWithoutProgrammes' ? curatorLeads : [],
        meetingYears:
          state === 'noContacts'
            ? []
            : state === 'manyMeetings'
              ? manyMeetingYears
              : state === 'oneMeeting'
                ? meetingYears.slice(0, 1)
                : meetingYears,
        studentRepFormInfo: state === 'noContacts' ? studentRepFormInfo : null,
        board: state === 'board' ? board : null,
      };
    },
  }),
});

export default meta;

export const Full = meta.story();
/** The integration coordinator stays while the curators are narrowed to one language. */
export const Curators = meta.story({
  args: { state: 'curators' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Mentors' }));
    await expect(canvas.getByRole('heading', { name: /Ula Žalienė/ })).toBeVisible();
    await expect(canvas.queryByRole('heading', { name: /Matas Šilinis/ })).toBeNull();
    await expect(canvas.getByRole('heading', { name: /Jorė Gintarė/ })).toBeVisible();
    await userEvent.click(canvas.getByRole('button', { name: 'Visi' }));
  },
});
export const CuratorsWithoutProgrammes = meta.story({
  tags: ['variant'],
  args: { state: 'curatorsWithoutProgrammes' },
});
export const Board = meta.story({ args: { state: 'board' } });
export const NoContacts = meta.story({ args: { state: 'noContacts' } });
export const LongDescription = meta.story({ args: { state: 'longDescription' } });
/** 51 meetings: the latest five show, the rest open in place by academic year. */
export const ManyMeetings = meta.story({
  args: { state: 'manyMeetings' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const lastYear = `${manyMeetingYears.at(-1)!.year} mokslo metai`;
    await userEvent.click(await canvas.findByRole('button', { name: 'Rodyti visus (51)' }));
    await expect(await canvas.findByRole('heading', { name: lastYear })).toBeVisible();
    await userEvent.click(canvas.getByRole('button', { name: 'Rodyti mažiau' }));
    await expect(canvas.queryByRole('heading', { name: lastYear })).toBeNull();
  },
});
export const OneMeeting = meta.story({ tags: ['variant'], args: { state: 'oneMeeting' } });
export const ManyPeople = meta.story({ tags: ['variant'], args: { state: 'manyPeople' } });
export const NoPhotoOrDescription = meta.story({ args: { state: 'noPhoto' } });
export const RepresentativeBody = meta.story({ args: { state: 'representativeBody' } });
export const Phone = meta.story({ ...phoneStory });
