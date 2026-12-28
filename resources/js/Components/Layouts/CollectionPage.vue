<template>
  <div
    ref="root"
    class="flex max-w-full min-w-0 flex-col gap-3 lg:gap-4"
    data-slot="collection-page"
  >
    <Head :title />

    <CollectionTitleBand :eyebrow :title :lead :create-action>
      <template v-if="$slots.lead" #lead>
        <slot name="lead" />
      </template>
      <template v-if="$slots.actions" #actions>
        <slot name="actions" />
      </template>
    </CollectionTitleBand>

    <div v-if="isAtLeastMd && (quickFilters?.length || $slots['quick-filters'])">
      <slot
        name="quick-filters"
        :filters="quickFilters ?? []"
        :toggle="(id: string) => emit('quickFilter', id)"
      >
        <CollectionQuickFilters
          :filters="quickFilters ?? []"
          @toggle="(id) => emit('quickFilter', id)"
        />
      </slot>
    </div>

    <section
      class="flex max-w-full min-w-0 flex-col gap-2 border-b border-border pb-3 lg:gap-3 lg:pb-4"
      :aria-label="$t('Paieška ir filtrai')"
    >
      <CollectionControlRow
        :query="source.query.value"
        :placeholder="searchPlaceholder ?? $t('common.search')"
        :has-filters="
          source.facets.value.length > 0 ||
          Boolean(trash && (trash.active || trash.count > 0)) ||
          (!isAtLeastMd && Boolean(quickFilters?.length))
        "
        :filters-open="isAtLeastMd ? filtersOpen : sheetOpen"
        :active-filter-count="source.activeFilterCount.value + (trash?.active ? 1 : 0)"
        @search="(query, immediate) => source.search(query, immediate)"
        @toggle-filters="toggleFilters"
      >
        <template #view-toggle>
          <CollectionViewToggle
            :model-value="view"
            :views="availableViews"
            @update:model-value="changeView"
          />
        </template>
      </CollectionControlRow>

      <CollectionFilterBar
        v-model:sheet-open="sheetOpen"
        :facets="source.facets.value"
        :quick-filters="quickFilters ?? []"
        :trash="trash && (trash.active || trash.count > 0) ? trash : undefined"
        :open="filtersOpen"
        :is-at-least-md
        :active-count="source.activeFilterCount.value + (trash?.active ? 1 : 0)"
        @toggle="source.toggleFilter"
        @set-facet="source.setFilter"
        @quick-filter="(id) => emit('quickFilter', id)"
        @toggle-trash="toggleTrash"
        @clear="clearFilters"
      />

      <CollectionActiveChips
        v-if="activeChips.length > 0"
        :chips="activeChips"
        @remove="removeChip"
        @clear="clearFilters"
      />
    </section>

    <p
      v-if="trash?.active"
      :class="[
        'flex items-center gap-2 rounded-lg border px-4 py-3 text-sm text-status-attention',
        noticeToneClass.attention,
      ]"
      role="status"
    >
      <Trash2 class="size-4 shrink-0" aria-hidden="true" />
      {{ $t('trash.notice') }}
    </p>

    <CollectionResults
      v-model:selection="selection"
      :collection
      :view
      :items="source.items.value"
      :pinned="pinnedItems"
      :item-key
      :columns="shownColumns"
      :row-actions
      :can-show-table-action
      :is-loading="source.isLoading.value"
      :is-loading-more="source.isLoadingMore.value"
      :has-searched="source.hasSearched.value"
      :has-more="source.hasMore.value"
      :error="source.error.value"
      :is-filtered
      :selected-key
      :selectable="rowsSelectable"
      :can-select="canSelectRow"
      :selection-pending
      :sort-by="source.sortBy.value"
      :sort-options="source.sortOptions.value"
      :total="source.total.value"
      :table-fixed
      :row-muted
      @row-action="(item, key) => emit('rowAction', item, key)"
      @row-navigate="(item, key) => emit('rowNavigate', item, key)"
      @clear="clearAll"
      @retry="source.refresh"
      @load-more="source.loadMore"
      @select="select"
      @sort="source.setSortBy"
    >
      <template #row="slotProps">
        <slot name="row" v-bind="slotProps" />
        <p
          v-if="deletedOn(slotProps.item)"
          class="-mt-1 px-3 pb-2.5 text-xs text-muted-foreground sm:px-4"
          data-slot="collection-deleted-at"
        >
          {{ $t('Ištrinta') }} {{ deletedOn(slotProps.item) }}
        </p>
      </template>
      <template v-if="$slots.card" #card="slotProps">
        <slot name="card" v-bind="slotProps" />
      </template>
      <template v-if="$slots.cell" #cell="slotProps">
        <span
          v-if="slotProps.column.key === DELETED_AT_COLUMN"
          class="text-muted-foreground tabular-nums"
          >{{ deletedOn(slotProps.item) ?? '—' }}</span
        >
        <span
          v-else-if="recordDates && isRecordDate(slotProps.column.key)"
          class="text-muted-foreground tabular-nums"
          >{{ recordDate(slotProps.item, slotProps.column.key) }}</span
        >
        <slot v-else name="cell" v-bind="slotProps" />
      </template>
      <template v-if="$slots['table-action']" #table-action="slotProps">
        <slot name="table-action" v-bind="slotProps" />
      </template>
      <template v-if="$slots.preview" #preview="slotProps">
        <slot name="preview" v-bind="slotProps" />
      </template>
      <template v-if="$slots.empty" #empty>
        <slot name="empty" />
      </template>
    </CollectionResults>

    <CollectionSelectionBar
      v-if="rowsSelectable && selection.length > 0"
      :count="selection.length"
      :count-label="$t('Pažymėta')"
      @clear="selection = []"
    >
      <CollectionTrashActions
        v-if="trash?.active"
        :selected-count="selection.length"
        :restore-count="trashActions.restorable.value.length"
        :archive-count="trashActions.archivable.value.length"
        :delete-count="trashActions.deletable.value.length"
        :pending="trashActions.isPending.value"
        @restore="trashActions.restore"
        @archive="trashActions.archive"
        @delete="trashActions.askDelete"
      />
      <slot
        v-else
        name="bulk-actions"
        :selected="selectedItems"
        :clear="
          () => {
            selection = [];
          }
        "
      />
    </CollectionSelectionBar>
    <CollectionConfirmAction
      :dialog="trashActions.dialog.value"
      @confirm="trashActions.confirmDelete"
      @cancel="trashActions.pendingDelete.value = null"
    />
    <RestoreRelatedDialog v-if="trash?.active" />
  </div>
