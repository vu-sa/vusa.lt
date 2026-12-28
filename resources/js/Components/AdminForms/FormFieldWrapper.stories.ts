import { expect, userEvent, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { Input } from '@/Components/ui/input';

import FormFieldWrapper from './FormFieldWrapper.vue';

/** Label, control, hint and error of one field; every form field uses it. */
const meta = preview.meta({
  title: 'Admin UI/Form fields/Field',
  component: FormFieldWrapper,
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-md p-6"><story /></div>' })],
  args: { id: 'story-field', label: 'Pavadinimas' },
  render: (args) => ({
    components: { FormFieldWrapper, Input },
    setup: () => ({ args }),
    template: `
      <FormFieldWrapper v-bind="args" v-slot="{ controlAttrs }">
        <Input :id="args.id" v-bind="controlAttrs" model-value="Socialinės stipendijos" />
      </FormFieldWrapper>
    `,
  }),
});

export default meta;

export const Required = meta.story({ args: { id: 'story-field-required', required: true } });

export const WithHint = meta.story({
  tags: ['variant'],
  args: { id: 'story-field-hint', hint: 'Rodomas naršyklės skirtuke ir paieškoje.' },
});

export const WithError = meta.story({
  args: { id: 'story-field-error', required: true, error: 'Toks pavadinimas jau yra.' },
});

export const WithCharacterCount = meta.story({
  tags: ['variant'],
  args: { id: 'story-field-count', maxLength: 60 },
  render: (args) => ({
    components: { FormFieldWrapper, Input },
    setup: () => ({ args, value: ref('Socialinės stipendijos') }),
    template: `
      <FormFieldWrapper v-bind="args" :char-count="value.length" v-slot="{ controlAttrs }">
        <Input :id="args.id" v-bind="controlAttrs" v-model="value" :maxlength="args.maxLength" />
      </FormFieldWrapper>
    `,
  }),
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    const input = canvas.getByRole('textbox', { name: 'Pavadinimas' });
    await userEvent.clear(input);
    await userEvent.type(input, 'Parama');
    await expect(canvas.getByText('6')).toHaveTextContent('6/60');
  },
});
