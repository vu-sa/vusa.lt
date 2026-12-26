import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle, DialogTrigger } from '@/Components/ui/dialog';
import { inDocsFrame } from '@/mocks/overlayStory';

import FocusModeFrame from './FocusModeFrame.vue';

/** Expands an existing work area in place. Use a dialog to ask for a decision. */
const meta = preview.meta({
  title: 'Admin UI/Page layouts/Focus mode frame',
  component: FocusModeFrame,
  globals: { surface: 'admin' },
  parameters: { docs: { story: { inline: false, height: '420px' } } },
  args: { label: 'Posėdžių grafikas' },
  render: args => ({
    components: { Button, Dialog, DialogContent, DialogDescription, DialogTitle, DialogTrigger, FocusModeFrame },
    setup: () => ({ args }),
    template: `
      <div class="h-72 overflow-auto p-6" data-slot="admin-scroll-area">
        <FocusModeFrame v-bind="args" v-slot="{ active, toggle }">
          <div class="flex gap-2">
            <Button type="button" variant="outline" :aria-pressed="active" @click="toggle">Visas ekranas</Button>
            <Dialog>
              <DialogTrigger as-child>
                <Button type="button" variant="outline">Legenda</Button>
              </DialogTrigger>
              <DialogContent>
                <DialogTitle>Posėdžių grafiko legenda</DialogTitle>
                <DialogDescription>Taškas žymi posėdį.</DialogDescription>
              </DialogContent>
            </Dialog>
          </div>
        </FocusModeFrame>
        <div class="h-96" aria-hidden="true" />
      </div>
    `,
  }),
});

export default meta;

export const Default = meta.story();

export const FullscreenKeyboard = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const frame = canvas.getByRole('region', { name: 'Posėdžių grafikas' });
    const toggle = canvas.getByRole('button', { name: 'Visas ekranas' });
    const area = canvasElement.querySelector<HTMLElement>('[data-slot="admin-scroll-area"]')!;

    await userEvent.click(toggle);
    await waitFor(() => {
      const bounds = frame.getBoundingClientRect();
      expect(bounds.top).toBeCloseTo(0, 0);
      expect(bounds.left).toBeCloseTo(0, 0);
      expect(bounds.height).toBeCloseTo(window.innerHeight, 0);
      expect(getComputedStyle(area).overflowY).toBe('hidden');
      expect(toggle).toHaveAttribute('aria-pressed', 'true');
    });

    await userEvent.click(canvas.getByRole('button', { name: 'Legenda' }));
    const dialog = await screen.findByRole('dialog', { name: 'Posėdžių grafiko legenda' });
    await waitFor(() => expect(dialog.contains(document.activeElement)).toBe(true));
    await userEvent.keyboard('{Escape}');
    await waitFor(() => expect(dialog).not.toBeInTheDocument());
    await expect(toggle).toHaveAttribute('aria-pressed', 'true');

    await userEvent.keyboard('{Escape}');
    await waitFor(() => {
      expect(toggle).toHaveAttribute('aria-pressed', 'false');
      expect(document.activeElement).toBe(toggle);
      expect(getComputedStyle(area).overflowY).toBe('auto');
    });
    area.scrollTop = 90;
    await expect(area.scrollTop).toBe(90);

    area.scrollTop = 0;
    await userEvent.click(toggle);
    await userEvent.click(toggle);
    await expect(getComputedStyle(area).overflowY).toBe('auto');
  },
});
