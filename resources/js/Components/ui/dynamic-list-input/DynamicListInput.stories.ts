import { ListPlus } from '@lucide/vue';
import { expect, fireEvent, userEvent, waitFor, within } from 'storybook/test';
import { ref, watch, type ConcreteComponent } from 'vue';

import preview from '#storybook/preview';
import { Input } from '@/Components/ui/input';
import { inDocsFrame } from '@/mocks/overlayStory';

import DynamicListInput from './DynamicListInput.vue';

interface AgendaPoint {
  title: string;
}

interface DynamicListStoryArgs {
  compact: boolean;
  disabled: boolean;
  allowEmpty: boolean;
  max: number;
  emptyText: string;
  addFirstText: string;
  addText: string;
  initialCount: number;
}

const seedItems = (count: number): AgendaPoint[] =>
  [
    { title: 'Studijų programos vertinimo išvados' },
    { title: 'Studentų atstovų delegavimas į komisiją' },
    { title: 'Kiti aktualūs semestro klausimai' },
  ].slice(0, count);

/**
 * Use this input when a form needs a repeatable group of fields that people can add, remove or reorder.
 * Use a single field for one value.
 */
const meta = preview.type<{ args: DynamicListStoryArgs }>().meta({
  title: 'Admin UI/Form fields/Repeatable inputs',
  component: DynamicListInput as unknown as ConcreteComponent,
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-lg p-6"><story /></div>' })],
  argTypes: {
    compact: { control: 'boolean' },
    disabled: { control: 'boolean' },
    allowEmpty: { control: 'boolean' },
    max: { control: 'number' },
    emptyText: { control: 'text' },
    addFirstText: { control: 'text' },
    addText: { control: 'text' },
    initialCount: {
      control: { type: 'range', min: 0, max: 3 },
      description: 'Zero shows the empty state',
    },
  },
  args: {
    compact: false,
    disabled: false,
    allowEmpty: false,
    max: 5,
    emptyText: 'Dar nepridėjai nė vieno klausimo.',
    addFirstText: 'Pridėti pirmą klausimą',
    addText: 'Pridėti klausimą',
    initialCount: 2,
  },
  parameters: {
    controls: {
      include: [
        'compact',
        'disabled',
        'allowEmpty',
        'max',
        'emptyText',
        'addFirstText',
        'addText',
        'initialCount',
      ],
    },
  },
  render: (args) => ({
    components: { DynamicListInput: DynamicListInput as unknown as ConcreteComponent, Input },
    setup() {
      const items = ref<AgendaPoint[]>(seedItems(args.initialCount));
      watch(
        () => args.initialCount,
        (count) => {
          items.value = seedItems(count);
        },
      );
      const createItem = (): AgendaPoint => ({ title: '' });

      return { args, items, createItem, ListPlus };
    },
    template: `
      <DynamicListInput
        v-model="items"
        :compact="args.compact"
        :disabled="args.disabled"
        :allow-empty="args.allowEmpty"
        :max="args.max"
        :empty-text="args.emptyText"
        :add-first-text="args.addFirstText"
        :add-text="args.addText"
        :empty-icon="ListPlus"
        :create-item="createItem"
      >
        <template #item="{ item, index, update }">
          <Input
            :model-value="item.title"
            :aria-label="'Klausimas ' + (index + 1)"
            placeholder="pvz. Dėl egzaminų tvarkaraščio"
            @update:model-value="value => update({ title: String(value) })"
          />
        </template>
      </DynamicListInput>
    `,
  }),
});

export default meta;

export const Default = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const canvas = within(canvasElement);
    await expect(canvas.getAllByRole('textbox')).toHaveLength(2);
    await userEvent.click(canvas.getByRole('button', { name: 'Pridėti klausimą' }));
    await waitFor(() => expect(canvas.getAllByRole('textbox')).toHaveLength(3));
  },
});

export const Compact = meta.story({
  args: { compact: true, initialCount: 3 },
});

export const Empty = meta.story({
  args: { allowEmpty: true, initialCount: 0 },
});

/** Add button disappears once the list reaches `max`. */
export const AtMaximum = meta.story({
  args: { max: 3, initialCount: 3 },
});

export const Disabled = meta.story({ tags: ['variant'], args: { disabled: true } });

export const Reorder = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const [firstInput, secondInput] = canvas.getAllByRole('textbox');
    const firstRow = firstInput!.closest('[data-dynamic-list-row]')!;
    const secondRow = secondInput!.closest('[data-dynamic-list-row]')!;
    const handle = firstRow.querySelector('[data-sort-handle]')!;
    const start = handle.getBoundingClientRect();
    const end = secondRow.getBoundingClientRect();

    const pointer = { pointerType: 'mouse', isPrimary: true, button: 0 };
    const destination = { ...pointer, clientX: end.x + end.width / 2, clientY: end.bottom - 8 };
    await fireEvent.pointerDown(handle, {
      ...pointer,
      buttons: 1,
      clientX: start.x + start.width / 2,
      clientY: start.y + start.height / 2,
    });
    try {
      // Sortable follows a moving pointer, so one jump is not enough to place the row.
      let step = 0;
      await waitFor(async () => {
        step += 1;
        await fireEvent.pointerMove(document, {
          ...destination,
          clientY: destination.clientY - (step % 2) * 4,
          buttons: 1,
        });
        expect(firstRow).toHaveClass('opacity-40');
        expect(secondRow.nextElementSibling).toBe(firstRow);
      });
    } finally {
      await fireEvent.pointerUp(secondRow, { ...destination, buttons: 0 });
    }
    await waitFor(() => expect(canvas.getAllByRole('textbox')).toEqual([secondInput, firstInput]));
  },
});
