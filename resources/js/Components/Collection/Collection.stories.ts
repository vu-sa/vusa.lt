import { ArrowUpRight, Pencil, Trash2 } from '@lucide/vue';
import { expect } from 'storybook/test';
import { ref, type Component, type ConcreteComponent } from 'vue';

import preview from '#storybook/preview';
import MeetingCollectionRow from '@/Components/Meetings/MeetingCollectionRow.vue';
import { CollectionSkeleton, EmptyState } from '@/Components/Patterns';
import type { CollectionFacet } from '@/Composables/useCollectionSource';

import CollectionActiveChips from './CollectionActiveChips.vue';
import CollectionFilterBar from './CollectionFilterBar.vue';
import CollectionQuickFilters from './CollectionQuickFilters.vue';
import CollectionResults from './CollectionResults.vue';
import CollectionRowActions from './CollectionRowActions.vue';
import CollectionTitleBand from './CollectionTitleBand.vue';
import CollectionViewToggle from './CollectionViewToggle.vue';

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
  { id: '1', title: 'Senato posėdis', start_time: at('2026-09-18T07:00:00Z'), institution_name_lt: 'VU SA Senato atstovai', tenant_shortname: 'VU SA', agenda_items_count: 6, type: 'in-person', completion_status: 'incomplete' },
  { id: '2', title: 'Sprendimas dėl biudžeto', start_time: at('2026-09-12T20:59:00Z'), institution_name_lt: 'VU MIF studentų atstovybė', tenant_shortname: 'VU MIF', agenda_items_count: 1, type: 'email', completion_status: 'complete' },
  { id: '3', title: 'Tarybos posėdis', start_time: at('2026-09-03T15:00:00Z'), institution_name_lt: 'VU SA Taryba', tenant_shortname: 'VU SA', agenda_items_count: 0, type: 'remote', completion_status: 'no_items' },
];

/**
 * Collection page anatomy: title band, quick filters, view toggle, facet filter bar, active chips,
 * rows, table sticky actions, loading, and empty states.
 */
const meta = preview.meta({
  title: 'Admin/Collections/Parts',
  component: CollectionTitleBand,
  subcomponents: {
    CollectionQuickFilters,
    CollectionViewToggle,
    CollectionFilterBar,
    CollectionActiveChips,
    CollectionRowActions,
    CollectionResults: CollectionResults as ConcreteComponent,
  },
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
  args: {
    eyebrow: 'ViSAK',
    title: 'Posėdžiai',
    lead: 'Fiksuok posėdžius, jų darbotvarkę ir balsavimus vienoje vietoje.',
  },
});

export default meta;

export const TitleBand = meta.story({
  render: args => ({
    components: { CollectionTitleBand },
    setup: () => ({ args }),
    template: '<div class="max-w-5xl bg-background p-6 text-foreground"><CollectionTitleBand v-bind="args" /></div>',
  }),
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
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { CollectionActiveChips },
    setup() {
      const chips = [{ id: 'year:2026', label: 'Metai: 2026' }, { id: 'completion_status:incomplete', label: 'Būsena: Neužpildyta' }];

      return { chips };
    },
    template: '<div class="max-w-3xl bg-background p-6 text-foreground"><CollectionActiveChips :chips="chips" :total="9" /></div>',
  }),
});

export const MeetingRows = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { MeetingCollectionRow },
    setup: () => ({ meetings }),
    template: `
      <ul class="max-w-3xl divide-y divide-border border-y border-border bg-background text-foreground">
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
    template: '<div class="max-w-3xl bg-background p-6 text-foreground"><CollectionSkeleton :rows="4" /></div>',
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
        { key: 'open', label: 'Atidaryti', role: 'open' as const, icon: ArrowUpRight, href: '/mano/items/1' },
        { key: 'edit', label: 'Redaguoti', role: 'edit' as const, icon: Pencil, href: '/mano/items/1/edit' },
        { key: 'delete', label: 'Ištrinti', icon: Trash2, destructive: true },
      ];

      return { actions };
    },
    template: '<div class="max-w-lg bg-background p-4 text-foreground"><CollectionRowActions :actions /></div>',
  }),
});

/** More columns than fit: the table scrolls sideways while the actions stay pinned to the right. */
export const WideTable = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { CollectionResults: CollectionResults as Component },
    setup() {
      const items = meetings.map(meeting => ({
        ...meeting,
        date: new Date(meeting.start_time * 1000).toLocaleDateString('lt-LT'),
        type_label: { 'in-person': 'Gyvas', 'email': 'El. paštu', 'remote': 'Nuotolinis' }[meeting.type],
        status: { incomplete: 'Neužpildyta', complete: 'Užpildyta', no_items: 'Nėra darbotvarkės' }[meeting.completion_status],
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
      const rowActions = (item: { id: string }) => [{ key: 'open', label: 'Atidaryti', role: 'open' as const, icon: ArrowUpRight, href: `/mano/meetings/${item.id}` }];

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
    const scroller = canvasElement.querySelector<HTMLElement>('[data-slot="collection-table"]')!;
    await expect(scroller.scrollWidth).toBeGreaterThan(scroller.clientWidth);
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
