import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';

import CadenceRowForm from './CadenceRowForm.vue';

/** Start and end of a term, edited in place in a list. */
const meta = preview.meta({
  ...sheetForm(),
  title: 'Admin/Institutions/Cadence form',
  component: CadenceRowForm,
  globals: { surface: 'admin' },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: { modelValue: { start_date: '2026-07-01', end_date: '2027-06-30' } },
});

/** The server refuses dates that another cadence already covers. */
export const Overlapping = Edit.extend({
  args: { errors: { start_date: 'Persidengia su kadencija 2025-07-01 – 2026-07-31.' } },
});

export const Saving = Edit.extend({ args: { processing: true } });