</template>

<script setup lang="ts" generic="T">
import { Head, router } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, onBeforeUnmount, provide, ref, watch } from 'vue';

import CollectionActiveChips from '@/Components/Collection/CollectionActiveChips.vue';
import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionControlRow from '@/Components/Collection/CollectionControlRow.vue';
import CollectionFilterBar from '@/Components/Collection/CollectionFilterBar.vue';
import CollectionQuickFilters from '@/Components/Collection/CollectionQuickFilters.vue';
import CollectionResults from '@/Components/Collection/CollectionResults.vue';
import CollectionSelectionBar from '@/Components/Collection/CollectionSelectionBar.vue';
import CollectionTitleBand, {
  type CollectionCreateAction,
} from '@/Components/Collection/CollectionTitleBand.vue';
import CollectionTrashActions from '@/Components/Collection/CollectionTrashActions.vue';
import CollectionViewToggle from '@/Components/Collection/CollectionViewToggle.vue';
import RestoreRelatedDialog from '@/Components/Collection/RestoreRelatedDialog.vue';
import type {
  CollectionColumn,
  CollectionQuickFilter,
  CollectionTrash,
} from '@/Components/Collection/types';
import { useTrashBulkActions } from '@/Components/Collection/useTrashBulkActions';
import { EMPTY_STATE_HEADING_KEY } from '@/Components/Patterns/emptyState';
import { noticeToneClass } from '@/Components/ui/alert';
import { useAtLeast } from '@/Composables/useAtLeast';
import { useCollectionControls } from '@/Composables/useCollectionControls';
import type { CollectionChip, CollectionSource } from '@/Composables/useCollectionSource';
import { useCollectionView, type CollectionViewMode } from '@/Composables/useCollectionView';
import { useListDetailSelection } from '@/Composables/useListDetailSelection';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { formatRecordDate } from '@/Utils/dateTime';

