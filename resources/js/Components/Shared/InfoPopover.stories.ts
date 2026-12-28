import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';

import InfoPopover from './InfoPopover.vue';

interface InfoPopoverArgs {
  compact: boolean;
}

/**
 * Info icon that opens a short inline explanation on both surfaces, by click, tap or keyboard.
 * Use Patterns/InfoHint to explain an admin chart or number, which it names for screen readers.
 */
const meta = preview.type<{ args: InfoPopoverArgs }>().meta({
  title: 'Shared/Controls/Info popover',
  component: InfoPopover,
  argTypes: {
    compact: { control: 'boolean' },
  },
  args: {
    compact: false,
  },
  parameters: { controls: { include: ['compact'] } },
  render: (args) => ({
    components: { InfoPopover },
    setup: () => ({ args }),
    template: `
      <div class="flex items-center gap-2 bg-background p-10 text-sm text-foreground">
        <span>Kvorumas skaičiuojamas pagal tarybos narių skaičių</span>
        <InfoPopover :compact="args.compact">
          Sprendimas galioja, kai posėdyje dalyvauja daugiau nei pusė narių.
        </InfoPopover>
      </div>
    `,
  }),
});

export default meta;

export const Default = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const trigger = within(canvasElement).getByRole('button', { name: 'Plačiau' });
    await userEvent.click(trigger);
    const text = await screen.findByText(/Sprendimas galioja/);
    await waitFor(() => expect(text).toBeVisible());

    await userEvent.keyboard('{Escape}');
    await waitFor(() => expect(text).not.toBeInTheDocument());
    await expect(trigger).toHaveFocus();
  },
});

export const Compact = meta.story({
  args: { compact: true },
  play: async ({ canvasElement }) => {
    const trigger = within(canvasElement).getByRole('button', { name: 'Plačiau' });
    const touchArea = getComputedStyle(trigger, '::after');
    await expect(parseFloat(touchArea.width)).toBeGreaterThanOrEqual(44);
    await expect(parseFloat(touchArea.height)).toBeGreaterThanOrEqual(44);
  },
});
