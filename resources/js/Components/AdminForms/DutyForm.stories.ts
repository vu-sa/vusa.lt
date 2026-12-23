import preview from '#storybook/preview';
import { dutyTypes, tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import DutyForm from './DutyForm.vue';

const institution = { id: 'inst-1', name: 'MIF taryba', short_name: 'MIF taryba' };

/** A duty’s own attributes; its members are managed on the record. Rare fields start as dashed buttons. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/People/Duty',
  component: DutyForm,
  globals: { surface: 'admin' },
  args: {
    dutyTypes: dutyTypes as never,
    assignableInstitutions: [institution] as never,
    assignableTenants: tenants as never,
  },
});

export default meta;

export const Create = meta.story({ args: { rememberKey: 'CreateDuty' } });

export const Edit = meta.story({
  args: {
    duty: {
      id: 'duty-1',
      name: text('Studentų atstovas', 'Student representative'),
      description: text('<p>Atstovauja studentams fakulteto taryboje.</p>'),
      email: 'atstovai@mif.vusa.lt',
      institution_id: 'inst-1',
      institution,
      places_to_occupy: 4,
      contacts_grouping: 'none',
      is_active: true,
      types: [{ id: 2, title: 'Tarybos nariai' }],
      former_names: [{ name: text('Tarybos narys', 'Council member'), used_until: '2024-06-30' }],
      ex_officio_target_duties: [],
      assignable_tenants: [],
      ...timestamps,
    },
  },
});