import { useListUsage } from './useListUsage';

provide(EMPTY_STATE_HEADING_KEY, 'h2');

const props = withDefaults(
  defineProps<{
    source: CollectionSource<T>;
    /** Stable name; scopes the remembered view and filter-bar state. */
    collection: string;
    eyebrow?: string;
    title: string;
    lead?: string;
    createAction?: CollectionCreateAction;
    defaultView: CollectionViewMode;
    itemKey: (item: T) => string;
    quickFilters?: CollectionQuickFilter[];
    columns?: CollectionColumn[];
    rowActions?: (item: T) => AdminRecordAction[];
    /** Which rows show the supplementary `table-action` slot beside their record actions. */
    canShowTableAction?: (item: T) => boolean;
    /** Records the user just changed, shown until the search index reflects them (O1's Typesense trap). */
    pinnedItems?: readonly T[];
    searchPlaceholder?: string;
    /** Views this collection offers; the viewport narrows them further. */
    availableViews?: CollectionViewMode[];
    /** Shows checkboxes; selected rows reach the `bulk-actions` slot in a bottom-pinned bar. */
    selectable?: boolean;
    isSelectionPending?: (item: T) => boolean;
    /** Rows that may not be selected get no checkbox. */
    canSelect?: (item: T) => boolean;
    /** Soft-deleted records as a filter over this same page (`?showDeleted=true`). */
    trash?: CollectionTrash;
    /** URL params that scope the server response (e.g. `tenant`, `lang`) and so survive the trash toggle. */
    keepParams?: string[];
    /** Keep table columns within assigned widths when cells contain long text. */
    tableFixed?: boolean;
    rowMuted?: (item: T) => boolean;
    /** Adds the Sukurta and Atnaujinta columns, off until "Stulpeliai" turns them on. */
    recordDates?: boolean;
    /** For a configuration list of a few dozen rows at most: no view toggle, column menu or record dates. */
    compact?: boolean;
  }>(),
  {
    eyebrow: undefined,
    lead: undefined,
    quickFilters: undefined,
    columns: undefined,
    canShowTableAction: undefined,
    pinnedItems: undefined,
    searchPlaceholder: undefined,
    availableViews: undefined,
    canSelect: undefined,
    trash: undefined,
    keepParams: undefined,
  },
);

const emit = defineEmits<{
  quickFilter: [id: string];
  rowAction: [item: T, key: string];
  rowNavigate: [item: T, key: string];
}>();

const slots = defineSlots<{
  lead?: () => unknown;
  actions: () => unknown;
  /** Replaces the chips row, e.g. to wrap it in a spotlight; render `CollectionQuickFilters` inside. */
  'quick-filters'?: (props: {
    filters: CollectionQuickFilter[];
    toggle: (id: string) => void;
  }) => unknown;
  row: (props: {
    item: T;
    index: number;
    actions: AdminRecordAction[];
    view: CollectionViewMode;
    selected: boolean;
    pinned: boolean;
  }) => unknown;
  /** Needed when `availableViews` offers `cards`. */
  card?: (props: { item: T; actions: AdminRecordAction[]; pinned: boolean }) => unknown;
  cell: (props: {
    item: T;
    actions: AdminRecordAction[];
    column: CollectionColumn;
    pinned: boolean;
  }) => unknown;
  'table-action'?: (props: { item: T }) => unknown;
  preview: (props: { item: T; actions: AdminRecordAction[] }) => unknown;
  empty: () => unknown;
  'bulk-actions': (props: { selected: T[]; clear: () => void }) => unknown;
}>();

