import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { computed, ref, type ConcreteComponent } from 'vue';

import preview from '#storybook/preview';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { MultiSelect } from '@/Components/ui/multi-select';
import { inDocsFrame } from '@/mocks/overlayStory';

import SingleSelect from './SingleSelect.vue';

interface SelectOption {
  id: string;
  label: string;
  disabled?: boolean;
}

const shortOptions: SelectOption[] = [
  { id: 'vusa', label: 'VU SA Centrinis biuras' },
  { id: 'chgf', label: 'VU SA Chemijos ir geomokslų fakultetas' },
  { id: 'evaf', label: 'VU SA Ekonomikos ir verslo administravimo fakultetas' },
  { id: 'ff', label: 'VU SA Fizikos fakultetas' },
  { id: 'filf', label: 'VU SA Filologijos fakultetas' },
  { id: 'fsf', label: 'VU SA Filosofijos fakultetas' },
  { id: 'gmc', label: 'VU SA Gyvybės mokslų centras' },
  { id: 'if', label: 'VU SA Istorijos fakultetas' },
  { id: 'kf', label: 'VU SA Komunikacijos fakultetas' },
  { id: 'knf', label: 'VU SA Kauno fakultetas' },
  { id: 'mf', label: 'VU SA Medicinos fakultetas' },
  { id: 'mif', label: 'VU SA Matematikos ir informatikos fakultetas' },
  { id: 'sa', label: 'VU SA Šiaulių akademija' },
  { id: 'tf', label: 'VU SA Teisės fakultetas' },
  { id: 'tspmi', label: 'VU SA Tarptautinių santykių ir politikos mokslų institutas' },
  { id: 'vm', label: 'VU SA Verslo mokykla', disabled: true },
];

const committeeKinds = [
  'taryba',
  'studijų programų komitetas',
  'ginčų nagrinėjimo komisija',
  'akademinės etikos komisija',
];
const manyOptions: SelectOption[] = [
  ...shortOptions,
  ...shortOptions.flatMap((unit, unitIndex) =>
    committeeKinds.slice(0, 3).map((kind, kindIndex) => ({
      id: `${unit.id}-${kindIndex + 1}`,
      label: `${unit.label.replace('VU SA ', '')} – ${kind} (${unitIndex + 1})`,
    })),
  ),
];

/**
 * Searchable single- and multi-value comboboxes. Lists above 50 items switch to
 * virtualized rendering automatically.
 */
const meta = preview.meta({
  title: 'Admin UI/Form fields/Selects',
  component: SingleSelect as unknown as ConcreteComponent,
  subcomponents: { MultiSelect: MultiSelect as unknown as ConcreteComponent },
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-md p-6"><story /></div>' })],
});

export default meta;

export const Single = meta
  .type<{
    args: {
      size: 'default' | 'sm' | 'xs';
      placeholder: string;
      emptyText: string;
      disabled: boolean;
      invalid: boolean;
      manyOptions: boolean;
    };
  }>()
  .story({
    argTypes: {
      size: { control: 'inline-radio', options: ['default', 'sm', 'xs'] },
      placeholder: { control: 'text' },
      emptyText: { control: 'text' },
      disabled: { control: 'boolean' },
      invalid: { control: 'boolean' },
      manyOptions: { control: 'boolean' },
    },
    args: {
      size: 'default',
      placeholder: 'Pasirink padalinį arba instituciją',
      emptyText: 'Atitikmenų nerasta.',
      disabled: false,
      invalid: false,
      manyOptions: true,
    },
    parameters: {
      controls: {
        include: ['size', 'placeholder', 'emptyText', 'disabled', 'invalid', 'manyOptions'],
      },
    },
    render: (args) => ({
      components: { FormFieldWrapper, SingleSelect: SingleSelect as unknown as ConcreteComponent },
      setup() {
        const selected = ref<SelectOption | null>(null);
        const options = computed(() => (args.manyOptions ? manyOptions : shortOptions));

        return { args, selected, options };
      },
      template: `
      <div class="space-y-3">
        <FormFieldWrapper
          id="single-select-story"
          label="Institucija"
          :error="args.invalid ? 'Pasirink instituciją prieš išsaugant.' : undefined"
        >
          <SingleSelect
            id="single-select-story"
            v-model="selected"
            :options
            :size="args.size"
            :placeholder="args.placeholder"
            :empty-text="args.emptyText"
            :disabled="args.disabled"
            :error="args.invalid"
          />
        </FormFieldWrapper>
        <p class="text-xs text-muted-foreground">Pasirinkta: {{ selected?.label ?? '—' }} ({{ options.length }} parinkčių)</p>
      </div>
    `,
    }),
  });

