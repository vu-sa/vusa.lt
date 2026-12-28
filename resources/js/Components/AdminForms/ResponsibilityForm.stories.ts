import preview from '#storybook/preview';
import { text } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import { phoneStory } from '@/mocks/phoneStory';

import ResponsibilityForm from './ResponsibilityForm.vue';

/** Name and description; who holds it is managed on the record. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Access/Responsibility form',
  component: ResponsibilityForm,
  globals: { surface: 'admin' },
  args: {
    responsibility: {
      id: 'role-1',
      title: text('Rezervacijų administravimas', 'Reservation management'),
      description: text('Tvirtina ir išduoda išteklius.', 'Approves and hands out resources.'),
    },
  },
});

export default meta;

export const Create = meta.story({
  args: { responsibility: {}, rememberKey: 'CreateResponsibility' },
});

export const Edit = meta.story();

/** The system relies on this one, so the form says what for. */
export const WithPurpose = meta.story({
  tags: ['variant'],
  args: {
    responsibility: {
      id: 'role-2',
      title: text('Išteklių administravimas', 'Resource administration'),
      description: text(
        'Prižiūri išteklius ir patvirtina jų rezervacijas.',
        'Looks after resources and approves their reservations.',
      ),
      purpose_label: 'Išteklių administravimas',
    },
  },
});

export const Phone = meta.story({ ...phoneStory });
