import { expect, userEvent, within } from 'storybook/test';
import { ref, useId } from 'vue';

import preview from '#storybook/preview';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';

import {
  Field,
  FieldContent,
  FieldDescription,
  FieldError,
  FieldGroup,
  FieldLabel,
  type FieldVariants,
} from './index';

interface FieldStoryArgs {
  orientation: NonNullable<FieldVariants['orientation']>;
  invalid: boolean;
  disabled: boolean;
  label: string;
  description: string;
  error: string;
}

/**
 * Use these primitives to lay out individual fields.
 * Use FormFieldWrapper for the standard label, hint and error around an admin form input.
 */
const meta = preview.type<{ args: FieldStoryArgs }>().meta({
  title: 'Admin UI/Form fields/Field layout',
  component: Field,
  subcomponents: {
    FieldContent,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
  },
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-xl p-6"><story /></div>' })],
  argTypes: {
    orientation: { control: 'inline-radio', options: ['vertical', 'horizontal', 'responsive'] },
    invalid: { control: 'boolean' },
    disabled: { control: 'boolean' },
    label: { control: 'text' },
    description: { control: 'text' },
    error: { control: 'text', if: { arg: 'invalid' } },
  },
  args: {
    orientation: 'vertical',
    invalid: false,
    disabled: false,
    label: 'Institucijos pavadinimas',
    description: 'Matoma vusa.lt ir posėdžių protokoluose.',
    error: 'Įvesk institucijos pavadinimą.',
  },
  parameters: {
    controls: { include: ['orientation', 'invalid', 'disabled', 'label', 'description', 'error'] },
  },
  render: (args) => ({
    components: {
      Field,
      FieldContent,
      FieldDescription,
      FieldError,
      FieldGroup,
      FieldLabel,
      Input,
    },
    setup() {
      const value = ref('Matematikos ir informatikos fakulteto taryba');

      return { args, value, id: useId() };
    },
    template: `
      <FieldGroup>
        <Field
          :orientation="args.orientation"
          :data-invalid="args.invalid || undefined"
          :data-disabled="args.disabled || undefined"
        >
          <FieldLabel :for="id">{{ args.label }}</FieldLabel>
          <FieldContent>
            <Input
              :id="id"
              v-model="value"
              :disabled="args.disabled"
              :aria-invalid="args.invalid || undefined"
              placeholder="pvz. VU Senatas"
            />
            <FieldDescription v-if="args.description">{{ args.description }}</FieldDescription>
            <FieldError v-if="args.invalid" :errors="[{ message: args.error }]" />
          </FieldContent>
        </Field>
      </FieldGroup>
    `,
  }),
});

export default meta;

export const Default = meta.story();

export const Horizontal = meta.story({
  args: { orientation: 'horizontal', label: 'Siųsti priminimus' },
  parameters: { controls: { include: ['label', 'disabled'] } },
  render: (args) => ({
    components: { Checkbox, Field, FieldLabel },
    setup: () => ({ args, checked: ref(false), id: useId() }),
    template: `
      <Field orientation="horizontal" :data-disabled="args.disabled || undefined">
        <Checkbox :id v-model="checked" :disabled="args.disabled" />
        <FieldLabel :for="id">{{ args.label }}</FieldLabel>
      </Field>
    `,
  }),
  play: async ({ canvasElement }) => {
    const checkbox = within(canvasElement).getByRole('checkbox', { name: 'Siųsti priminimus' });
    await userEvent.click(checkbox);
    await expect(checkbox).toBeChecked();
  },
});

export const Invalid = meta.story({
  args: { invalid: true },
});
