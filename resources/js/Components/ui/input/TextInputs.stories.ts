import { Link2 } from '@lucide/vue';
import { expect, fireEvent, userEvent, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { Label } from '@/Components/ui/label';
import { Textarea } from '@/Components/ui/textarea';

import { Input, InputWithIcon, type InputVariants } from '.';

/**
 * Text typed by hand: `Input` for one line, `InputWithIcon` when an icon says what goes in, `Textarea` for several lines.
 * In an admin form wrap it in FormFieldWrapper. For a number use NumberField, for a search SearchField, for formatted text TiptapEditor.
 */
const meta = preview.meta({
  title: 'Admin UI/Controls/Text inputs',
  component: Input,
  subcomponents: { InputWithIcon, Textarea },
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-3xl p-6"><story /></div>' })],
});

export default meta;

export const Playground = meta
  .type<{
    args: {
      size: NonNullable<InputVariants['size']>;
      variant: NonNullable<InputVariants['variant']>;
      placeholder: string;
      disabled: boolean;
      invalid: boolean;
    };
  }>()
  .story({
    argTypes: {
      size: { control: 'inline-radio', options: ['default', 'sm', 'xs'] },
      variant: { control: 'inline-radio', options: ['default', 'ghost'] },
      placeholder: { control: 'text' },
      disabled: { control: 'boolean' },
      invalid: { control: 'boolean' },
    },
    args: {
      size: 'default',
      variant: 'default',
      placeholder: 'pvz. VU Senatas',
      disabled: false,
      invalid: false,
    },
    parameters: {
      controls: { include: ['size', 'variant', 'placeholder', 'disabled', 'invalid'] },
    },
    render: (args) => ({
      components: { Input, Label },
      setup: () => ({ args, value: ref('') }),
      template: `
        <div class="grid max-w-sm gap-2">
          <Label for="text-input-playground">Institucija</Label>
          <Input
            id="text-input-playground"
            v-model="value"
            :size="args.size"
            :variant="args.variant"
            :placeholder="args.placeholder"
            :disabled="args.disabled"
            :aria-invalid="args.invalid || undefined"
          />
        </div>
      `,
    }),
  });

/** Every size and state side by side. */
export const AllTextInputs = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { Input, InputWithIcon, Label, Textarea },
    setup: () => ({ Link2 }),
    template: `
      <div class="grid gap-x-6 gap-y-5 sm:grid-cols-2">
        <div class="grid content-start gap-2">
          <Label for="ti-default">Įprastas (default)</Label>
          <Input id="ti-default" model-value="Studijų kokybės komitetas" />
        </div>
        <div class="grid content-start gap-2">
          <Label for="ti-empty">Tuščias</Label>
          <Input id="ti-empty" placeholder="pvz. VU Senatas" />
        </div>
        <div class="grid content-start gap-2">
          <Label for="ti-sm">Mažas (sm)</Label>
          <Input id="ti-sm" size="sm" model-value="Studijų kokybės komitetas" />
        </div>
        <div class="grid content-start gap-2">
          <Label for="ti-xs">Mažytis (xs)</Label>
          <Input id="ti-xs" size="xs" model-value="Studijų kokybės komitetas" />
        </div>
        <div class="grid content-start gap-2">
          <Label for="ti-disabled">Išjungtas</Label>
          <Input id="ti-disabled" disabled model-value="Studijų kokybės komitetas" />
        </div>
        <div class="grid content-start gap-2">
          <Label for="ti-invalid">Su klaida</Label>
          <Input id="ti-invalid" aria-invalid="true" model-value="senatas@" />
        </div>
        <div class="grid content-start gap-2">
          <Label for="ti-ghost">Be rėmelio (ghost)</Label>
          <Input id="ti-ghost" variant="ghost" model-value="Studijų kokybės komitetas" />
        </div>
        <div class="grid content-start gap-2">
          <Label for="ti-icon">Su ikona</Label>
          <InputWithIcon id="ti-icon" :icon="Link2" model-value="https://vusa.lt" />
        </div>
        <div class="grid content-start gap-2">
          <Label for="ti-textarea">Kelios eilutės</Label>
          <Textarea id="ti-textarea" model-value="Svarstyti studijų programų vertinimo tvarką ir studentų pasiūlymus." />
        </div>
        <div class="grid content-start gap-2">
          <Label for="ti-textarea-fixed">Kelios eilutės, nekeičiamas aukštis</Label>
          <Textarea id="ti-textarea-fixed" :resizable="false" placeholder="Trumpa pastaba" />
        </div>
        <div class="grid content-start gap-2">
          <Label for="ti-textarea-disabled">Kelios eilutės, išjungtas</Label>
          <Textarea id="ti-textarea-disabled" disabled model-value="Pastaba nebekeičiama." />
        </div>
        <div class="grid content-start gap-2">
          <Label for="ti-textarea-invalid">Kelios eilutės, su klaida</Label>
          <Textarea id="ti-textarea-invalid" aria-invalid="true" model-value="Per trumpa" />
        </div>
      </div>
    `,
  }),
});

/** The public site keeps square corners. */
export const OnPublicSite = AllTextInputs.extend({ globals: { surface: 'public' } });

export const AllTextInputsDarkCheck = AllTextInputs.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});

/** The strip along the bottom drags the field taller. */
export const ResizeTextarea = meta.story({
  tags: ['variant'],
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { Label, Textarea },
    setup: () => ({ value: ref('') }),
    template: `
      <div class="grid max-w-sm gap-2">
        <Label for="ti-resize">Pastabos</Label>
        <Textarea id="ti-resize" v-model="value" />
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    const field = within(canvasElement).getByRole('textbox', { name: 'Pastabos' });
    await userEvent.type(field, 'Pirmas klausimas');
    const before = field.offsetHeight;

    const handle = canvasElement.querySelector<HTMLElement>('[data-slot="field-resize"]')!;
    const { x, y } = handle.getBoundingClientRect();
    // Synthetic pointers cannot be captured, and the strip captures on press.
    handle.setPointerCapture = () => undefined;
    await fireEvent.pointerDown(handle, { pointerId: 1, clientX: x, clientY: y });
    await fireEvent.pointerMove(handle, { pointerId: 1, clientX: x, clientY: y + 80 });
    await fireEvent.pointerUp(handle, { pointerId: 1 });

    await expect(field.offsetHeight).toBe(before + 80);
    await expect(field).toHaveValue('Pirmas klausimas');
  },
});
