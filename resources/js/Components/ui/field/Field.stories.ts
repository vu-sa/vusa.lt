import { ref } from 'vue';

import preview from '#storybook/preview';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { Switch } from '@/Components/ui/switch';

import {
  Field,
  FieldContent,
  FieldDescription,
  FieldError,
  FieldGroup,
  FieldLabel,
  FieldLegend,
  FieldSeparator,
  FieldSet,
  FieldTitle,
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
 * Use these primitives to lay out individual fields or group related controls into a fieldset.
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
    FieldLegend,
    FieldSeparator,
    FieldSet,
    FieldTitle,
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
  render: args => ({
    components: { Field, FieldContent, FieldDescription, FieldError, FieldGroup, FieldLabel, Input },
    setup() {
      const value = ref('Matematikos ir informatikos fakulteto taryba');

      return { args, value };
    },
    template: `
      <FieldGroup>
        <Field
          :orientation="args.orientation"
          :data-invalid="args.invalid || undefined"
          :data-disabled="args.disabled || undefined"
        >
          <FieldLabel for="field-story-input">{{ args.label }}</FieldLabel>
          <FieldContent>
            <Input
              id="field-story-input"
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
  args: { orientation: 'horizontal' },
});

export const Invalid = meta.story({
  args: { invalid: true },
});

/** Full fieldset with legend, separator, checkbox and switch rows. */
export const GroupedFieldSet = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: {
      Checkbox,
      Field,
      FieldContent,
      FieldDescription,
      FieldGroup,
      FieldLabel,
      FieldLegend,
      FieldSeparator,
      FieldSet,
      FieldTitle,
      Input,
      Switch,
    },
    setup() {
      const email = ref('atstovai@mif.vusa.lt');
      const publishPublic = ref(true);
      const notifyMembers = ref(false);

      return { email, publishPublic, notifyMembers };
    },
    template: `
      <FieldSet>
        <FieldLegend>Pranešimų ir matomumo nustatymai</FieldLegend>
        <FieldGroup>
          <Field orientation="responsive">
            <FieldLabel for="fieldset-email">El. paštas</FieldLabel>
            <FieldContent>
              <Input id="fieldset-email" v-model="email" type="email" placeholder="atstovai@vusa.lt" />
              <FieldDescription>Šiuo adresu siunčiami priminimai apie artėjančius posėdžius.</FieldDescription>
            </FieldContent>
          </Field>

          <FieldSeparator>Nustatymai</FieldSeparator>

          <Field orientation="horizontal">
            <Checkbox id="fieldset-public" v-model="publishPublic" />
            <FieldContent>
              <FieldLabel for="fieldset-public">Rodyti vusa.lt kontaktų sąraše</FieldLabel>
              <FieldDescription>Studentai matys institucijos aprašymą ir atstovus.</FieldDescription>
            </FieldContent>
          </Field>

          <Field orientation="horizontal">
            <FieldContent>
              <FieldTitle>Siųsti priminimą dieną prieš</FieldTitle>
              <FieldDescription>Taikoma iškart visiems institucijos atstovams.</FieldDescription>
            </FieldContent>
            <Switch v-model="notifyMembers" aria-label="Siųsti priminimą dieną prieš" />
          </Field>
        </FieldGroup>
      </FieldSet>
    `,
  }),
});
