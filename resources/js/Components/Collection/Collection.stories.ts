import { ArrowUpRight, Pencil, Trash2 } from '@lucide/vue';
import { trans } from 'laravel-vue-i18n';
import { expect, userEvent, waitFor, within } from 'storybook/test';
import { computed, ref, type Component, type ConcreteComponent } from 'vue';

import preview from '#storybook/preview';
import MeetingCollectionRow from '@/Components/Meetings/MeetingCollectionRow.vue';
import { CollectionSkeleton, EmptyState } from '@/Components/Patterns';
import type { CollectionFacet } from '@/Composables/useCollectionSource';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import CollectionActiveChips from './CollectionActiveChips.vue';
import CollectionConfirmAction from './CollectionConfirmAction.vue';
import CollectionFilterBar from './CollectionFilterBar.vue';
import CollectionPrimaryCell from './CollectionPrimaryCell.vue';
import CollectionPublishActions from './CollectionPublishActions.vue';
import CollectionQuickFilters from './CollectionQuickFilters.vue';
import CollectionResults from './CollectionResults.vue';
import CollectionRow from './CollectionRow.vue';
import CollectionRowActions from './CollectionRowActions.vue';
import CollectionSelectionBar from './CollectionSelectionBar.vue';
import CollectionTitleBand from './CollectionTitleBand.vue';
import CollectionTrashActions from './CollectionTrashActions.vue';
import CollectionViewToggle from './CollectionViewToggle.vue';
import { ROW_LIST_PANEL_CLASS } from './rowList';

const facets: CollectionFacet[] = [
  {
    field: 'year',
    label: 'Metai',
    type: 'year-pills',
    values: [
      { value: '2026', label: '2026', count: 41, isSelected: true },
      { value: '2025', label: '2025', count: 96, isSelected: false },
    ],
  },
  {
    field: 'completion_status',
    label: 'Būsena',
    type: 'checkbox',
    values: [
      { value: 'complete', label: 'Užpildyta', count: 30, isSelected: false },
      { value: 'incomplete', label: 'Neužpildyta', count: 9, isSelected: true },
      { value: 'no_items', label: 'Nėra darbotvarkės', count: 2, isSelected: false },
    ],
  },
];

const at = (iso: string) => Date.parse(iso) / 1000;

const meetings = [
  {
    id: '1',
    title: 'Senato posėdis',
    start_time: at('2026-09-18T07:00:00Z'),
    institution_name_lt: 'VU SA Senato atstovai',
    tenant_shortname: 'VU SA',
    agenda_items_count: 6,
    type: 'in-person',
    completion_status: 'incomplete',
  },
  {
    id: '2',
    title: 'Sprendimas dėl biudžeto',
    start_time: at('2026-09-12T20:59:00Z'),
    institution_name_lt: 'VU MIF studentų atstovybė',
    tenant_shortname: 'VU MIF',
    agenda_items_count: 1,
    type: 'email',
    completion_status: 'complete',
  },
  {
    id: '3',
    title: 'Tarybos posėdis',
    start_time: at('2026-09-03T15:00:00Z'),
    institution_name_lt: 'VU SA Taryba',
    tenant_shortname: 'VU SA',
    agenda_items_count: 0,
    type: 'remote',
    completion_status: 'no_items',
  },
];

/**
 * Collection page anatomy: title band, quick filters, view toggle, facet filter bar, active chips,
 * rows, table sticky actions, loading, and empty states.
 */
const meta = preview.meta({
  title: 'Admin UI/Lists and tables/Collection parts',
  component: CollectionTitleBand as Component,
  subcomponents: {
    CollectionQuickFilters,
    CollectionViewToggle,
    CollectionFilterBar,
    CollectionActiveChips,
    CollectionRowActions,
    CollectionSelectionBar,
    CollectionPublishActions,
    CollectionTrashActions,
    CollectionResults: CollectionResults as ConcreteComponent,
  },
  globals: { surface: 'admin' },
  parameters: { controls: { include: ['eyebrow', 'title', 'lead'] } },
  args: {
    eyebrow: 'ViSAK',
    title: 'Posėdžiai',
    lead: 'Fiksuok posėdžius, jų darbotvarkę ir balsavimus vienoje vietoje.',
  },
});

