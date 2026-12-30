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

/** The integration coordinator's duty has a second card, for the photo above the curators. */
export const DutyPhoto = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: /Nuotrauka virš kuratorių/ }));
    const dialog = within(await screen.findByRole('dialog'));
    const use = await dialog.findByText('Naudojama: Integracijos koordinatorė (virš kuratorių)');
    await waitFor(() => expect(use).toBeVisible());
    await expect(dialog.getByRole('button', { name: 'Naudoti įprastą nuotrauką' })).toBeVisible();
  },
});

export const DeletePhoto = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: /Nuotrauka virš kuratorių/ }));
    await userEvent.click(await screen.findByRole('button', { name: 'Ištrinti' }));
    const consequence = await screen.findByText(/nebebus rodoma prie šių pareigų/);
    await waitFor(() => expect(consequence).toBeVisible());
  },
});
