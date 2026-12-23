import preview from '#storybook/preview';
import { people, text, timestamps } from '@/mocks/formFixtures';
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
    studyPrograms: [{ id: 'program-1', name: 'Informatika', degree: 'BA', tenant_id: 3, languages: ['lt'] }],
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
