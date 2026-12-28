import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { nextTick } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';

import FeedbackPopover from './FeedbackPopover.vue';

/**
 * A "report an issue" button that surfaces next to text a reader selects, so feedback can be tied
 * to the exact passage it's about. Select any part of the sample paragraph below to see it appear.
 */
const meta = preview.meta({
  title: 'Public/Chrome/Feedback popover',
  component: FeedbackPopover,
  globals: { surface: 'public' },
  parameters: { docs: { story: { inline: false, height: '360px' } } },
  render: () => ({
    components: { FeedbackPopover },
    template: `
      <div class="max-w-prose p-12" style="padding: 3rem;">
        <p data-testid="sample-text">
          VU SA atstovauja Vilniaus universiteto studentams — pažymėkite šį sakinį pele, kad
          pamatytumėte grįžtamojo ryšio mygtuką.
        </p>
        <FeedbackPopover />
      </div>
    `,
  }),
});

export default meta;

export const Default = meta.story();

// Synthetic mouse events keep the browser from collapsing the selection.
async function selectAndRelease(canvasElement: HTMLElement) {
  const paragraph = within(canvasElement).getByTestId('sample-text');
  const range = document.createRange();
  range.selectNodeContents(paragraph);

  const selection = window.getSelection();
  selection?.removeAllRanges();
  selection?.addRange(range);
  document.dispatchEvent(new Event('selectionchange'));

  document.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
  await nextTick();
  document.dispatchEvent(new MouseEvent('mouseup', { bubbles: true }));
}

export const PopoverOnSelection = Default.extend({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    try {
      await selectAndRelease(canvasElement);
      const button = await screen.findByRole('button', { name: 'Pranešk apie klaidą!' });
      await waitFor(() => expect(button).toBeVisible());
    } finally {
      window.getSelection()?.removeAllRanges();
    }
  },
});

export const FeedbackDialog = Default.extend({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    try {
      await selectAndRelease(canvasElement);
      const trigger = await screen.findByRole('button', { name: 'Pranešk apie klaidą!' });
      await waitFor(() => expect(trigger).toBeVisible());
      await userEvent.click(trigger);

      const dialog = within(await screen.findByRole('dialog'));
      await waitFor(() =>
        expect(dialog.getByRole('heading', { name: 'Pranešk apie klaidą!' })).toBeVisible(),
      );
      await expect(
        dialog.getByText('VU SA atstovauja Vilniaus universiteto studentams', { exact: false }),
      ).toBeVisible();
    } finally {
      window.getSelection()?.removeAllRanges();
    }
  },
});
