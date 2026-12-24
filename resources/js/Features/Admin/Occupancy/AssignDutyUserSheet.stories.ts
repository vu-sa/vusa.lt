import preview from '#storybook/preview';
import { people, studyPrograms, text, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import AssignDutyUserSheet from './AssignDutyUserSheet.vue';

/** Gives a duty to a person, or edits a term they already have. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(AssignDutyUserSheet, 'Priskirti narį'),
  title: 'Admin/Forms/People/Assign member',
  component: AssignDutyUserSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    duty: { id: 'duty-1', name: 'Studentų atstovas', institution: { name: 'MIF taryba' }, types: [{ id: 2 }] },
    studyPrograms,
  },
});

export default meta;

export const Assign = meta.story();

/** Opened from a person’s record: the person is fixed and the duty is asked. */
export const FromPerson = meta.story({ args: { duty: null, user: people[0] } });

export const EditTerm = meta.story({
  args: {
    dutiable: { id: 'term-1', duty_id: 'duty-1', start_date: '2026-07-01', end_date: '2027-06-30', user: people[0], study_programs: [], description: text(), additional_email: 'ieva@vusa.lt', ...timestamps },
  },
});

/** What visitors see on vusa.lt sits in one group, open once any of it is filled in. */
export const CuratorTerm = meta.story({
  args: {
    duty: { id: 'duty-9', name: 'Kuratorius', institution: { name: 'VU SA MIF' }, types: [{ id: 8 }] },
    dutiable: {
      id: 'term-2',
      duty_id: 'duty-9',
      start_date: '2026-07-01',
      end_date: '2027-06-30',
      user: people[0],
      study_programs: studyPrograms.slice(0, 1),
      study_program_note: text('1 grupė', 'Group 1'),
      languages: ['lt'],
      description: text('<p>Padedu pirmakursiams.</p>'),
      additional_email: 'ieva@vusa.lt',
      ...timestamps,
    },
  },
});

/** The dates follow the duty this term comes from. */
export const ExOfficioTerm = meta.story({
  args: {
    dutiable: { id: 'term-3', via_dutiable_id: 'term-1', duty_id: 'duty-3', start_date: '2026-07-01', end_date: '2027-06-30', user: people[1], study_programs: [], description: text(), ...timestamps },
  },
});

/** A delegated seat counts towards the quota of the unit that fills it. */
export const WithQuota = meta.story({
  args: {
    canAssignQuota: true,
    quotaTenants: [{ id: 2, shortname: 'VU SA IF', quota: 2, occupied: 1 }, { id: 3, shortname: 'VU SA MIF', quota: null, occupied: 3 }],
  },
});
