import preview from '#storybook/preview';
import { people, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import SupportRequestForm from './SupportRequestForm.vue';

/** Reports a problem or an idea about the platform. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/System/Support request form',
  component: SupportRequestForm,
  globals: { surface: 'admin' },
  args: {
    types: [
      { id: 1, name: text('Klaida', 'Bug') },
      { id: 2, name: text('Idėja', 'Idea') },
    ],
    areas: [
      { id: 1, name: text('Mano VU SA', 'Mano VU SA') },
      { id: 2, name: text('Viešas puslapis', 'Public website') },
    ],
    roles: [{ id: 'role-3', name: 'Komunikacija', users: people }],
    backUrl: '/mano/support-requests',
  },
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: {
    supportRequest: {
      id: 'request-1',
      support_service_id: 1,
      support_request_type_id: 1,
      support_request_area_id: 1,
      visibility: 'private',
      status: 'reviewing',
      title: 'Neatsidaro posėdžio puslapis',
      description: 'Paspaudus posėdį rodomas tuščias langas.',
      context_url: 'https://www.vusa.lt/mano',
      roles: [],
      media: [],
      ...timestamps,
    },
  },
});
