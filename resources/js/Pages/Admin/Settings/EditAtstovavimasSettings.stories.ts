import preview from '#storybook/preview';
import { cadences, institutionTypes } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import EditAtstovavimasSettings from './EditAtstovavimasSettings.vue';

/** Which institutions and terms representation statistics count. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Settings/Representation',
  component: EditAtstovavimasSettings,
  globals: { surface: 'admin' },
  argTypes: {
    baseline_cadence_id: { control: false },
    student_rep_root_type_id: { control: false },
    per_body_type_ids: { control: false },
    study_program_committee_type_ids: { control: false },
    counted_institution_scopes: { control: false },
  },
  args: {
    canEdit: true,
    baseline_cadence_id: 'cadence-2',
    baseline_cadences: cadences,
    student_rep_root_type_id: 1,
    per_body_type_ids: [2],
    study_program_committee_type_ids: [3],
    institution_types: institutionTypes,
    counted_institution_scopes: ['vu'],
    institution_scopes: [
      { value: 'vusa', label: 'VU SA' },
      { value: 'vu', label: 'Universiteto' },
      { value: 'national', label: 'Nacionalinės' },
    ],
  },
});

export default meta;

export const Default = meta.story();

export const ReadOnly = meta.story({ args: { canEdit: false } });
