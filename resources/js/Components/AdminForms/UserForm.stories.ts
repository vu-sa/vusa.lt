import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { people, tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import { useForm } from '@/mocks/inertia.storybook';
import { inDocsFrame } from '@/mocks/overlayStory';

import UserForm from './UserForm.vue';

/** A person’s own details; duties are managed on the record. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/People/Member form',
  component: UserForm,
  globals: { surface: 'admin' },
  args: {
    user: {
      ...people[0],
      phone: '+370 600 00000',
      facebook_url: null,
      pronouns: text('ji / jos', 'she / her'),
      show_pronouns: true,
      current_duties: [],
      ...timestamps,
    } as never,
  },
});

export default meta;

/** A user cannot exist without a duty, so creating one asks for the first. */
export const Create = meta.story({
  args: {
    user: {
      name: '',
      email: '',
      phone: null,
      facebook_url: null,
      profile_photo_path: null,
      pronouns: text(),
      show_pronouns: false,
    } as never,
    tenantsWithDuties: [
      {
        ...tenants[2],
        institutions: [
          {
            id: 'inst-1',
            name: 'MIF taryba',
            duties: [
              { id: 'duty-1', name: 'Pirmininkas' },
              { id: 'duty-2', name: 'Studentų atstovas' },
            ],
          },
        ],
      },
    ] as never,
    permissableTenants: tenants as never,
    rememberKey: 'CreateUser',
  },
});

export const Edit = meta.story();

export const PossibleDuplicate = meta.story({
  args: {
    existingDuplicates: [
      {
        id: 'user-9',
        name: 'Ieva Petrauskaitė',
        reason: 'name',
        tenants: ['VU SA MIF'],
        duties_count: 2,
        email_masked: 'i***@vusa.lt',
        can_manage: true,
        email: 'ieva@vusa.lt',
        keepable_ids: ['user-1', 'user-9'],
      },
    ],
  },
});

/** Only a super administrator changes the name and sign-in address of someone from another unit. */
export const LockedIdentity = meta.story({ args: { canUpdateIdentity: false } });

/** A @vusa.lt address usually belongs to a duty; the ones that also sign in are listed. */
export const DutyEmail = meta.story({
  args: {
    user: {
      ...people[0],
      email: 'ieva@vusa.lt',
      phone: null,
      facebook_url: 'https://www.facebook.com/ieva',
      pronouns: text(),
      show_pronouns: false,
      current_duties: [{ id: 'duty-2', name: 'Pirmininkas', email: 'mif@vusa.lt' }],
      ...timestamps,
    } as never,
  },
});

/** The server refuses an address that is already in use as soon as the field is left, before saving. */
export const EmailTaken = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const form = useForm.mock.results.at(-1)!.value;
    form.validate.mockImplementation(() =>
      form.setError('email', 'Toks el. pašto adresas jau yra.'),
    );

    const canvas = within(canvasElement);
    const email = await canvas.findByRole('textbox', { name: /El\. paštas/ });
    await userEvent.clear(email);
    await userEvent.type(email, 'ieva@stud.vu.lt');
    await userEvent.tab();

    await expect(
      await canvas.findByText('Toks el. pašto adresas jau yra.', { selector: '#user-email-error' }),
    ).toBeVisible();
  },
});
