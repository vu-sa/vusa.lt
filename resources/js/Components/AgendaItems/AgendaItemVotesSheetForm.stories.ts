import preview from '#storybook/preview';
import { text, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';
import { useForm } from '@/mocks/inertia.storybook';
import { agendaItemFormData } from '@/Composables/useAgendaItemAutosave';

import AgendaItemVotesSheetForm from './AgendaItemVotesSheetForm.vue';

const form = useForm({ ...agendaItemFormData({
  title: text('Dėl studijų programų vertinimo', 'On study programme evaluation'),
  type: 'voting',
  description: text('Pristatomi vertinimo rezultatai.'),
  student_position: text('Pritariame, jei bus įtraukti studentai.'),
  start_time: '15:00',
  end_time: '15:30',
  votes: [
    { id: 'vote-1', is_main: true, title: text('Dėl programos tvirtinimo'), note: text(), student_vote: 'positive', decision: 'positive', student_benefit: 'positive', order: 0 },
    { id: 'vote-2', is_main: false, title: text('Dėl komisijos sudėties'), note: text('Balsuota slaptai.'), student_vote: null, decision: null, student_benefit: null, order: 1 },
  ],
}) }) as never;

/** Votes of one agenda item: titles, notes, order and the main one. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(AgendaItemVotesSheetForm, 'Redaguoti balsavimus'),
  title: 'Admin/Forms/Representation/Votes',
  component: AgendaItemVotesSheetForm,
  globals: { surface: 'admin' },
  args: {
    open: false,
    form,
    saveThen: callback => callback(),
    createdAt: timestamps.created_at,
    updatedAt: timestamps.updated_at,
  },
});

export default meta;

export const Default = meta.story();
