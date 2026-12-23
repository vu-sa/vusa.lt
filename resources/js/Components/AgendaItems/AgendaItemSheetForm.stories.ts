import { useForm } from '@inertiajs/vue3';

import preview from '#storybook/preview';
import { agendaItem, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';
import { agendaItemFormData } from '@/Composables/useAgendaItemAutosave';

import AgendaItemSheetForm from './AgendaItemSheetForm.vue';

type StoryProps = Omit<InstanceType<typeof AgendaItemSheetForm>['$props'], 'form'>;

/** Details of one agenda item; votes have their own sheet. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(AgendaItemSheetForm, 'Redaguoti klausimą', () => ({ form: useForm(agendaItemFormData(agendaItem)) })),
  title: 'Admin/Forms/Representation/Agenda item',
  component: AgendaItemSheetForm as new () => { $props: StoryProps },
  globals: { surface: 'admin' },
  args: {
    open: false,
    saveThen: callback => callback(),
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
