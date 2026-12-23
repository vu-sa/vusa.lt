import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';

import FeedbackPopover from './FeedbackPopover.vue';

/**
 * A "report an issue" button that surfaces next to text a reader selects, so feedback can be tied
 * to the exact passage it's about. Select any part of the sample paragraph below to see it appear.
 */
const meta = preview.meta({
  title: 'Public/FeedbackPopover',
  component: FeedbackPopover,
  globals: { surface: 'public' },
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

async function wait(ms: number) {
  return new Promise(resolve => setTimeout(resolve, ms));
}

/**
 * Selects the sample paragraph, then fires an untrusted mousedown → mouseup pair so `useMousePressed`
 * flips on release without Playwright's trusted click collapsing the selection.
 */
async function selectAndRelease(canvasElement: HTMLElement) {
  const paragraph = within(canvasElement).getByTestId('sample-text');
  const range = document.createRange();
  range.selectNodeContents(paragraph);

  const selection = window.getSelection();
  selection?.removeAllRanges();
  selection?.addRange(range);
  await wait(50);

  document.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
  await wait(20);
  document.dispatchEvent(new MouseEvent('mouseup', { bubbles: true }));
  await wait(20);
}

export const PopoverOnSelection = meta.story({
  play: async ({ canvasElement }) => {
    await selectAndRelease(canvasElement);

    const button = await screen.findByRole('button', { name: 'Pranešk apie klaidą!' });
    await waitFor(() => expect(button).toBeVisible());
  },
});

export const FeedbackDialog = meta.story({
  play: async ({ canvasElement }) => {
    await selectAndRelease(canvasElement);

    const trigger = await screen.findByRole('button', { name: 'Pranešk apie klaidą!' });
    await userEvent.click(trigger);

    const dialog = within(await screen.findByRole('dialog'));
    await waitFor(() => expect(dialog.getByRole('heading', { name: 'Pranešk apie klaidą!' })).toBeVisible());
    await expect(dialog.getByText('VU SA atstovauja Vilniaus universiteto studentams', { exact: false })).toBeVisible();
  },
});
