import preview from '#storybook/preview';
import { tenants } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import { TenantType } from '@/Types/enums';

import CreateSurveyTemplate from './CreateSurveyTemplate.vue';

const assignableTenants = tenants.map((tenant, index) => ({
  id: tenant.id,
  shortname: tenant.shortname,
  type: index === 0 ? TenantType.Pagrindinis : TenantType.Padalinys,
}));

/** Full-page creation form for a new question, section or whole-survey template. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Surveys/Survey template form',
  component: CreateSurveyTemplate,
  globals: { surface: 'admin' },
  args: {
    assignableTenants,
    canShareGlobally: true,
  },
});

export default meta;

export const Default = meta.story();

export const TenantScopedOnly = meta.story({
  args: {
    assignableTenants: [assignableTenants[1]!],
    canShareGlobally: false,
  },
});
