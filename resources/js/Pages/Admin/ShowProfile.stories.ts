import preview from '#storybook/preview';
import { people, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import ShowProfile from './ShowProfile.vue';

/** A person’s own profile, password and accessibility. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Home and account/Profile',
  component: ShowProfile,
  globals: { surface: 'admin' },
  argTypes: {
    user: { control: false },
  },
  args: {
    user: { ...people[0], phone: '+370 600 00000', facebook_url: null, pronouns: text('ji / jos', 'she / her'), show_pronouns: true, roles: [], current_duties: [], has_password: true, ...timestamps } as never,
  },
});

export default meta;

export const Default = meta.story();
