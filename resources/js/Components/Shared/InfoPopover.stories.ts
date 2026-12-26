import { expect, screen, userEvent, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';

import InfoPopover from './InfoPopover.vue';

interface InfoPopoverArgs {
  compact: boolean;
}

/**
 * Info-icon tooltip trigger for brief inline explanations on both surfaces.
 * Use Patterns/InfoHint for admin chart or metric disclosures that need richer formatting on touch screens.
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
  render: args => ({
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
  play: async () => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.tab();
    await waitFor(() => expect(screen.getAllByText(/Sprendimas galioja/)[0]).toBeVisible());
  },
});

export const Compact = meta.story({
  args: { compact: true },
});
