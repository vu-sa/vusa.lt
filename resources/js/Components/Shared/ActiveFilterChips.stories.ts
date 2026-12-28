import { X } from '@lucide/vue';
import { expect, userEvent, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';

import ActiveFilterChips from './ActiveFilterChips.vue';

const initialChips = [
  { id: 'tenant:mif', label: 'Padalinys: VU SA MIF' },
  { id: 'status:open', label: 'Būsena: Atvira' },
  { id: 'cadence:2026', label: 'Kadencija: 2026–2027' },
];

interface ActiveFilterChipsArgs {
  chips: { id: string; label: string }[];
  label?: string;
  voice: 'brand' | 'sentence';
}

/**
 * Removable chips summarising the filters currently narrowing a collection or public directory, with a clear-all control.
 * Use FacetPopover to pick filter values before they appear here.
 */
const meta = preview.type<{ args: ActiveFilterChipsArgs }>().meta({
  title: 'Shared/Controls/Active filter chips',
  component: ActiveFilterChips,
  argTypes: {
    label: { control: 'text' },
    voice: { control: 'inline-radio', options: ['brand', 'sentence'] },
  },
  args: {
    chips: initialChips,
    label: 'Aktyvūs filtrai',
    voice: 'brand',
  },
  parameters: { controls: { include: ['label', 'voice'] } },
  render: (args) => ({
    components: { ActiveFilterChips, X },
    setup() {
      const chips = ref([...args.chips]);
      const remove = (id: string) => {
        chips.value = chips.value.filter((chip) => chip.id !== id);
      };
      const clear = () => {
        chips.value = [];
      };

      return { args, chips, remove, clear };
    },
    template: `
      <div class="bg-background p-6">
        <ActiveFilterChips :chips :label="args.label" :voice="args.voice" @remove="remove" @clear="clear">
          <template #remove-icon>
            <X aria-hidden="true" />
          </template>
        </ActiveFilterChips>
      </div>
    `,
  }),
});

export default meta;

export const Default = meta.story();

export const SentenceVoice = meta.story({
  args: {
    label: 'Filtrai',
    voice: 'sentence',
  },
});

export const WithoutLabel = meta.story({
  args: {
    label: undefined,
  },
});

export const RemoveAndClear = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(canvas.getByRole('button', { name: 'Šalinti filtrą Būsena: Atvira' }));
    await expect(canvas.queryByText('Būsena: Atvira')).not.toBeInTheDocument();
    await userEvent.click(canvas.getByRole('button', { name: 'Išvalyti visus' }));
    await expect(canvas.queryByText('Padalinys: VU SA MIF')).not.toBeInTheDocument();
  },
});
