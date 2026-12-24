import { computed, ref } from 'vue';

import preview from '#storybook/preview';

import FacetPopover from './FacetPopover.vue';
import SearchField from './SearchField.vue';

const units = ['CHGF', 'EVAF', 'FF', 'FilF', 'GMC', 'IF', 'KnF', 'KF', 'MIF', 'MF', 'TF', 'VM'].map((label, index) => ({ value: String(index), label, count: (index * 7) % 23 }));

/**
 * The filter popover and search field both surfaces share. Switch Surface in the toolbar:
 * public keeps square corners and uppercase triggers, admin passes `voice="sentence"`.
 */
const meta = preview.meta({
  title: 'Shared/FacetPopover',
  component: FacetPopover,
  subcomponents: { SearchField },
  args: { label: 'Padaliniai', options: units, selected: ['2'] },
  parameters: { controls: { include: ['label', 'options'] } },
});

export default meta;

export const Default = meta.story({
  render: (args, { globals }) => ({
    components: { FacetPopover, SearchField },
    setup() {
      const selected = ref([...args.selected]);
      const cadence = ref('2025');
      const query = ref('');
      const voice = computed(() => globals.surface === 'admin' ? 'sentence' : 'brand');
      const toggle = (value: string) => {
        selected.value = selected.value.includes(value) ? selected.value.filter(item => item !== value) : [...selected.value, value];
      };

      return { args, selected, cadence, query, voice, toggle };
    },
    template: `
      <div class="flex max-w-xl flex-col gap-4 p-6">
        <SearchField v-model="query" placeholder="Ieškok dokumentų..." />
        <div class="flex flex-wrap gap-2">
          <FacetPopover :label="args.label" :options="args.options" :selected :voice clearable @toggle="toggle" @clear="selected = []" />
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
  }),
});

/** Ticks are collected and applied once, on closing; „Tik šis“ picks a single row. Used by the ViSAK statistics filters. */
export const Draft = meta.story({
  args: { selected: units.map(unit => unit.value) },
  render: args => ({
    components: { FacetPopover },
    setup: () => ({ args, applied: ref([...args.selected]) }),
    template: `
      <div class="flex max-w-xl flex-col gap-4 p-6">
        <div><FacetPopover :label="args.label" :options="args.options" :selected="applied" voice="sentence" clearable draft @apply="applied = $event" /></div>
        <p class="text-sm text-muted-foreground">{{ applied.length }} / {{ args.options.length }}</p>
      </div>
    `,
  }),
});
