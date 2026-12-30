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

const openPhoto = async (canvasElement: HTMLElement, name: RegExp) => {
  await userEvent.click(await within(canvasElement).findByRole('button', { name }));

  return within(await screen.findByRole('dialog'));
};

/** The profile photo follows to duties without their own, so those can't be unticked here. */
export const ProfilePhotoPlaces = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const dialog = await openPhoto(canvasElement, /Nuotrauka · Profilis · 2 pareigybės/);
    await waitFor(() => expect(dialog.getByLabelText(/^Profilis/)).toBeVisible());
    await expect(dialog.getByLabelText(/^Profilis/)).toBeChecked();
    await expect(dialog.getByLabelText(/^Studentų atstovė/)).toBeChecked();
    await expect(dialog.getByLabelText(/^Studentų atstovė/)).toBeDisabled();
  },
});

export const ChoosePhotoPlaces = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const dialog = await openPhoto(canvasElement, /Niekur nenaudojama/);
    const save = dialog.getByRole('button', { name: 'Išsaugoti' });
    await expect(save).toBeDisabled();
    await userEvent.click(dialog.getByLabelText(/^Studentų atstovė/));
    await expect(save).toBeEnabled();
  },
});

export const DeletePhoto = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const dialog = await openPhoto(canvasElement, /Nuotrauka · 1 pareigybė$/);
    await userEvent.click(dialog.getByRole('button', { name: 'Ištrinti' }));
    const consequence = await screen.findByText(/nebebus rodoma prie šių pareigų/);
    await waitFor(() => expect(consequence).toBeVisible());
  },
});