// Every trash view says when a record was deleted, so pages do not each add the column.
const DELETED_AT_COLUMN = 'deleted_at';

const RECORD_DATE_COLUMNS = ['created_at', 'updated_at'] as const;
type RecordDateColumn = (typeof RECORD_DATE_COLUMNS)[number];

const shownColumns = computed<CollectionColumn[] | undefined>(
  () =>
    props.columns && [
      ...(props.compact
        ? props.columns.map((column) => ({ ...column, pinned: true }))
        : props.columns),
      ...(props.recordDates && !props.compact
        ? [
            {
              key: 'created_at',
              label: $t('Sukurta'),
              class: 'w-36',
              sortField: 'created_at',
              defaultHidden: true,
            },
            {
              key: 'updated_at',
              label: $t('Atnaujinta'),
              class: 'w-36',
              sortField: 'updated_at',
              defaultHidden: true,
            },
          ]
        : []),
      ...(props.trash?.active
        ? [
            {
              key: DELETED_AT_COLUMN,
              label: $t('Ištrinta'),
              class: 'w-36',
              sortField: 'deleted_at',
              pinned: true,
            },
          ]
        : []),
    ],
);

const isRecordDate = (key: string): key is RecordDateColumn =>
  (RECORD_DATE_COLUMNS as readonly string[]).includes(key);

function recordDate(item: T, key: RecordDateColumn): string {
  return formatRecordDate((item as Partial<Record<RecordDateColumn, number | string | null>>)[key]);
}

function deletedOn(item: T): string | null {
  const deletedAt = (item as { deleted_at?: string | null }).deleted_at;

  return props.trash?.active && deletedAt ? formatRecordDate(deletedAt) : null;
}

const root = ref<HTMLElement | null>(null);
const isAtLeastMd = useAtLeast('md');

const { view, availableViews, setView, filtersOpen } = useCollectionView({
  collection: props.collection,
  defaultView: props.defaultView,
  views: props.availableViews,
  hasPreview: Boolean(slots.preview),
  compact: props.compact,
});

const { onUserViewChange } = useListUsage({
  collection: () => props.collection,
  view,
  disabled: () => Boolean(props.trash?.active),
});

function changeView(next: CollectionViewMode): void {
  onUserViewChange(() => setView(next));
}

// --- Selection (TanStack row selection, keyed by itemKey) ------------------------------------

/** Selected item keys; bind `v-model:selection` when the page must clear it itself (after a bulk decision). */
const selection = defineModel<string[]>('selection', { default: () => [] });

const selectedItems = computed<T[]>(() => {
  const keys = new Set(selection.value);

  return [...(props.pinnedItems ?? []), ...props.source.items.value].filter((item) =>
    keys.has(props.itemKey(item)),
  );
});

// In the trash every collection offers the same bulk actions, whatever it selects rows for elsewhere.
const trashActions = useTrashBulkActions({
  resource: () => (props.trash?.active ? props.trash.resource : undefined),
  visibleIds: () => props.source.items.value.map(props.itemKey),
  selection,
  refresh: () => props.source.refresh(),
});
const rowsSelectable = computed(() => props.trash?.active || props.selectable);
const selectionPending = (item: T) =>
  props.trash?.active
    ? trashActions.isSelectionPending(props.itemKey(item))
    : (props.isSelectionPending?.(item) ?? false);
const canSelectRow = (item: T) =>
  props.trash?.active
    ? trashActions.canSelect(props.itemKey(item))
    : (props.canSelect?.(item) ?? true);

