import preview from '#storybook/preview';
import { makeTemplateMeta } from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { tenants } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';
import { TenantType } from '@/Types/enums';

import SurveyTemplateDetailsSheet from './SurveyTemplateDetailsSheet.vue';

const assignableTenants = tenants.map((tenant, index) => ({
  id: tenant.id,
  shortname: tenant.shortname,
  type: index === 0 ? TenantType.Pagrindinis : TenantType.Padalinys,
}));

/** Sheet form for editing a survey template's name, category, tenant scope and active status. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(SurveyTemplateDetailsSheet, 'Redaguoti šablono duomenis'),
  title: 'Admin/Surveys/Survey template details form',
  component: SurveyTemplateDetailsSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    template: makeTemplateMeta(),
    assignableTenants,
    canShareGlobally: true,
  },
});

export default meta;

export const Default = meta.story();

export const InactiveTemplate = meta.story({
  args: {
    template: makeTemplateMeta({ is_active: false, tenant_id: null, tenant: null }),
  },
});
