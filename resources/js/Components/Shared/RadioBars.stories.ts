import { watchEffect } from 'vue';

import preview from '#storybook/preview';
import { createStartFmProvider } from '@/Composables/useStartFm';

import RadioBars from './RadioBars.vue';

interface BarsArgs {
  muted: boolean;
}

/**
 * Bars that move with START FM, beside its name in the player. They take no props: the radio itself says
 * whether it can be heard. Stories have no live stream, so they show the motion used where the sound
 * cannot be read, as on phones. For loading, use `Spinner`.
 */
const meta = preview.type<{ args: BarsArgs }>().meta({
  title: 'Shared/Controls/Radio bars',
  component: RadioBars,
  args: { muted: false },
  render: (args) => ({
    components: { RadioBars },
    setup() {
      const radio = createStartFmProvider();
      radio.status.value = 'playing';
      watchEffect(() => {
        radio.muted.value = args.muted;
      });
    },
    template: `<span class="flex items-center gap-2 text-sm font-semibold text-foreground">START FM <RadioBars /></span>`,
  }),
});

export default meta;

export const Default = meta.story();

export const Muted = meta.story({ args: { muted: true } });
