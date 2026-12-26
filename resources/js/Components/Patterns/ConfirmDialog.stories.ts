import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';

import ConfirmDialog from './ConfirmDialog.vue';

const overlay = overlayStory(ConfirmDialog, 'Ištrinti');

/** Asks before something that is hard to undo. */
const meta = preview.meta({
  ...overlay,
  title: 'Admin UI/Overlays/Confirm dialog',
  component: ConfirmDialog,
  globals: { surface: 'admin' },
  argTypes: {
    ...overlay.argTypes,
    title: { control: 'text' },
    description: { control: 'text' },
    confirmLabel: { control: 'text' },
    confirmationText: { control: 'text' },
    destructive: { control: 'boolean' },
    confirmDisabled: { control: 'boolean' },
  },
  args: {
    open: false,
    title: 'Ištrinti priskyrimą?',
    description: 'Pareigybės laikotarpis bus pašalintas.',
    confirmLabel: 'Ištrinti',
    confirmationText: '',
    destructive: true,
    confirmDisabled: false,
  },
  parameters: {
    controls: {
      include: ['title', 'description', 'confirmLabel', 'confirmationText', 'destructive', 'confirmDisabled'],
    },
  },
});

export default meta;

export const Destructive = meta.story();

/** Irreversible deletes stay disabled until the exact target text is typed. */
export const TypedConfirmation = meta.story({
  args: {
    title: 'Ištrinti padalinį visam laikui?',
    description: 'Šio veiksmo atšaukti nebus galima.',
    confirmLabel: 'Ištrinti visam laikui',
    confirmationText: 'VU SA MIF',
    destructive: true,
  },
  play: async (context) => {
    if (inDocsFrame()) {
      return;
    }

    await openOverlay(context);
    const dialog = within(await screen.findByRole('alertdialog'));
    const confirmButton = dialog.getByRole('button', { name: 'Ištrinti visam laikui' });
    const input = dialog.getByRole('textbox');

    await expect(confirmButton).toBeDisabled();
    await userEvent.type(input, 'VU SA');
    await expect(confirmButton).toBeDisabled();
    await userEvent.clear(input);
    await userEvent.type(input, 'VU SA MIF');
    await waitFor(() => expect(confirmButton).toBeEnabled());
  },
});
