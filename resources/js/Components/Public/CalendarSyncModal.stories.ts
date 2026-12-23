import { expect, screen, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame, openOverlay, OverlayTrigger } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import CalendarSyncModal from './CalendarSyncModal.vue';

/** How to subscribe to the event calendar from Google Calendar or Outlook. */
const meta = preview.meta({
  title: 'Public/CalendarSyncModal',
  component: CalendarSyncModal,
  globals: { surface: 'public' },
  args: { showModal: false },
  argTypes: { showModal: { table: { disable: true } } },
  render: () => ({
    components: { CalendarSyncModal, OverlayTrigger },
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Sinchronizuoti kalendorių">
        <CalendarSyncModal :show-modal="open" @close="setOpen(false)" />
      </OverlayTrigger>`,
  }),
  play: openOverlay,
});

export default meta;

export const Default = meta.story();

export const Phone = Default.extend({
  ...phoneStory,
  play: async (context) => {
    if (inDocsFrame()) {
      return;
    }

    await openOverlay(context);
    const dialog = await screen.findByRole('dialog');
    await waitFor(() => expect(dialog.scrollWidth).toBe(dialog.clientWidth));
    for (const tab of screen.getAllByRole('tab')) {
      await expect(tab.scrollWidth).toBeLessThanOrEqual(tab.clientWidth);
    }
  },
});
