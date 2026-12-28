import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import SpotlightPopover from './SpotlightPopover.vue';

/** Introduces a feature beside the control it belongs to. Use InfoHint for lasting help. */
const meta = preview.meta({
  title: 'Admin UI/Overlays/Spotlight popover',
  component: SpotlightPopover,
  globals: { surface: 'admin' },
  args: {
    title: 'Greitieji filtrai',
    description: 'Rodyk tik savo padalinio įrašus.',
    side: 'top',
    align: 'end',
  },
  parameters: { docs: { story: { inline: false, height: '460px' } } },
  render: (args) => ({
    components: { Button, SpotlightPopover },
    setup: () => ({ args }),
    template: `
      <div class="flex justify-center gap-8 pt-60 pb-20">
        <SpotlightPopover v-bind="args"><Button type="button" variant="outline">Filtrai</Button></SpotlightPopover>
        <Button type="button" variant="outline">Atnaujinti</Button>
      </div>
    `,
  }),
});

export default meta;

export const Default = meta.story();

export const HoverAndNotch = meta.story({
  tags: ['variant'],
  globals: { viewport: { value: 'desktop', isRotated: false } },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const user = userEvent.setup();
    const canvas = within(canvasElement);
    const trigger = canvas.getByRole('button', { name: 'Filtrai' });
    const other = canvas.getByRole('button', { name: 'Atnaujinti' });
    other.focus();

    await user.hover(trigger);
    const panel = await screen.findByRole('dialog', { name: 'Greitieji filtrai' });
    await expect(panel).toBeVisible();
    await expect(within(panel).getByText('Rodyk tik savo padalinio įrašus.')).toBeVisible();
    await expect(document.activeElement).toBe(other);
    await user.hover(other);
    await waitFor(() => expect(panel).not.toBeInTheDocument());

    const notch = canvas.getByRole('button', { name: 'Kas naujo?' });
    notch.focus();
    await user.keyboard('{Enter}');
    const opened = await screen.findByRole('dialog');
    const dismiss = within(opened).getByRole('button', { name: 'Supratau' });
    await waitFor(() => {
      const anchor = trigger.closest('[data-slot="spotlight-popover"]')!.getBoundingClientRect();
      const bounds = opened.getBoundingClientRect();
      expect(document.activeElement).toBe(dismiss);
      expect(bounds.bottom).toBeLessThanOrEqual(anchor.top + 2);
      expect(Math.abs(bounds.right - anchor.right)).toBeLessThanOrEqual(2);
    });

    await user.keyboard('{Escape}');
    await waitFor(() => expect(opened).not.toBeInTheDocument());
    await expect(notch).toBeVisible();
  },
});

export const AutoOpenWhileInView = meta.story({
  ...phoneStory,
  tags: ['variant'],
  args: { side: 'bottom', align: 'start' },
  render: (args) => ({
    components: { Button, SpotlightPopover },
    setup: () => ({ args }),
    template: `
      <div class="h-96 overflow-auto px-6" data-testid="spotlight-scroll">
        <div class="h-[28rem]" aria-hidden="true" />
        <SpotlightPopover v-bind="args"><Button type="button" variant="outline">Filtrai</Button></SpotlightPopover>
        <div class="h-64" aria-hidden="true" />
        <SpotlightPopover title="Rikiavimas" description="Keisk įrašų eilės tvarką." :auto-open-delay="900">
          <Button type="button" variant="outline">Rikiuoti</Button>
        </SpotlightPopover>
        <div class="h-96" aria-hidden="true" />
      </div>
    `,
  }),
  play: async ({ mount }) => {
    if (inDocsFrame()) {
      await mount();
      return;
    }

    const { matchMedia } = window;
    window.matchMedia = (query) =>
      matchMedia.call(window, query === '(hover: hover)' ? 'not all' : query);
    try {
      const canvas = await mount();
      const scroller = canvas.getByTestId('spotlight-scroll');
      const [notch] = within(scroller).getAllByRole('button', { name: 'Kas naujo?' });
      await expect(screen.queryByRole('dialog')).toBeNull();

      scroller.scrollTop = 304;
      await new Promise<void>((resolve) => {
        requestAnimationFrame(() => requestAnimationFrame(() => resolve()));
      });
      await expect(screen.queryByRole('dialog')).toBeNull();
      scroller.scrollTop = 574;
      // The second trigger rests in view longer than the first trigger's auto-open delay.
      const sortingTitle = await screen.findByText('Rikiavimas', {}, { timeout: 2000 });
      await expect(sortingTitle).toBeVisible();
      await expect(screen.queryByText('Greitieji filtrai')).toBeNull();

      scroller.scrollTop = 304;
      const filtersTitle = await screen.findByText('Greitieji filtrai', {}, { timeout: 2000 });
      const panel = filtersTitle.closest<HTMLElement>('[role="dialog"]')!;
      await expect(within(panel).getByText('Greitieji filtrai')).toBeVisible();

      scroller.scrollTop = 0;
      await waitFor(() => expect(panel).not.toBeInTheDocument());
      await expect(notch).toBeInTheDocument();

      scroller.scrollTop = 304;
      await userEvent.click(notch!);
      const reopened = await screen.findByRole('dialog');
      await waitFor(() => expect(reopened).toBeVisible());
      await userEvent.keyboard('{Escape}');
      await waitFor(() => expect(reopened).not.toBeInTheDocument());
    } finally {
      window.matchMedia = matchMedia;
    }
  },
});
