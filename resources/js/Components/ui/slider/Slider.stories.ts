import { expect, userEvent, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';

import { Slider } from '.';

/**
 * A value set by feel and seen at once, such as zoom or opacity. Show the number beside it.
 * Use NumberField when the exact number matters.
 */
const meta = preview.meta({
  title: 'Admin UI/Controls/Slider',
  component: Slider,
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-sm p-6"><story /></div>' })],
  argTypes: {
    min: { control: 'number' },
    max: { control: 'number' },
    step: { control: 'number' },
    disabled: { control: 'boolean' },
  },
  args: { min: 0, max: 100, step: 5, disabled: false },
  parameters: { controls: { include: ['min', 'max', 'step', 'disabled'] } },
  render: (args) => ({
    components: { Slider },
    setup: () => ({ args, value: ref([40]) }),
    template: `
      <div class="flex items-center gap-4">
        <Slider v-model="value" v-bind="args" aria-label="Priartinimas" />
        <span class="w-12 text-right text-sm tabular-nums">{{ value[0] }}%</span>
      </div>
    `,
  }),
});

export default meta;

export const Default = meta.story();

export const Disabled = meta.story({ args: { disabled: true } });

export const Keyboard = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const slider = within(canvasElement).getByRole('slider', { name: 'Priartinimas' });
    slider.focus();
    await userEvent.keyboard('{ArrowRight}');
    await expect(slider).toHaveAttribute('aria-valuenow', '45');
    await userEvent.keyboard('{End}');
    await expect(slider).toHaveAttribute('aria-valuenow', '100');
  },
});
