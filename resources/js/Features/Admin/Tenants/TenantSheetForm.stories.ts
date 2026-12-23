import preview from '#storybook/preview';
import { tenants, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import TenantSheetForm from './TenantSheetForm.vue';

const [, , faculty] = tenants;

/** A VU SA unit and its main institution. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(TenantSheetForm, 'Atidaryti formą'),
  title: 'Admin/Forms/People/Tenant',
  component: TenantSheetForm,
  globals: { surface: 'admin' },
  args: {
    open: false,
    tenant: null,
  },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: {
    tenant: { id: 3, fullname: faculty?.fullname ?? '', shortname: 'VU SA MIF', type: 'padalinys', alias: 'mif', shortname_vu: 'MIF', primary_institution_id: 'inst-1', goals_enabled: true, primary_institution: { id: 'inst-1', name: 'VU SA MIF', is_active: true, tenant: { id: 3, shortname: 'VU SA MIF' } }, ...timestamps },
  },
});
