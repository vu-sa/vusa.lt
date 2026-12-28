import { expect, screen, userEvent, within } from 'storybook/test';

import { inDocsFrame } from '@/mocks/overlayStory';

/** Opens the conversation from the last waiting item's menu, as the receiving commission does. */
export async function openHandoffThread({ canvasElement }: { canvasElement: HTMLElement }): Promise<void> {
  if (inDocsFrame()) return;

  const section = within(await within(canvasElement).findByTestId('pending-agenda-section'));
  await userEvent.click(section.getAllByTestId('record-overflow-trigger').at(-1)!);
  await userEvent.click(await screen.findByRole('menuitem', { name: /Pokalbis tarp institucijų/ }));
  const sheet = within(await screen.findByTestId('handoff-thread-sheet'));
  await expect(await sheet.findByText(/posėdis kitą antradienį/)).toBeVisible();
}