// A selection made against one result set must not silently act on a different one.
watch(
  () => [props.source.query.value, props.source.filters.value, props.selectable] as const,
  () => {
    selection.value = [];
  },
);

function toggleTrash(): void {
  const url = new URL(window.location.href);
  const next = new URL(url.pathname, url.origin);

  for (const param of props.keepParams ?? []) {
    const value = url.searchParams.get(param);
    if (value !== null) {
      next.searchParams.set(param, value);
    }
  }

  if (!props.trash?.active) {
    next.searchParams.set('showDeleted', 'true');
  }

  router.visit(next.toString());
}

/** Below md the Filtrai button opens the sheet instead of the inline row. */
const { sheetOpen, toggleFilters } = useCollectionControls(isAtLeastMd, filtersOpen, () => {
  props.source.loadFacets?.();
});

const isFiltered = computed(
  () => props.source.query.value.trim() !== '' || props.source.activeFilterCount.value > 0,
);

const activeChips = computed<CollectionChip[]>(() => [
  ...(props.trash?.active ? [{ id: '__trash', label: $t('trash.title') }] : []),
  ...props.source.chips.value,
]);

function removeChip(id: string): void {
  if (id === '__trash') {
    toggleTrash();
  } else {
    props.source.clearChip(id);
  }
}

function clearFilters(): void {
  if (props.trash?.active) {
    toggleTrash();
  } else {
    props.source.clearFilters();
  }
}

function clearAll(): void {
  if (props.trash?.active) {
    toggleTrash();
    return;
  }

  props.source.clearFilters();
  props.source.search('', true);
}

// --- The open preview lives in the URL (`?item=`, U1) ---------------------------------------

const selectedKey = ref<string | null>(new URLSearchParams(window.location.search).get('item'));

function select(key: string | null): void {
  // An emptied list keeps `?item=`: the source refills it (first load, a new search).
  if (key === null) {
    return;
  }
  selectedKey.value = key;

  const url = new URL(window.location.href);
  url.searchParams.set('item', key);
  window.history.replaceState(window.history.state, '', url.toString());
}

const rowOf = (key: string) =>
  [...(root.value?.querySelectorAll('[data-collection-key]') ?? [])].find(
    (row) => row.getAttribute('data-collection-key') === key,
  ) ?? null;

// The preview pane is never empty while there is something to show; ↑/↓ walk it, Enter opens.
useListDetailSelection({
  items: () => props.source.items.value,
  itemKey: props.itemKey,
  selectedKey,
  select,
  enabled: () => view.value === 'preview',
  root,
  rowSelector: '[data-collection-open]',
  detailSelector: '[data-slot="collection-preview"]',
  onEnter: (item) => {
    const href = rowOf(props.itemKey(item))
      ?.querySelector('a[data-collection-open]')
      ?.getAttribute('href');
    if (href) {
      router.visit(href);
    }
  },
  onNavigate: (key) => rowOf(key)?.scrollIntoView?.({ block: 'nearest' }),
});

// --- Back navigation lands where the user left (O3) -----------------------------------------

const scrollKey = () =>
  `admin-collection-scroll:${window.location.pathname}${window.location.search}`;
const scroller = () => root.value?.closest('main') ?? null;

function rememberScroll(): void {
  const element = scroller();
  if (element) {
    sessionStorage.setItem(scrollKey(), String(element.scrollTop));
  }
}

const stopBefore = router.on('before', rememberScroll);
onBeforeUnmount(() => {
  rememberScroll();
  stopBefore();
});

// Rows arrive after mount, so the saved position can only be applied once they are there.
let restored = false;
watch(
  () => props.source.hasSearched.value,
  async (searched) => {
    if (!searched || restored) {
      return;
    }
    restored = true;

    const saved = Number(sessionStorage.getItem(scrollKey()));
    if (saved > 0) {
      await nextTick();
      scroller()?.scrollTo({ top: saved });
    }
  },
  { immediate: true },
);
</script>
