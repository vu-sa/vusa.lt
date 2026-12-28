import { expect, userEvent, within } from 'storybook/test';

import { inDocsFrame } from '@/mocks/overlayStory';

/** Opens the conversation inside the item's journey, where both institutions find it. */
export async function openHandoffThread({
  canvasElement,
}: {
  canvasElement: HTMLElement;
}): Promise<void> {
  if (inDocsFrame()) return;

  const journey = within(await within(canvasElement).findByTestId('agenda-item-journey'));
  await userEvent.click(await journey.findByTestId('handoff-thread-toggle'));
  await expect(await journey.findByText(/posėdis kitą antradienį/)).toBeVisible();
}