export default meta;

export const TitleBand = meta.story({
  render: (args) => ({
    components: { CollectionTitleBand },
    setup: () => ({ args }),
    template:
      '<div class="max-w-5xl bg-background p-6 text-foreground"><CollectionTitleBand v-bind="args" /></div>',
  }),
});

export const CreateActionPhone = meta.story({
  ...phoneStory,
  args: { title: 'Tarpkryptinių studijų programų komitetų posėdžiai' },
  render: (args) => ({
    components: { CollectionTitleBand },
    setup() {
      const created = ref(false);
      const createAction = {
        label: 'Fiksuoti posėdį',
        onClick: () => {
          created.value = true;
        },
      };
      return { args, created, createAction };
    },
    template: `
      <div class="p-4">
        <CollectionTitleBand v-bind="args" :create-action>
          <template #actions><button type="button">Importuoti</button></template>
        </CollectionTitleBand>
        <p v-if="created" role="status">Atverta posėdžio forma</p>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const canvas = within(canvasElement);
    const heading = canvas.getByRole('heading', { level: 1 }).getBoundingClientRect();
    const create = canvas.getByRole('button', { name: 'Fiksuoti posėdį' });
    const bounds = create.getBoundingClientRect();
    await expect(bounds.width).toBe(44);
    await expect(bounds.height).toBe(44);
    await expect(bounds.left).toBeGreaterThanOrEqual(heading.right);
    await expect(bounds.top).toBe(heading.top);
    await expect(
      canvas.getByRole('button', { name: 'Importuoti' }).getBoundingClientRect().top,
    ).toBeGreaterThan(heading.bottom);
    await userEvent.click(create);
    await expect(canvas.getByRole('status')).toHaveTextContent('Atverta posėdžio forma');
  },
});

export const QuickFiltersAndViews = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { CollectionQuickFilters, CollectionViewToggle },
    setup() {
      const view = ref('rows');
      const quick = [
        { id: 'mine', label: 'Mano institucijos', active: true },
        { id: 'no_votes', label: 'Be balsavimų', active: false },
        { id: 'this_year', label: 'Šie metai', active: false },
      ];

      return { view, quick };
    },
    template: `
      <div class="flex flex-col gap-4 bg-background p-6 text-foreground">
        <CollectionQuickFilters :filters="quick" />
        <CollectionViewToggle v-model="view" class="self-start" :views="['rows', 'table', 'preview']" />
      </div>`,
  }),
});

export const FilterBarOpen = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { CollectionFilterBar },
    setup() {
      const sheetOpen = ref(false);

      return { facets, sheetOpen };
    },
    template: `
      <div class="w-[880px] bg-background p-6 text-foreground">
        <CollectionFilterBar v-model:sheet-open="sheetOpen" :facets="facets" open :is-at-least-md="true" :active-count="2" />
      </div>`,
  }),
});

export const ActiveChips = meta.story({
  tags: ['variant'],
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { CollectionActiveChips },
    setup() {
      const chips = [
        {
          id: 'tenant_shortname:VU SA',
          label: 'Padalinys: VU SA',
          facet: { field: 'tenant_shortname', label: 'Padalinys', value: 'VU SA' },
        },
        { id: 'year:2026', label: 'Metai: 2026' },
        { id: 'completion_status:incomplete', label: 'Būsena: Neužpildyta' },
      ];

      return { chips };
    },
    template:
      '<div class="max-w-3xl bg-background p-6 text-foreground"><CollectionActiveChips :chips="chips" :total="9" /></div>',
  }),
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await expect(
      canvas.getByRole('button', { name: 'Šalinti filtrą Padalinys: VU SA' }),
    ).toBeVisible();
  },
});

export const MeetingRows = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { MeetingCollectionRow },
    setup: () => ({ meetings, ROW_LIST_PANEL_CLASS }),
    template: `
      <ul class="max-w-3xl text-foreground" :class="ROW_LIST_PANEL_CLASS">
        <li v-for="(meeting, index) in meetings" :key="meeting.id">
          <MeetingCollectionRow :meeting="meeting" :pinned="index === 0" />
        </li>
      </ul>`,
  }),
});

export const Loading = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { CollectionSkeleton },
    template:
      '<div class="max-w-3xl bg-background p-6 text-foreground"><CollectionSkeleton selectable :rows="4" /></div>',
  }),
});

export const EmptyAndNoResults = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { EmptyState },
    template: `
      <div class="grid max-w-4xl gap-8 bg-background p-6 text-foreground md:grid-cols-2">
        <EmptyState mode="empty" title="Posėdžių dar nėra" description="Čia atsiras institucijų posėdžiai." action-label="Fiksuoti posėdį" />
        <EmptyState mode="no-results" />
      </div>`,
  }),
});

export const RecordActions = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { CollectionRowActions },
    setup() {
      const actions = [
        {
          key: 'open',
          label: 'Atidaryti',
          role: 'open' as const,
          icon: ArrowUpRight,
          href: '/mano/items/1',
        },
        {
          key: 'edit',
          label: 'Redaguoti',
          role: 'edit' as const,
          icon: Pencil,
          href: '/mano/items/1/edit',
        },
        { key: 'delete', label: 'Ištrinti', icon: Trash2, destructive: true },
      ];

      return { actions };
    },
    template:
      '<div class="max-w-lg bg-background p-4 text-foreground"><CollectionRowActions :actions /></div>',
  }),
});

/** More columns than fit: the table scrolls sideways while the actions stay pinned to the right. */
export const WideTable = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { CollectionResults: CollectionResults as Component },
    setup() {
      const items = meetings.map((meeting) => ({
        ...meeting,
        date: new Date(meeting.start_time * 1000).toLocaleDateString('lt-LT'),
        type_label: { 'in-person': 'Gyvas', email: 'El. paštu', remote: 'Nuotolinis' }[
          meeting.type
        ],
        status: { incomplete: 'Neužpildyta', complete: 'Užpildyta', no_items: 'Nėra darbotvarkės' }[
          meeting.completion_status
        ],
      }));
      const columns = [
        { key: 'title', label: 'Posėdis', pinned: true, class: 'w-72' },
        { key: 'institution_name_lt', label: 'Institucija', class: 'w-72' },
        { key: 'tenant_shortname', label: 'Padalinys', class: 'w-32' },
        { key: 'date', label: 'Data', class: 'w-32' },
        { key: 'type_label', label: 'Tipas', class: 'w-32' },
        { key: 'agenda_items_count', label: 'Klausimai', class: 'w-32' },
        { key: 'status', label: 'Būsena', class: 'w-48' },
      ];
      const rowActions = (item: { id: string }) => [
        {
          key: 'open',
          label: 'Atidaryti',
          role: 'open' as const,
          icon: ArrowUpRight,
          href: `/mano/meetings/${item.id}`,
        },
      ];

      return { items, columns, rowActions };
    },
    template: `<div class="min-w-0 max-w-4xl bg-background p-4 text-foreground">
      <CollectionResults collection="story-wide" view="table" table-fixed :items :columns :row-actions :item-key="item => item.id"
        :is-loading="false" :is-loading-more="false" has-searched :has-more="false" :error="null" :is-filtered="false" :selected-key="null" :total="items.length">
        <template #cell="{ item, column }">{{ item[column.key] }}</template>
      </CollectionResults>
    </div>`,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await waitFor(() => {
      const scroller = canvasElement.querySelector<HTMLElement>('[data-slot="collection-table"]');
      if (!scroller) throw new Error('Nerasta lentelė.');
      expect(scroller.scrollWidth).toBeGreaterThan(scroller.clientWidth);
    });
  },
});

export const ResizeColumns = WideTable.extend({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const handle = canvas.getByRole('separator', { name: 'Posėdis' });
    await userEvent.dblClick(handle);
    handle.focus();
    const before = Number(handle.getAttribute('aria-valuenow'));

    await userEvent.keyboard('{ArrowRight}');
    await expect(handle).toHaveAttribute('aria-valuenow', String(before + 16));
    const head = handle.closest('th')!;
    await expect(Math.round(head.getBoundingClientRect().width)).toBe(before + 16);

    await userEvent.dblClick(handle);
    await expect(head.style.width).toBe('auto');
  },
});

export const MeetingRowsDarkCheck = MeetingRows.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});

export const FilterBarOpenDarkCheck = FilterBarOpen.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});

type ResultsState = 'error' | 'refreshing' | 'selection' | 'trash';

const collectionResults = (state: ResultsState) => () => ({
  components: {
    CollectionResults: CollectionResults as ConcreteComponent,
    CollectionConfirmAction,
    CollectionPublishActions,
    CollectionSelectionBar,
    CollectionTrashActions,
  },
  setup() {
    const isTrash = state === 'trash';
    const selectable = state === 'selection' || isTrash;
    const rows = isTrash
      ? [
          { id: 'trashed-1', title: 'Pavasario skaitymų programa' },
          { id: 'trashed-2', title: 'Užrašų mainų skelbimas' },
          { id: 'trashed-3', title: 'Skaityklų darbo laikas' },
        ]
      : [
          { id: 'draft-1', title: 'Atviros skaityklos savaitė' },
          { id: 'draft-2', title: 'Kvietimas į užrašų mainus' },
          { id: 'draft-3', title: 'Sesijos konsultacijų tvarka' },
        ];
    const items = ref(state === 'error' ? [] : rows);
    const selection = ref(
      isTrash
        ? rows.map((item) => item.id)
        : state === 'selection'
          ? rows.slice(0, 1).map((item) => item.id)
          : [],
    );
    const countLabel = 'Pažymėti įrašai';
    const clear = () => {
      selection.value = [];
    };
    const error = ref(state === 'error' ? 'Nepavyko įkelti sąrašo.' : null);
    const pending = ref<'restore' | 'delete' | null>(null);
    const dialog = computed(() => {
      if (!pending.value) return null;
      const destructive = pending.value === 'delete';
      return {
        title: destructive
          ? 'Ištrinti pažymėtus įrašus visam laikui?'
          : 'Atkurti pažymėtus įrašus?',
        confirmLabel: destructive ? 'Ištrinti visam laikui' : 'Atkurti',
        destructive,
      };
    });
    const retry = () => {
      items.value = rows;
      error.value = null;
    };
    const applyTrashAction = () => {
      const ids = pending.value === 'delete' ? selection.value.slice(0, 1) : selection.value;
      items.value = items.value.filter((item) => !ids.includes(item.id));
      pending.value = null;
      clear();
    };

    return {
      applyTrashAction,
      clear,
      countLabel,
      dialog,
      error,
      isTrash,
      items,
      pending,
      retry,
      selectable,
      selection,
      refreshing: state === 'refreshing',
    };
  },
  template: `
    <div class="min-h-64 max-w-3xl bg-background p-6 text-foreground">
      <CollectionResults
        collection="story-result-parts"
        view="rows"
        :items
        :item-key="item => item.id"
        :is-loading="refreshing"
        :is-loading-more="false"
        has-searched
        :has-more="false"
        :error
        :is-filtered="false"
        :selected-key="null"
        :total="items.length"
        :selectable
        v-model:selection="selection"
        @retry="retry"
      >
        <template #row="{ item }">{{ item.title }}</template>
      </CollectionResults>
      <CollectionSelectionBar v-if="selection.length" :count="selection.length" :count-label @clear="clear">
        <CollectionTrashActions
          v-if="isTrash"
          :selected-count="selection.length"
          :restore-count="selection.length"
          :delete-count="Math.min(selection.length, 1)"
          @restore="pending = 'restore'"
          @delete="pending = 'delete'"
        />
        <CollectionPublishActions v-else can-publish :can-draft="false" can-delete />
      </CollectionSelectionBar>
      <CollectionConfirmAction :dialog @cancel="pending = null" @confirm="applyTrashAction" />
    </div>
  `,
});

const noControls = { controls: { include: [] } };

export const RequestError = meta.story({
  parameters: noControls,
  render: collectionResults('error'),
});

/** Old rows stay visible while new results load; only the top progress bar moves. */
export const RefreshOverRows = meta.story({
  tags: ['variant'],
  parameters: noControls,
  render: collectionResults('refreshing'),
});

export const BulkSelection = meta.story({
  parameters: { ...noControls, docs: { story: { inline: false, height: '360px' } } },
  render: collectionResults('selection'),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const all = await canvas.findByRole('checkbox', { name: trans('Pažymėti visus rodomus') });
    await userEvent.click(all);
    const bar = within(await canvas.findByRole('region', { name: 'Pažymėti įrašai' }));
    await expect(await bar.findByRole('button', { name: trans('Paskelbti') })).toBeVisible();
    await userEvent.click(await bar.findByRole('button', { name: trans('Atšaukti žymėjimą') }));
    await waitFor(() => expect(all).not.toBeChecked());
    await userEvent.click(all);
    await expect(all).toBeChecked();
  },
});

export const TrashActions = meta.story({
  parameters: { ...noControls, docs: { story: { inline: false, height: '360px' } } },
  render: collectionResults('trash'),
});

export const CheckboxAlignment = meta.story({
  tags: ['variant'],
  render: () => ({
    components: {
      CollectionResults: CollectionResults as Component,
      CollectionPrimaryCell,
      CollectionRow,
    },
    setup() {
      const items = [
        { id: '1', title: 'Senatas' },
        { id: '2', title: 'Tarpkryptinių studijų programų taryba' },
      ];
      const columns = [{ key: 'title', label: 'Pavadinimas' }];
      const rowActions = () => [{ key: 'open', role: 'open', primary: true, label: 'Atverti' }];
      return { items, columns, rowActions };
    },
    template: `
      <div class="space-y-4 p-4">
        <CollectionResults v-for="view in ['table', 'rows']" :key="view" :collection="'alignment-' + view" :view
          :items :columns :row-actions :item-key="item => item.id" selectable has-searched
          :is-loading="false" :is-loading-more="false" :has-more="false" :error="null"
          :is-filtered="false" :selected-key="null" :total="items.length">
          <template #cell="{ item }">
            <CollectionPrimaryCell class="w-40" :title="item.title" title-lines="2" />
          </template>
          <template #row="{ item, actions }">
            <CollectionRow class="px-3 py-2.5 sm:px-4" :actions>
              <CollectionPrimaryCell class="max-w-40" :title="item.title" title-lines="2" />
            </CollectionRow>
          </template>
        </CollectionResults>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const centre = (element: Element) => {
      const rect = element.getBoundingClientRect();
      return rect.top + rect.height / 2;
    };

    for (const selector of ['tbody tr', '[data-collection-key]']) {
      const rows = [...canvasElement.querySelectorAll(selector)];
      await expect(rows).toHaveLength(2);

      for (const [index, row] of rows.entries()) {
        const checkbox = row.querySelector('[role="checkbox"]')!;
        const title = row.querySelector('[data-slot="collection-primary-cell"] > p')!;
        const lineHeight = Number.parseFloat(getComputedStyle(title).lineHeight);
        const titleBounds = title.getBoundingClientRect();
        await expect(titleBounds.height).toBe(lineHeight * (index + 1));
        await expect(
          Math.abs(centre(checkbox) - (titleBounds.top + lineHeight / 2)),
        ).toBeLessThanOrEqual(1);
      }
    }

    const header = canvasElement.querySelector('thead')!;
    const selectAll = header.querySelector('[role="checkbox"]')!;
    const titleHeader = within(header as HTMLElement).getByRole('columnheader', {
      name: 'Pavadinimas',
    });
    await expect(Math.abs(centre(selectAll) - centre(titleHeader))).toBeLessThanOrEqual(1);
  },
});

export const CheckboxAlignmentPhone = CheckboxAlignment.extend({
  ...phoneStory,
  tags: ['variant'],
});
