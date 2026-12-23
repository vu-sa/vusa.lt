import preview from '#storybook/preview';
import { people, tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import UserForm from './UserForm.vue';

/** A person’s own details; duties are managed on the record. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/People/User',
  component: UserForm,
  globals: { surface: 'admin' },
  args: {
    user: { ...people[0], phone: '+370 600 00000', facebook_url: null, pronouns: text('ji / jos', 'she / her'), show_pronouns: true, current_duties: [], ...timestamps } as never,
  },
});

export default meta;

/** A user cannot exist without a duty, so creating one asks for the first. */
export const Create = meta.story({
  args: {
    user: { name: '', email: '', phone: null, facebook_url: null, profile_photo_path: null, pronouns: text(), show_pronouns: false } as never,
    tenantsWithDuties: [{
      ...tenants[2],
      institutions: [{ id: 'inst-1', name: 'MIF taryba', duties: [{ id: 'duty-1', name: 'Pirmininkas' }, { id: 'duty-2', name: 'Studentų atstovas' }] }],
    }] as never,
    permissableTenants: tenants as never,
    rememberKey: 'CreateUser',
  },
});

export const Edit = meta.story();

export const PossibleDuplicate = meta.story({
  args: {
    existingDuplicates: [{ id: 'user-9', name: 'Ieva Petrauskaitė', reason: 'name', tenants: ['VU SA MIF'], duties_count: 2, email_masked: 'i***@vusa.lt', can_manage: true, email: 'ieva@vusa.lt', keepable_ids: ['user-1', 'user-9'] }],
  },
});
