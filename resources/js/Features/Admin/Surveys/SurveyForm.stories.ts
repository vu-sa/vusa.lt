import preview from '#storybook/preview';
import { makeTemplateChoice } from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { tenants, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import { TenantType } from '@/Types/enums';

import SurveyForm from './SurveyForm.vue';

const assignableTenants = tenants.map((tenant, index) => ({
  id: tenant.id,
  shortname: tenant.shortname,
  type: index === 0 ? TenantType.Pagrindinis : TenantType.Padalinys,
}));

/** Full-page form for creating or editing a survey's metadata, schedule, visibility and starting template. */
const meta = preview.meta({
  ...pageForm({
    apiRoutes: {
      'surveyTemplates.choices': {
        success: true,
        data: [
          makeTemplateChoice({
            id: 'tpl-survey-1',
            kind: 'survey',
            name: 'Metinė dėstymo kokybės apklausa',
            version_id: 'ver-1',
            question_count: 10,
          }),
        ],
      },
    },
  }),
  title: 'Admin/Surveys/Survey form',
  component: SurveyForm,
  globals: { surface: 'admin' },
  args: {
    assignableTenants,
  },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: {
    survey: {
      id: 'survey-1',
      tenant_id: assignableTenants[0]!.id,
      name: { lt: 'Rudens semestro apklausa', en: 'Autumn semester survey' },
      description: { lt: 'Renkame studentų atsiliepimus apie studijų kokybę.', en: '' },
      welcome_text: { lt: 'Atsakymai yra anoniminiai.', en: '' },
      starts_at: '2026-09-15 09:00:00',
      ends_at: '2026-10-05 23:55:00',
      is_anonymous: true,
      is_listed: true,
      ...timestamps,
    },
    enableDelete: true,
  },
});
