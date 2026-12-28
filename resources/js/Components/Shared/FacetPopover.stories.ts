import { useArgs } from 'storybook/preview-api';
import { computed, ref } from 'vue';

import preview from '#storybook/preview';

import type { FacetListOption } from './FacetOptionList.vue';
import FacetPopover from './FacetPopover.vue';
import SearchField from './SearchField.vue';

const units: FacetListOption[] = [
  'CHGF',
  'EVAF',
  'FF',
  'FilF',
  'GMC',
  'IF',
  'KnF',
  'KF',
  'MIF',
  'MF',
  'TF',
  'VM',
].map((label, index) => ({ value: String(index), label, count: (index * 7) % 23 }));

const optionSets: Record<'units' | 'cadences' | 'starred', FacetListOption[]> = {
  units,
  cadences: [
    { value: '2026', label: '2026–2027', count: 14 },
    { value: '2025', label: '2025–2026', count: 31 },
    { value: '2024', label: '2024–2025', count: 27 },
  ],
  starred: [
    { value: 'protokolas', label: 'Posėdžio protokolas', count: 18, starred: true },
    { value: 'rezoliucija', label: 'Rezoliucija', count: 6, starred: true },
    { value: 'ataskaita', label: 'Veiklos ataskaita', count: 11 },
    { value: 'pozicija', label: 'VU SA pozicija', count: 9 },
  ],
};

interface FacetStoryArgs {
  label: string;
  optionsPreset: keyof typeof optionSets;
  selected: string[];
  mode: 'checkbox' | 'radio';
  searchable: boolean;
  clearable: boolean;
  selectAll: boolean;
  draft: boolean;
}

/**
 * The filter popover and search field both surfaces share. Switch Surface in the toolbar:
 * public keeps square corners and uppercase triggers, admin passes `voice="sentence"`.
 */
const meta = preview.type<{ args: FacetStoryArgs }>().meta({
  title: 'Shared/Controls/Facet popover',
  component: FacetPopover,
  subcomponents: { SearchField },
  argTypes: {
    label: { control: 'text' },
    optionsPreset: { control: 'inline-radio', options: ['units', 'cadences', 'starred'] },
    mode: { control: 'inline-radio', options: ['checkbox', 'radio'] },
    searchable: { control: 'boolean' },
    clearable: { control: 'boolean' },
    selectAll: { control: 'boolean' },
    draft: { control: 'boolean' },
    selected: { control: 'object' },
  },
  args: {
    label: 'Padaliniai',
    optionsPreset: 'units',
    options: units,
    selected: ['2'],
    mode: 'checkbox',
    searchable: false,
    clearable: true,
    selectAll: false,
    draft: false,
  },
  parameters: {
    controls: {
      include: [
        'label',
        'optionsPreset',
        'mode',
        'searchable',
        'clearable',
        'selectAll',
        'draft',
        'selected',
      ],
    },
  },
});

export default meta;

export const Default = meta.story({
  render: (args, { globals }) => {
    const [, updateArgs] = useArgs();

    return {
      components: { FacetPopover, SearchField },
      setup() {
        const cadence = ref('2025');
        const query = ref('');
        const options = computed(() => optionSets[args.optionsPreset] ?? units);
        const voice = computed(() => (globals.surface === 'admin' ? 'sentence' : 'brand'));

        function setSelected(selected: string[]): void {
          args.selected = selected;
          updateArgs({ selected });
        }

        function toggle(value: string): void {
          if (args.mode === 'radio') {
            setSelected([value]);
            return;
          }
          const next = args.selected.includes(value)
            ? args.selected.filter((item) => item !== value)
            : [...args.selected, value];
          setSelected(next);
        }

        return { args, options, cadence, query, voice, setSelected, toggle };
      },
      template: `
        <div class="flex max-w-xl flex-col gap-4 p-6">
          <SearchField v-model="query" placeholder="Ieškok dokumentų..." />
          <div class="flex flex-wrap gap-2">
            <FacetPopover
              :label="args.label"
              :options="options"
              :selected="args.selected"
              :mode="args.mode"
              :searchable="args.searchable"
              :clearable="args.clearable"
              :select-all="args.selectAll"
              :draft="args.draft"
              :voice
              @toggle="toggle"
              @clear="setSelected([])"
              @select-all="setSelected"
              @apply="setSelected"
            />
            <FacetPopover
              label="Kadencija"
              :options="[{ value: '2025', label: '2025–2026' }, { value: '2024', label: '2024–2025' }]"
              :selected="[cadence]"
              mode="radio"
              :voice
              :active="false"
              @toggle="cadence = $event"
            />
          </div>
        </div>
      `,
    };
  },
});

/** Ticks are collected and applied once, on closing; „Tik šis“ picks a single row. Used by the ViSAK statistics filters. */
export const Draft = meta.story({
  args: {
    selected: units.map((unit) => unit.value),
    draft: true,
    selectAll: true,
  },
  render: (args) => {
    const [, updateArgs] = useArgs();

    return {
      components: { FacetPopover },
      setup() {
        const options = computed(() => optionSets[args.optionsPreset] ?? units);

        function setSelected(selected: string[]): void {
          args.selected = selected;
          updateArgs({ selected });
        }

        function toggle(value: string): void {
          if (args.mode === 'radio') {
            setSelected([value]);
            return;
          }
          const next = args.selected.includes(value)
            ? args.selected.filter((item) => item !== value)
            : [...args.selected, value];
          setSelected(next);
        }

        return { args, options, setSelected, toggle };
      },
      template: `
        <div class="flex max-w-xl flex-col gap-4 p-6">
          <div>
            <FacetPopover
              :label="args.label"
              :options="options"
              :selected="args.selected"
              :mode="args.mode"
              :searchable="args.searchable"
              :clearable="args.clearable"
              :select-all="args.selectAll"
              :draft="args.draft"
              voice="sentence"
              @toggle="toggle"
              @clear="setSelected([])"
              @select-all="setSelected"
              @apply="setSelected"
            />
          </div>
          <p class="text-sm text-muted-foreground">{{ args.selected.length }} / {{ options.length }}</p>
        </div>
      `,
    };
  },
});
