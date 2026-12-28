import { usePage } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import {
  defineComponent,
  onBeforeUnmount,
  onUnmounted,
  ref,
  watch,
  type ConcreteComponent,
} from 'vue';

import preview from '#storybook/preview';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import type { CollectionColumn } from '@/Components/Collection/types';
import PreviewPane from '@/Components/Patterns/PreviewPane.vue';
import { Button } from '@/Components/ui/button';
import { useLocalCollectionSource } from '@/Composables/collectionSource/local';
import type { CollectionViewMode } from '@/Composables/useCollectionView';
import { stubApi } from '@/mocks/emptyApi';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import CollectionPage from './CollectionPage.vue';

interface Institution {
  id: string;
  name: string;
  tenant: string;
  kind: string;
  members: number;
  last_meeting: string;
  next_meeting: string;
  coordinator: string;
}

const institutions: Institution[] = [
  {
    id: '1',
    name: 'VU Senatas',
    tenant: 'VU SA',
    kind: 'Valdymo organas',
    members: 26,
    last_meeting: '2026-12-15',
    next_meeting: '2027-01-19',
    coordinator: 'Ona Onaitė',
  },
  {
    id: '2',
    name: 'Matematikos ir informatikos fakulteto taryba',
    tenant: 'VU SA MIF',
    kind: 'Taryba',
    members: 21,
    last_meeting: '2026-12-02',
    next_meeting: '2027-01-13',
    coordinator: 'Jonas Jonaitis',
  },
  {
    id: '3',
    name: 'Informatikos studijų programų komitetas',
    tenant: 'VU SA MIF',
    kind: 'Komitetas',
    members: 9,
    last_meeting: '2026-11-24',
    next_meeting: '2027-01-20',
    coordinator: 'Jonas Jonaitis',
  },
  {
    id: '4',
    name: 'Filologijos fakulteto taryba',
    tenant: 'VU SA FilF',
    kind: 'Taryba',
    members: 19,
    last_meeting: '2026-12-09',
    next_meeting: '2027-01-27',
    coordinator: 'Rūta Rutkauskė',
  },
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

const wideColumns: CollectionColumn[] = [
  { ...columns[0]!, class: 'w-96' },
  { ...columns[1]!, class: 'w-48' },
  { ...columns[2]!, class: 'w-48' },
  { key: 'members', label: 'Nariai', class: 'w-32' },
  { key: 'last_meeting', label: 'Paskutinis posėdis', class: 'w-56' },
  { key: 'next_meeting', label: 'Kitas posėdis', class: 'w-56' },
  { key: 'coordinator', label: 'Koordinuoja', class: 'w-64' },
];

const inView =
  (view: CollectionViewMode, shownColumns = columns) =>
  () => ({
    components: {
      Button,
      CollectionPage: CollectionPage as unknown as ConcreteComponent,
      CollectionPrimaryCell,
      CollectionRow,
      Plus,
      PreviewPane,
    },
    setup() {
      const collection = `story-${view}${shownColumns.length}`;
      const userId = usePage().props.auth?.user?.id ?? 'guest';
      const filterKey = `collection-filters:${userId}:${window.location.pathname}`;
      const resetCollectionState = () => {
        const url = new URL(window.location.href);
        for (const key of ['search', 'sort', 'pages', 'tenant', 'kind', 'view', 'item']) {
          url.searchParams.delete(key);
        }
        if (url.href !== window.location.href) {
          window.history.replaceState(window.history.state, '', url);
        }
        localStorage.removeItem(filterKey);
        localStorage.removeItem(`admin-collection-view:${userId}:${collection}`);
        localStorage.removeItem(`admin-collection-filters:${userId}:${collection}`);
      };

      resetCollectionState();
      onUnmounted(resetCollectionState);

      const source = useLocalCollectionSource<Institution>({
        items: institutions,
        searchText: (item) => [item.name, item.tenant],
        sortOptions: [
          { value: 'name:asc', label: 'Pagal pavadinimą (A–Z)', by: (item) => item.name },
        ],
        defaultSort: 'name:asc',
        facets: [
          { field: 'tenant', label: 'Padalinys', get: (item) => item.tenant },
          { field: 'kind', label: 'Tipas', get: (item) => item.kind },
        ],
      });
      const quickFilters = ref([{ id: 'mine', label: 'Mano institucijos', active: false }]);

      return {
        source,
        columns: shownColumns,
        tableFixed: shownColumns === wideColumns,
        quickFilters,
        collection,
        view,
        ROW_PADDING_CLASS,
        rowActions: () => actions,
        itemKey: (item: Institution) => item.id,
      };
    },
    template: `
    <div class="min-h-dvh bg-background p-4 text-foreground md:p-8">
      <CollectionPage
        :source :columns :table-fixed :quick-filters :row-actions :item-key
        :collection :default-view="view"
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

const StubApiStage = defineComponent({
  setup(_, { slots }) {
    const fetchSpy = stubApi();
    onBeforeUnmount(() => fetchSpy.mockRestore());

    return () => slots.default?.();
  },
});

/** The whole index page: title and actions, quick filters, one row of controls, then the results. */
const meta = preview.meta({
  title: 'Admin UI/Page layouts/Collection page',
  component: CollectionPage as unknown as ConcreteComponent,
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
  decorators: [
    () => ({ components: { StubApiStage }, template: '<StubApiStage><story /></StubApiStage>' }),
  ],
  render: inView('rows'),
});

export default meta;

export const Rows = meta.story({
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    const otherInstitution = 'Filologijos fakulteto taryba';
    await expect(canvas.getByText(otherInstitution)).toBeVisible();
    await userEvent.type(canvas.getByPlaceholderText('Ieškoti'), 'senatas');
    await waitFor(() => expect(canvas.queryByText(otherInstitution)).not.toBeInTheDocument());
    await expect(await canvas.findByText('VU Senatas')).toBeVisible();
  },
});
export const Table = meta.story({ render: inView('table') });
/** More columns than fit: the table scrolls sideways and the actions stay pinned. */
export const WideTable = meta.story({ render: inView('table', wideColumns) });
export const Preview = meta.story({ render: inView('preview') });
export const TableDarkCheck = meta.story({
  tags: ['dark-check'],
  render: inView('table'),
  globals: { theme: 'dark' },
});
export const Phone = meta.story({ ...phoneStory });

export const KeyboardFiltersPhone = Phone.extend({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    within(canvasElement).getByRole('button', { name: 'Filtrai' }).focus();
    await userEvent.keyboard('{Enter}');
    const sheet = await screen.findByRole('dialog', { name: 'Filtrai' });
    await waitFor(() => expect(sheet).toBeVisible());
  },
});

/** Live controls for page title, lead, search placeholder and default view. */
export const Playground = meta
  .type<{
    args: {
      title: string;
      lead: string;
      searchPlaceholder: string;
      defaultView: CollectionViewMode;
    };
  }>()
  .story({
    argTypes: {
      title: { control: 'text' },
      lead: { control: 'text' },
      searchPlaceholder: { control: 'text' },
      defaultView: { control: 'inline-radio', options: ['rows', 'table', 'preview'] },
    },
    args: {
      title: 'Institucijos',
      lead: 'Organai, kuriuose atstovauji studentams.',
      searchPlaceholder: 'Ieškoti institucijų…',
      defaultView: 'rows',
    },
    parameters: { controls: { include: ['title', 'lead', 'searchPlaceholder', 'defaultView'] } },
    render: (args) => ({
      components: {
        Button,
        CollectionPage: CollectionPage as unknown as ConcreteComponent,
        CollectionPrimaryCell,
        CollectionRow,
        Plus,
        PreviewPane,
      },
      setup() {
        const userId = usePage().props.auth?.user?.id ?? 'guest';
        const modes: CollectionViewMode[] = ['rows', 'table', 'preview'];
        const resetPlaygroundState = () => {
          const url = new URL(window.location.href);
          for (const key of ['search', 'sort', 'pages', 'tenant', 'kind', 'view', 'item']) {
            url.searchParams.delete(key);
          }
          if (url.href !== window.location.href) {
            window.history.replaceState(window.history.state, '', url);
          }
          localStorage.removeItem(`collection-filters:${userId}:${window.location.pathname}`);
          for (const mode of modes) {
            localStorage.removeItem(`admin-collection-view:${userId}:story-playground-${mode}`);
            localStorage.removeItem(`admin-collection-filters:${userId}:story-playground-${mode}`);
          }
        };

        resetPlaygroundState();
        // Remounting clears the remembered view that `useCollectionView` reads only at setup.
        watch(() => args.defaultView, resetPlaygroundState, { flush: 'sync' });
        onUnmounted(resetPlaygroundState);

        const source = useLocalCollectionSource<Institution>({
          items: institutions,
          searchText: (item) => [item.name, item.tenant],
          sortOptions: [
            { value: 'name:asc', label: 'Pagal pavadinimą (A–Z)', by: (item) => item.name },
          ],
          defaultSort: 'name:asc',
          facets: [
            { field: 'tenant', label: 'Padalinys', get: (item) => item.tenant },
            { field: 'kind', label: 'Tipas', get: (item) => item.kind },
          ],
        });
        const quickFilters = ref([{ id: 'mine', label: 'Mano institucijos', active: false }]);

        return {
          args,
          source,
          columns,
          quickFilters,
          ROW_PADDING_CLASS,
          rowActions: () => actions,
          itemKey: (item: Institution) => item.id,
        };
      },
      template: `
      <div class="min-h-dvh bg-background p-4 text-foreground md:p-8">
        <CollectionPage
          :key="args.defaultView"
          :source :columns :quick-filters :row-actions :item-key
          :collection="'story-playground-' + args.defaultView"
          :default-view="args.defaultView"
          eyebrow="ViSAK"
          :title="args.title"
          :lead="args.lead || undefined"
          :search-placeholder="args.searchPlaceholder || undefined"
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
    }),
  });
