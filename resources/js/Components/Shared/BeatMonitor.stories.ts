import { expect, waitFor } from 'storybook/test';
import { computed } from 'vue';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { createStartFmProvider, type MusicFrame } from '@/Composables/useStartFm';
import { mockMusic } from '@/mocks/music';

import BeatMonitor from './BeatMonitor.vue';
import StartFmPlayer from './StartFmPlayer.vue';

/**
 * What the turtle hears and where it puts the beats. A made-up rhythm plays silently until START FM is
 * switched on. For finding out why it nods wrongly to a song; no page uses it.
 */
const meta = preview.type<{ args: { bpm: number; read: () => MusicFrame | null } }>().meta({
  title: 'Shared/Controls/Beat monitor',
  component: BeatMonitor,
  parameters: { layout: 'padded' },
  args: { bpm: 104, read: () => null },
  argTypes: {
    read: { table: { disable: true } },
    bpm: { control: { type: 'range', min: 70, max: 170, step: 1 } },
  },
  render: (args) => ({
    components: { BeatMonitor, StartFmPlayer, Button },
    setup() {
      const radio = createStartFmProvider();
      const rhythm = computed(() => mockMusic(args.bpm));
      const read = () => (radio.isOpen.value ? radio.readMusic() : rhythm.value());
      return { radio, read };
    },
    template: `
      <div class="space-y-4 pb-28">
        <BeatMonitor :read />
        <Button v-if="!radio.isOpen.value" variant="outline" @click="radio.open()">Klausyti START FM</Button>
        <StartFmPlayer surface="admin" />
      </div>
    `,
  }),
});

export default meta;

export const Default = meta.story({
  play: async ({ canvasElement, args }) => {
    const tempo = canvasElement.querySelector('[data-slot="beat-tempo"]');
    await waitFor(() => expect(tempo).toHaveTextContent(`${args.bpm} BPM`));
  },
});
