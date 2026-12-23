import preview from '#storybook/preview';
import { overlayStory } from '@/mocks/overlayStory';

import ConfirmDialog from './ConfirmDialog.vue';

/** Asks before something that is hard to undo. */
const meta = preview.meta({
  ...overlayStory(ConfirmDialog, 'Ištrinti'),
  title: 'Admin/Patterns/Confirm dialog',
  component: ConfirmDialog,
  globals: { surface: 'admin' },
  args: {
    open: false,
    title: 'Ištrinti priskyrimą?',
    description: 'Pareigybės laikotarpis bus pašalintas.',
    confirmLabel: 'Ištrinti',
    destructive: true,
  },
});

export default meta;

export const Destructive = meta.story();
