import { Folder, List, PanelRight, Table } from '@lucide/vue';
import { useArgs } from 'storybook/preview-api';
import { expect, userEvent, waitFor, within } from 'storybook/test';
import type { ConcreteComponent } from 'vue';

import preview from '#storybook/preview';

import SegmentedToggle from './SegmentedToggle.vue';

/** Switches how the same content is shown; the fill slides to the chosen segment. */
const meta = preview.meta({
  title: 'Admin/Patterns/SegmentedToggle',
  component: SegmentedToggle as unknown as ConcreteComponent,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
  args: {
    modelValue: 'rows',
    label: 'Rodinys',
    iconOnly: true,
    options: [
      { value: 'rows', label: 'Eilutės', icon: List },
      { value: 'table', label: 'Lentelė', icon: Table },
      { value: 'preview', label: 'Peržiūra', icon: PanelRight },
    ],
  },
  render: (args) => {
    const [, updateArgs] = useArgs();

    return {
      components: { SegmentedToggle },
      setup() {
        function select(modelValue: string): void {
          args.modelValue = modelValue;
          updateArgs({ modelValue });
        }

        return { args, select };
      },
      template: '<SegmentedToggle v-bind="args" @update:model-value="select" />',
    };
  },
});

export default meta;

export const Icons = meta.story({
  play: async ({ canvasElement }) => {
    const table = within(canvasElement).getByRole('radio', { name: 'Lentelė' });
    await userEvent.click(table);
    await waitFor(() => expect(table).toHaveAttribute('aria-checked', 'true'));
  },
});

export const Labels = meta.story({
  args: {
    modelValue: 'folders',
    iconOnly: false,
    options: [
      { value: 'folders', label: 'Aplankai', icon: Folder },
      { value: 'flat', label: 'Visi failai', icon: List },
    ],
  },
});
