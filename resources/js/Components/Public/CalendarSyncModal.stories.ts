import { expect, screen } from 'storybook/test';

import preview from '#storybook/preview';

import CalendarSyncModal from './CalendarSyncModal.vue';

/** How to subscribe to the event calendar from Google Calendar or Outlook. */
const meta = preview.meta({
  title: 'Public/CalendarSyncModal',
  component: CalendarSyncModal,
  globals: { surface: 'public' },
  tags: ['!autodocs'],
  args: { showModal: true },
});

export default meta;

export const Default = meta.story();

export const Phone = meta.story({
  globals: { viewport: { value: 'phone', isRotated: false } },
  play: async () => {
    const dialog = await screen.findByRole('dialog');
    await expect(dialog.scrollWidth).toBe(dialog.clientWidth);
    for (const tab of screen.getAllByRole('tab')) {
      await expect(tab.scrollWidth).toBeLessThanOrEqual(tab.clientWidth);
    }
  },
});
