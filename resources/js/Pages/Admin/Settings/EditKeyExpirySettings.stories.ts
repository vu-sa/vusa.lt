import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { pageForm } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import EditKeyExpirySettings from './EditKeyExpirySettings.vue';

/** Super admins note until when the Microsoft and other access keys are valid. The keys themselves are never entered. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Settings/Key expiry',
  component: EditKeyExpirySettings,
  globals: { surface: 'admin' },
  argTypes: {
    microsoft_login_expires_on: { control: false },
    sharepoint_expires_on: { control: false },
    other_keys: { control: false },
  },
  args: {
    microsoft_login_expires_on: '2027-06-30',
    sharepoint_expires_on: '2027-01-16',
    other_keys: [
      { id: 'key-1', name: 'CARTO API raktas', expires_on: '2027-09-01' },
    ],
  },
});

export default meta;

export const Default = meta.story();

export const Empty = meta.story({
  args: { microsoft_login_expires_on: null, sharepoint_expires_on: null, other_keys: [] },
});

export const AddKey = meta.story({
  args: { other_keys: [] },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const canvas = within(canvasElement);
    await userEvent.click(canvas.getByRole('button', { name: 'Pridėti raktą' }));

    const name = canvas.getByLabelText(/Pavadinimas/);
    await expect(name).toHaveFocus();
    await userEvent.type(name, 'Mailgun');
    await userEvent.click(canvas.getByRole('button', { name: 'Pašalinti raktą „Mailgun“' }));
    await expect(canvas.queryByLabelText(/Pavadinimas/)).toBeNull();
  },
});

export const Phone = meta.story({ ...phoneStory });
