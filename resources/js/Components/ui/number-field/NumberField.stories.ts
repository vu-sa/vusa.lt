import { useArgs } from 'storybook/preview-api';
import { expect, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { inDocsFrame } from '@/mocks/overlayStory';

import NumberField from './NumberField.vue';

/**
 * Use this field for a quantity that people can type or step up and down within bounds.
 * Use a text input for numeric identifiers such as phone numbers.
 */
const meta = preview.meta({
  title: 'Admin UI/Form fields/Number field',
  component: NumberField,
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-xs p-6"><story /></div>' })],
  argTypes: {
    modelValue: { control: 'number' },
    min: { control: 'number' },
    max: { control: 'number' },
    step: { control: 'number' },
    size: { control: 'inline-radio', options: ['default', 'sm'] },
    disabled: { control: 'boolean' },
    placeholder: { control: 'text' },
  },
  args: {
    modelValue: 3,
    min: 0,
    max: 10,
    step: 1,
    size: 'default',
    disabled: false,
    placeholder: '0',
  },
  parameters: {
    controls: { include: ['modelValue', 'min', 'max', 'step', 'size', 'disabled', 'placeholder'] },
  },
  render: (args) => {
    const [, updateArgs] = useArgs();

    return {
      components: { FormFieldWrapper, NumberField },
      setup() {
        function update(modelValue: number | null): void {
          Object.assign(args, { modelValue });
          updateArgs({ modelValue });
        }

        return { args, update };
      },
      template: `
        <FormFieldWrapper id="number-field-story" label="Vietų skaičius" :hint="'Nuo ' + args.min + ' iki ' + args.max + ', žingsnis ' + args.step">
          <NumberField
            id="number-field-story"
            :model-value="args.modelValue"
            :min="args.min"
            :max="args.max"
            :step="args.step"
            :size="args.size"
            :disabled="args.disabled"
            :placeholder="args.placeholder"
            @update:model-value="update"
          />
        </FormFieldWrapper>
      `,
    };
  },
});

export default meta;

export const Default = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const canvas = within(canvasElement);
    const input = canvas.getByRole('spinbutton');
    const increment = canvas.getByRole('button', { name: 'Padidinti' });
    const decrement = canvas.getByRole('button', { name: 'Sumažinti' });

    await expect(input).toHaveValue(3);
    await userEvent.click(increment);
    await waitFor(() => expect(input).toHaveValue(4));
    await userEvent.click(decrement);
    await waitFor(() => expect(input).toHaveValue(3));
  },
});

/** Reaches `min` or `max`: the matching stepper button disables automatically. */
export const AtBounds = meta.story({
  args: { modelValue: 0, min: 0, max: 20, step: 5 },
});

/** Compact variant used inside table and reservation rows. */
export const Compact = meta.story({
  args: { modelValue: 2, min: 1, max: 25, step: 1, size: 'sm' },
});

export const Disabled = meta.story({
  args: { modelValue: 4, disabled: true },
});
