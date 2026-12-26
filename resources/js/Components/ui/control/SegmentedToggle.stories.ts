import { Folder, List, PanelRight, Table } from '@lucide/vue';
import { useArgs } from 'storybook/preview-api';
import { expect, userEvent, waitFor, within } from 'storybook/test';
import type { ConcreteComponent } from 'vue';

import preview from '#storybook/preview';

import SegmentedToggle from './SegmentedToggle.vue';

/** Use this toggle to switch between views of the same content. Use LinkTabs for navigation between pages. */
const meta = preview.meta({
  title: 'Admin UI/Actions and status/Segmented toggle',
  component: SegmentedToggle as unknown as ConcreteComponent,
  globals: { surface: 'admin' },
  argTypes: {
    modelValue: { control: 'inline-radio', options: ['rows', 'table', 'preview'] },
    iconOnly: { control: 'boolean' },
    voice: { control: 'inline-radio', options: ['brand', 'sentence'] },
    label: { control: 'text' },
  },
  args: {
    modelValue: 'rows',
    label: 'Rodinys',
    iconOnly: true,
    voice: 'brand',
    options: [
      { value: 'rows', label: 'Eilutės', icon: List },
      { value: 'table', label: 'Lentelė', icon: Table },
      { value: 'preview', label: 'Peržiūra', icon: PanelRight },
    ],
  },
  parameters: {
    controls: { include: ['modelValue', 'iconOnly', 'voice', 'label'] },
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
    const thumb = canvasElement.querySelector<HTMLElement>('[data-slot="segmented-toggle-thumb"]')!;
    const center = (element: HTMLElement) => {
      const { left, width } = element.getBoundingClientRect();
      return left + width / 2;
    };

    await userEvent.click(table);
    await waitFor(() => expect(Math.abs(center(thumb) - center(table))).toBeLessThanOrEqual(2));
  },
});

export const Labels = meta.story({
  argTypes: {
    modelValue: { control: 'inline-radio', options: ['folders', 'flat'] },
  },
  args: {
    modelValue: 'folders',
    iconOnly: false,
    options: [
      { value: 'folders', label: 'Aplankai', icon: Folder },
      { value: 'flat', label: 'Visi failai', icon: List },
    ],
  },
});
