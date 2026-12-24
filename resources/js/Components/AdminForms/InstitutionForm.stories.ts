import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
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

export const WithDuties = meta.story();

/** A body VU SA runs itself also has contacts, each marked as shown on vusa.lt. */
export const WithContacts = meta.story({
  args: {
    institution: { id: 'inst-2', name: { lt: 'VU SA MIF', en: 'VU SR MIF' }, is_active: true, tenant_id: 1, types: [5] } as never,
    institutionTypes: institutionTypes.map(type => ({ ...type, extra_attributes: { governance_scope: type.id === 5 ? 'vusa' : 'external' } })) as never,
  },
});

export const Phone = WithDuties.extend({ ...phoneStory });
