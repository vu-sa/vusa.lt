import { within } from 'storybook/test';

import preview from '#storybook/preview';
import { institutionTypes, tenants } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import InstitutionForm from './InstitutionForm.vue';

const duties = ['Pirmininkas', 'Pirmininko pavaduotojas', 'Sekretorius', 'Narys', 'Stebėtojas', 'Studentų atstovas', 'Koordinatorius']
  .map((name, index) => ({ id: `duty-${index}`, name }));

/** Edits an institution's own attributes. Duties are listed here and reordered on the record. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/People/Institution',
  component: InstitutionForm,
  globals: { surface: 'admin' },
  args: {
    institution: { id: 'inst-1', name: { lt: 'VU Senatas', en: 'VU Senate' }, is_active: true, tenant_id: 1, types: [] } as never,
    institutionTypes: institutionTypes as never,
    assignableTenants: tenants as never,
    duties,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    institution: { name: { lt: '', en: '' }, is_active: true, tenant_id: null, types: [] } as never,
    duties: [],
    rememberKey: 'CreateInstitution',
  },
});

export const WithDuties = meta.story({
  play: async ({ canvasElement }) => {
    (await within(canvasElement).findByTestId('institution-duties-panel')).scrollIntoView({ block: 'center' });
  },
});

export const Phone = meta.story({
  globals: { viewport: { value: 'phone', isRotated: false } },
  play: WithDuties.input.play,
});
