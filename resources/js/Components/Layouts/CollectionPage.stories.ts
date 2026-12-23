import { Plus } from '@lucide/vue';
import { expect, userEvent, within } from 'storybook/test';
import { ref, type ConcreteComponent } from 'vue';

import preview from '#storybook/preview';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import type { CollectionColumn } from '@/Components/Collection/types';
import PreviewPane from '@/Components/Patterns/PreviewPane.vue';
import { Button } from '@/Components/ui/button';
import { useLocalCollectionSource } from '@/Composables/collectionSource/local';
import type { CollectionViewMode } from '@/Composables/useCollectionView';

import CollectionPage from './CollectionPage.vue';

interface Institution { id: string; name: string; tenant: string; kind: string }

const institutions: Institution[] = [
  { id: '1', name: 'VU Senatas', tenant: 'VU SA', kind: 'Valdymo organas' },
  { id: '2', name: 'Matematikos ir informatikos fakulteto taryba', tenant: 'VU SA MIF', kind: 'Taryba' },
  { id: '3', name: 'Informatikos studijų programų komitetas', tenant: 'VU SA MIF', kind: 'Komitetas' },
  { id: '4', name: 'Filologijos fakulteto taryba', tenant: 'VU SA FilF', kind: 'Taryba' },
];
const columns: CollectionColumn[] = [
  { key: 'name', label: 'Institucija', sortField: 'name' },
  { key: 'tenant', label: 'Padalinys' },
  { key: 'kind', label: 'Tipas' },
];
const actions = [
  { key: 'open', label: 'Atidaryti', role: 'open', primary: true, href: '#' },
  { key: 'edit', label: 'Redaguoti', href: '#' },
];

const inView = (view: CollectionViewMode) => () => ({
  components: { Button, CollectionPage: CollectionPage as unknown as ConcreteComponent, CollectionPrimaryCell, CollectionRow, Plus, PreviewPane },
  setup() {
    const source = useLocalCollectionSource<Institution>({
      items: institutions,
      searchText: item => [item.name, item.tenant],
      sortOptions: [{ value: 'name:asc', label: 'Pagal pavadinimą (A–Z)', by: item => item.name }],
      defaultSort: 'name:asc',
      facets: [
        { field: 'tenant', label: 'Padalinys', get: item => item.tenant },
        { field: 'kind', label: 'Tipas', get: item => item.kind },
      ],
    });
    const quickFilters = ref([{ id: 'mine', label: 'Mano institucijos', active: false }]);

    return { source, columns, quickFilters, view, ROW_PADDING_CLASS, rowActions: () => actions, itemKey: (item: Institution) => item.id };
  },
  template: `
    <div class="min-h-dvh bg-background p-4 text-foreground md:p-8">
      <CollectionPage
        :source :columns :quick-filters :row-actions :item-key
        :collection="'story-' + view" :default-view="view"
        eyebrow="ViSAK" title="Institucijos" lead="Organai, kuriuose atstovauji studentams."
      >
        <template #actions><Button variant="brand"><Plus />Nauja institucija</Button></template>
        <template #row="{ item, actions }">
          <CollectionRow :actions :class="ROW_PADDING_CLASS">
            <CollectionPrimaryCell :title="item.name" href="#" :sub="item.tenant + ' · ' + item.kind" />
          </CollectionRow>
        </template>
        <template #cell="{ item, column }">
          <CollectionPrimaryCell v-if="column.key === 'name'" :title="item.name" href="#" />
          <template v-else>{{ item[column.key] }}</template>
        </template>
        <template #preview="{ item }">
          <PreviewPane eyebrow="Institucija" :title="item.name" :subtitle="item.tenant">{{ item.kind }}</PreviewPane>
        </template>
      </CollectionPage>
    </div>
  `,
});

/** The whole index page: title and actions, quick filters, one row of controls, then the results. */
const meta = preview.meta({
  title: 'Admin/Layouts/CollectionPage',
  component: CollectionPage as unknown as ConcreteComponent,
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen', a11y: { test: 'error' } },
  render: inView('rows'),
});

export default meta;

export const Rows = meta.story({
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.type(canvas.getByPlaceholderText('Ieškoti'), 'senatas');
    await expect(await canvas.findByText('VU Senatas')).toBeVisible();
  },
});
export const Table = meta.story({ render: inView('table') });
export const Preview = meta.story({ render: inView('preview') });
export const TableDark = meta.story({ tags: ['dark-check'], render: inView('table'), globals: { theme: 'dark' } });
export const Phone = meta.story({ globals: { viewport: { value: 'phone', isRotated: false } } });