export const Multi = meta
  .type<{
    args: {
      placeholder: string;
      emptyText: string;
      disabled: boolean;
      compact: boolean;
      withLocked: boolean;
      manyOptions: boolean;
    };
  }>()
  .story({
    argTypes: {
      placeholder: { control: 'text' },
      emptyText: { control: 'text' },
      disabled: { control: 'boolean' },
      compact: { control: 'boolean' },
      withLocked: { control: 'boolean' },
      manyOptions: { control: 'boolean' },
    },
    args: {
      placeholder: 'Pasirink padalinius',
      emptyText: 'Atitikmenų nerasta.',
      disabled: false,
      compact: false,
      withLocked: false,
      manyOptions: true,
    },
    parameters: {
      controls: {
        include: ['placeholder', 'emptyText', 'disabled', 'compact', 'withLocked', 'manyOptions'],
      },
    },
    render: (args) => ({
      components: { FormFieldWrapper, MultiSelect: MultiSelect as unknown as ConcreteComponent },
      setup() {
        const selected = ref<SelectOption[]>([
          shortOptions[0]!,
          shortOptions[3]!,
          shortOptions[11]!,
        ]);
        const options = computed(() => (args.manyOptions ? manyOptions : shortOptions));
        const lockedValues = computed(() => (args.withLocked ? [shortOptions[0]!.id] : []));

        return { args, selected, options, lockedValues };
      },
      template: `
      <div class="space-y-3">
        <FormFieldWrapper id="multi-select-story" label="Padaliniai">
          <MultiSelect
            id="multi-select-story"
            v-model="selected"
            :options
            :placeholder="args.placeholder"
            :empty-text="args.emptyText"
            :disabled="args.disabled"
            :max-visible-tags="args.compact ? 2 : undefined"
            :locked-values="lockedValues"
          />
        </FormFieldWrapper>
        <p class="text-xs text-muted-foreground">Pasirinkta: {{ selected.length }} iš {{ options.length }}</p>
      </div>
    `,
    }),
  });

/** Typing filters a 64-item virtualized list and Enter commits the highlighted option. */
export const KeyboardFiltering = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { FormFieldWrapper, SingleSelect: SingleSelect as unknown as ConcreteComponent },
    setup() {
      const selected = ref<SelectOption | null>(null);

      return { selected, manyOptions };
    },
    template: `
      <div class="space-y-3">
        <FormFieldWrapper id="keyboard-select-story" label="Institucija">
          <SingleSelect
            id="keyboard-select-story"
            v-model="selected"
            :options="manyOptions"
            placeholder="Įvesk fakulteto pavadinimą"
            empty-text="Atitikmenų nerasta."
          />
        </FormFieldWrapper>
        <p class="text-xs text-muted-foreground" data-testid="selected-output">{{ selected?.label ?? 'Nepasirinkta' }}</p>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const canvas = within(canvasElement);
    const input = canvas.getByRole('combobox');
    await userEvent.click(input);
    await userEvent.type(input, 'Fizikos fakultetas');
    const option = await screen.findByRole('option', { name: 'VU SA Fizikos fakultetas' });
    await userEvent.click(option);
    await waitFor(() =>
      expect(canvas.getByTestId('selected-output')).toHaveTextContent('VU SA Fizikos fakultetas'),
    );
  },
});

/** Side-by-side disabled and invalid states. */
export const DisabledAndInvalid = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: {
      FormFieldWrapper,
      MultiSelect: MultiSelect as unknown as ConcreteComponent,
      SingleSelect: SingleSelect as unknown as ConcreteComponent,
    },
    setup() {
      const invalidSingle = ref<SelectOption | null>(null);
      const disabledSingle = ref<SelectOption | null>(shortOptions[11]!);
      const disabledMulti = ref<SelectOption[]>([shortOptions[0]!, shortOptions[4]!]);

      return { shortOptions, invalidSingle, disabledSingle, disabledMulti };
    },
    template: `
      <div class="space-y-5">
        <FormFieldWrapper id="select-invalid" label="Privaloma institucija" error="Šis laukas privalomas.">
          <SingleSelect
            id="select-invalid"
            v-model="invalidSingle"
            :options="shortOptions"
            placeholder="Pasirink instituciją"
            error
          />
        </FormFieldWrapper>

        <FormFieldWrapper id="select-disabled" label="Išjungtas pasirinkimas">
          <SingleSelect
            id="select-disabled"
            v-model="disabledSingle"
            :options="shortOptions"
            disabled
          />
        </FormFieldWrapper>

        <FormFieldWrapper id="multi-disabled" label="Išjungtas kelių pasirinkimas">
          <MultiSelect
            id="multi-disabled"
            v-model="disabledMulti"
            :options="shortOptions"
            disabled
          />
        </FormFieldWrapper>
      </div>
    `,
  }),
});
