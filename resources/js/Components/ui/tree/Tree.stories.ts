import { expect, userEvent, waitFor, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';

import Tree from './Tree.vue';

interface StructureNode {
  id: string;
  label: string;
  disabled?: boolean;
  children?: StructureNode[];
}

const structureTree: StructureNode[] = [
  {
    id: 'vusa',
    label: 'Vilniaus universiteto Studentų atstovybė',
    children: [
      {
        id: 'centriniai',
        label: 'Centriniai valdymo organai',
        children: [
          { id: 'parlamentas', label: 'VU SA Parlamentas' },
          { id: 'taryba', label: 'VU SA Taryba' },
          { id: 'revizija', label: 'Revizijos komisija', disabled: true },
        ],
      },
      {
        id: 'padaliniai',
        label: 'VU SA padaliniai',
        children: [
          {
            id: 'mif',
            label: 'VU SA MIF',
            children: [
              { id: 'mif-taryba', label: 'MIF fakulteto taryba' },
              {
                id: 'mif-komitetai',
                label: 'Studijų programų komitetai',
                children: [
                  { id: 'mif-spk-inf', label: 'Informatikos studijų programų komitetas' },
                  { id: 'mif-spk-ps', label: 'Programų sistemų studijų programų komitetas' },
                ],
              },
            ],
          },
          {
            id: 'filf',
            label: 'VU SA FilF',
            children: [
              { id: 'filf-taryba', label: 'FilF fakulteto taryba' },
              { id: 'filf-komitetas', label: 'Filologijos studijų programų komitetas' },
            ],
          },
          {
            id: 'gmc',
            label: 'VU SA GMC',
            children: [
              { id: 'gmc-taryba', label: 'GMC taryba' },
            ],
          },
        ],
      },
    ],
  },
];

const getKey = (item: Record<string, unknown>) => String(item.id);

interface TreeStoryArgs {
  multiple: boolean;
  filter: string;
  defaultExpandAll: boolean;
}

/** Hierarchical tree list supporting branch expansion, multi-select checkboxes and live filtering. */
const meta = preview.type<{ args: TreeStoryArgs }>().meta({
  title: 'Admin/Patterns/Tree',
  component: Tree,
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-md p-6"><story /></div>' })],
  argTypes: {
    multiple: { control: 'boolean' },
    filter: { control: 'text' },
    defaultExpandAll: { control: 'boolean' },
  },
  args: {
    items: structureTree,
    getKey,
    multiple: false,
    filter: '',
    defaultExpandAll: false,
  },
  parameters: {
    controls: { include: ['multiple', 'filter', 'defaultExpandAll'] },
  },
  render: args => ({
    components: { Tree },
    setup() {
      const selectedKeys = ref<(string | number)[]>(['mif-taryba', 'filf-taryba']);
      const lastSelected = ref<string>('Nepasirinkta');

      function onSelect(item: Record<string, unknown>): void {
        lastSelected.value = String(item.label ?? '');
      }

      return {
        args,
        structureTree,
        selectedKeys,
        lastSelected,
        onSelect,
        getKey,
        isItemDisabled: (item: Record<string, unknown>) => Boolean(item.disabled),
      };
    },
    template: `
      <div class="space-y-3">
        <div class="rounded-md border border-border bg-card p-2">
          <Tree
            :key="String(args.defaultExpandAll)"
            v-model="selectedKeys"
            :items="structureTree"
            :get-key="getKey"
            :is-item-disabled="isItemDisabled"
            :default-expanded="['vusa', 'padaliniai']"
            :default-expand-all="args.defaultExpandAll"
            :multiple="args.multiple"
            :filter="args.filter"
            @select="onSelect"
          />
        </div>
        <p class="text-xs text-muted-foreground" data-testid="tree-status">
          <template v-if="args.multiple">Pažymėta: {{ selectedKeys.length }}</template>
          <template v-else>Pasirinkta: {{ lastSelected }}</template>
        </p>
      </div>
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
    await userEvent.click(canvas.getByText('VU SA MIF'));
    const committeeGroup = await canvas.findByText('Studijų programų komitetai');
    await userEvent.click(committeeGroup);
    const leaf = await canvas.findByText('Informatikos studijų programų komitetas');
    await userEvent.click(leaf);
    await waitFor(() => expect(canvas.getByTestId('tree-status')).toHaveTextContent('Informatikos studijų programų komitetas'));
  },
});

export const MultiSelect = meta.story({
  args: { multiple: true, defaultExpandAll: true },
});

/** Typing a query keeps matching branches and expands their ancestors automatically. */
export const Filtered = meta.story({
  args: { filter: 'komitetas' },
});
