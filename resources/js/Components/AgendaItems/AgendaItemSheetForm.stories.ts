import preview from '#storybook/preview';
import { text, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';
import { useForm } from '@/mocks/inertia.storybook';
import { agendaItemFormData } from '@/Composables/useAgendaItemAutosave';

import AgendaItemSheetForm from './AgendaItemSheetForm.vue';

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

/** Details of one agenda item; votes have their own sheet. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(AgendaItemSheetForm, 'Redaguoti klausimą'),
  title: 'Admin/Forms/Representation/Agenda item',
  component: AgendaItemSheetForm,
  globals: { surface: 'admin' },
  args: {
    open: false,
    form,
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
