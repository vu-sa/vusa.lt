import preview from '#storybook/preview';
import { publicTemplate, staffEvaluationTemplate } from '@/mocks/agendaTemplates';
import { dutyTypes, institutionTypes, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import TypeForm from './TypeForm.vue';

/** Institution and duty types share one form. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Types and categories/Type form',
  component: TypeForm,
  globals: { surface: 'admin' },
  args: {
    typeKind: 'institutionType',
    type: {
      id: 2,
      title: text('Fakulteto taryba', 'Faculty council'),
      short_name: text('Taryba', 'Council'),
      description: text('<p>Aukščiausias fakulteto valdymo organas.</p>'),
      parent_id: 1,
      slug: 'fakulteto-taryba',
      ...timestamps,
    } as never,
    contentTypes: institutionTypes,
    agendaTemplates: [staffEvaluationTemplate, publicTemplate],
  },
});

export default meta;

export const InstitutionType = meta.story();

export const CreateDutyType = meta.story({
  args: {
    typeKind: 'dutyType',
    type: {
      title: text(),
      short_name: text(),
      description: text(),
      parent_id: null,
      slug: '',
    } as never,
    contentTypes: dutyTypes,
    agendaTemplates: [],
    rememberKey: 'CreateDutyType',
  },
});
