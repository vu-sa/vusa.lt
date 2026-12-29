import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { people, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';
import { personPhotoRoutes, personPhotos, photoTerms } from '@/mocks/personPhotoFixtures';

import ShowProfile from './ShowProfile.vue';

const defaultUser = {
  ...people[0],
  phone: '+370 600 00000',
  facebook_url: null,
  pronouns: text('ji / jos', 'she / her'),
  show_pronouns: true,
  roles: [],
  current_duties: [],
  has_password: true,
  profile_photo_media: personPhotos[0],
  ...timestamps,
};

/** A person’s own profile, password and accessibility. */
const meta = preview.meta({
  ...pageForm({ apiRoutes: personPhotoRoutes }),
  title: 'Admin/Home and account/Profile',
  component: ShowProfile,
  globals: { surface: 'admin' },
  argTypes: {
    user: { control: false },
  },
  args: {
    user: defaultUser as never,
    photoTerms,
  },
});

export default meta;

export const Default = meta.story();

/** Microsoft sign-in account with no local password: the password button and section are omitted. */
export const WithoutPassword = meta.story({
  args: {
    user: { ...defaultUser, has_password: false } as never,
  },
});

export const ChangePassword = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Keisti slaptažodį' }));
    const currentPassword = await canvas.findByLabelText(/Dabartinis slaptažodis/);
    await expect(currentPassword).toBeVisible();
    await expect(currentPassword).toHaveFocus();
  },
});

/** The integration coordinator's duty takes a second photo for the curators page. */
export const DutyPhoto = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: /Integracijos koordinatorė/ }));
    const field = await screen.findByText('Nuotrauka kuratorių puslapyje');
    await waitFor(() => expect(field).toBeVisible());
  },
});

export const DeletePhoto = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const library = within(await within(canvasElement).findByTestId('photo-library'));
    await userEvent.click((await library.findAllByRole('button', { name: 'Ištrinti' }))[1]!);
    const consequence = await screen.findByText(/nebebus rodoma prie šių pareigų/);
    await waitFor(() => expect(consequence).toBeVisible());
  },
});
