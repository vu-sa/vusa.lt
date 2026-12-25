import { useForm } from '@inertiajs/vue3';

import preview from '#storybook/preview';
import { agendaItem, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';
import { agendaItemFormData } from '@/Composables/useAgendaItemAutosave';

import AgendaItemVotesSheetForm from './AgendaItemVotesSheetForm.vue';

type StoryProps = Omit<InstanceType<typeof AgendaItemVotesSheetForm>['$props'], 'form'>;

/** Votes of one agenda item: titles, notes, order and the main one. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(AgendaItemVotesSheetForm, 'Redaguoti balsavimus', () => ({ form: useForm(agendaItemFormData(agendaItem)) })),
  title: 'Admin/Forms/Representation/Votes',
  component: AgendaItemVotesSheetForm as new () => { $props: StoryProps },
  globals: { surface: 'admin' },
  args: {
    open: false,
    saveThen: callback => callback(),
    createdAt: timestamps.created_at,
    updatedAt: timestamps.updated_at,
  },
});

export default meta;

export const Default = meta.story();
