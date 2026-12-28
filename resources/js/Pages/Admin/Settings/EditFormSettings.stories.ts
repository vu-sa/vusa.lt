import preview from '#storybook/preview';
import { institutionTypes } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import EditFormSettings from './EditFormSettings.vue';

/** Which forms register members and student representatives. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Settings/Forms',
  component: EditFormSettings,
  globals: { surface: 'admin' },
  argTypes: {
    member_registration_form_id: { control: false },
    student_rep_registration_form_id: { control: false },
    student_rep_institution_type_ids: { control: false },
  },
  args: {
    canEdit: true,
    member_registration_form_id: 'form-1',
    student_rep_registration_form_id: null,
    student_rep_institution_type_ids: [1],
    forms: [
      { id: 'form-1', name: 'Narių registracija' },
      { id: 'form-2', name: 'Atstovų registracija' },
    ] as never,
    memberRegistration: {
      responsibility: { id: 'role-3', title: 'Komunikacija' },
      gaps: ['VU SA IF'],
    },
    institution_types: institutionTypes,
  },
});

export default meta;

export const Default = meta.story();

export const ReadOnly = meta.story({ args: { canEdit: false } });
