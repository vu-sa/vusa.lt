import { useForm } from '@inertiajs/vue3';

import preview from '#storybook/preview';
import { agendaItemFormData } from '@/Composables/useAgendaItemAutosave';
import { staffEvaluationTemplate } from '@/mocks/agendaTemplates';
import { agendaItem, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import AgendaItemSheetForm from './AgendaItemSheetForm.vue';

type StoryProps = Omit<InstanceType<typeof AgendaItemSheetForm>['$props'], 'form'>;

/** Details of one agenda item; votes have their own sheet. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(AgendaItemSheetForm, 'Redaguoti klausimą', () => ({
    form: useForm(agendaItemFormData(agendaItem)),
  })),
  title: 'Admin/Meetings/Agenda item form',
  component: AgendaItemSheetForm as new () => { $props: StoryProps },
  globals: { surface: 'admin' },
  args: {
    open: false,
    saveThen: (callback) => callback(),
    order: 2,
    canDelete: true,
    createdAt: timestamps.created_at,
    updatedAt: timestamps.updated_at,
  },
});

export default meta;

export const Default = meta.story();

/** VU SA’s own bodies record no student position. */
export const WithoutStudentPosition = meta.story({ args: { requiresStudentPerspective: false } });

/** The template's fields replace the title and texts; the student position is written on the item's page. */
export const WithTemplate = meta.story({
  args: { templateSchema: staffEvaluationTemplate },
  ...overlayStory(AgendaItemSheetForm, 'Redaguoti klausimą', () => ({
    form: useForm(
      agendaItemFormData({
        ...agendaItem,
        title: { lt: staffEvaluationTemplate.title_example, en: '' },
        is_private: true,
        template: staffEvaluationTemplate.key,
        template_data: {
          full_name: 'Minerva Makgonagal',
          position: 'Profesorius',
          procedure: 'attestation',
        },
      }),
    ),
  })),
});
