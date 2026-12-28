import preview from '#storybook/preview';
import { tenants, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import TenantForm, { type EditableTenant } from './TenantForm.vue';

const faculty: EditableTenant = {
  id: 3,
  fullname: tenants[2]?.fullname ?? '',
  shortname: 'VU SA MIF',
  type: 'padalinys',
  alias: 'mif',
  shortname_vu: 'MIF',
  goals_enabled: true,
  primary_institution_id: 'inst-8',
  primary_institution: {
    id: 'inst-8',
    name: 'VU SA MIF',
    is_active: true,
    tenant: { id: 3, shortname: 'VU SA MIF' },
  },
  ...timestamps,
};

/** A VU SA unit and its main institution, picked among the unit's own once it is saved. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Institutions/Tenant form',
  component: TenantForm,
  globals: { surface: 'admin' },
  args: { tenant: faculty },
});

export default meta;

export const Create = meta.story({ args: { tenant: undefined, rememberKey: 'CreateTenant' } });

export const Edit = meta.story();

/** Programmes, clubs and projects have no subdomain of their own, and only they can be deleted. */
export const Pkp = meta.story({
  args: {
    tenant: {
      ...faculty,
      id: 40,
      fullname: 'VU debatų klubas',
      shortname: 'Debatų klubas',
      type: 'pkp',
      alias: 'debatai',
      shortname_vu: null,
      goals_enabled: false,
      primary_institution_id: null,
      primary_institution: null,
    },
    canDelete: true,
  },
});

/** Picked before institutions were limited to the unit; it has to be changed before saving. */
export const InstitutionFromAnotherUnit = meta.story({
  args: {
    tenant: {
      ...faculty,
      primary_institution_id: 'inst-7',
      primary_institution: {
        id: 'inst-7',
        name: 'IF taryba',
        is_active: false,
        tenant: { id: 2, shortname: 'VU SA IF' },
      },
    },
  },
});
