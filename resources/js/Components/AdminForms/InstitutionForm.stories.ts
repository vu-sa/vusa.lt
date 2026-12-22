import { within } from 'storybook/test';

import preview from '#storybook/preview';

import InstitutionForm from './InstitutionForm.vue';

const duties = ['Pirmininkas', 'Pirmininko pavaduotojas', 'Sekretorius', 'Narys', 'Stebėtojas', 'Studentų atstovas', 'Koordinatorius']
  .map((name, index) => ({ id: `duty-${index}`, name }));

/** Edits an institution's own attributes. Duties are listed here and reordered on the record. */
const meta = preview.meta({
  title: 'Admin/Forms/InstitutionForm',
  component: InstitutionForm,
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
  tags: ['!autodocs'],
  args: {
    institution: { id: 'inst-1', name: { lt: 'VU Senatas', en: 'VU Senate' }, is_active: true, tenant_id: 1, types: [] } as never,
    institutionTypes: [],
    assignableTenants: [],
    duties,
  },
});

export default meta;

export const WithDuties = meta.story({
  play: async ({ canvasElement }) => {
    (await within(canvasElement).findByTestId('institution-duties-panel')).scrollIntoView({ block: 'center' });
  },
});

export const Phone = meta.story({
  globals: { viewport: { value: 'phone', isRotated: false } },
  play: WithDuties.input.play,
});
