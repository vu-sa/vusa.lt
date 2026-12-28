<template>
  <div class="relative max-w-full min-w-0" data-slot="collection-results">
    <!-- Overlaid, not in flow: inserting it on every sort or search pushed the table down and back. -->
    <TopProgressBar
      v-if="refreshing"
      class="absolute inset-x-0 top-0"
      :label="$t('Kraunami duomenys')"
    />

    <div
      class="mb-3 flex items-center justify-between gap-2 sm:flex-wrap sm:gap-3"
      data-slot="collection-results-toolbar"
    >
      <div class="flex min-h-9 min-w-0 items-center gap-3 sm:gap-4">
        <p v-if="hasSearched && !error" class="text-xs text-muted-foreground" aria-live="polite">
          {{ $t('Rasta') }}
          <span class="font-semibold text-foreground tabular-nums">{{ total }}</span>
        </p>
        <label
          v-if="selectable && view !== 'table' && allItems.length > 0"
          class="inline-flex items-center gap-3 text-xs font-medium text-muted-foreground"
        >
          <Checkbox
            :disabled="!hasSelectableRows"
            :model-value="allSelectedState"
            :aria-label="$t('Pažymėti visus rodomus')"
            @update:model-value="(value) => table.toggleAllRowsSelected(value === true)"
          />
          <span class="max-sm:sr-only">{{ $t('Pažymėti visus rodomus') }}</span>
        </label>
      </div>

      <div class="flex shrink-0 items-center gap-2 sm:flex-wrap">
        <CollectionSortSelect
          :model-value="sortBy"
          :options="sortOptions"
          @update:model-value="emit('sort', $event)"
        />

        <DropdownMenu
          v-if="view === 'table' && (hideableColumns.length > 0 || (tableFixed && hasCustomWidths))"
        >
          <DropdownMenuTrigger as-child>
            <button type="button" :class="controlVariants({ size: 'sm', voice: 'sentence' })">
              <Columns3 class="size-4" aria-hidden="true" />
              {{ $t('Stulpeliai') }}
            </button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" class="w-56">
            <DropdownMenuCheckboxItem
              v-for="column in hideableColumns"
              :key="column.key"
              :model-value="table.getColumn(column.key)?.getIsVisible() ?? true"
              @update:model-value="
                (value) => table.getColumn(column.key)?.toggleVisibility(value === true)
              "
              @select.prevent
            >
              {{ capitalize(column.label) }}
            </DropdownMenuCheckboxItem>
            <DropdownMenuSeparator v-if="tableFixed && hasCustomWidths && hideableColumns.length" />
            <DropdownMenuItem
              v-if="tableFixed && hasCustomWidths"
              @select="table.resetColumnSizing(true)"
            >
              {{ $t('common.reset_column_widths') }}
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>
    </div>

    <RecordAlert v-if="error" tone="danger" role="alert">
      {{ error }}
      <template #actions>
        <Button variant="outline" size="sm" @click="emit('retry')">
          {{ $t('common.try_again') }}
        </Button>
      </template>
    </RecordAlert>

    <CollectionSkeleton
      v-else-if="isInitialLoad"
      :view-mode="view === 'table' ? 'table' : 'rows'"
      :selectable
      :rows="8"
      :class="view === 'preview' ? 'xl:max-w-[26rem]' : undefined"
    />

    <template v-else-if="items.length === 0 && pinnedList.length === 0">
      <EmptyState v-if="isFiltered" mode="no-results" @clear="emit('clear')" />
      <slot v-else name="empty">
        <EmptyState mode="empty" :title="$t('Nieko dar nėra')" />
      </slot>
    </template>

    <div
      v-else
      :class="
        view === 'preview'
          ? 'grid max-w-full min-w-0 gap-6 xl:grid-cols-[minmax(0,26rem)_minmax(0,1fr)]'
          : ''
      "
    >
      <div class="min-w-0">
        <TableFrame v-if="view === 'table'" ref="tableFrame" data-slot="collection-table">
          <Table
            :class="tableFixed ? 'table-fixed' : undefined"
            :style="tableFixed ? tableStyle : undefined"
          >
            <TableHeader>
              <TableRow v-for="headerGroup in table.getHeaderGroups()" :key="headerGroup.id">
                <TableHead
                  v-for="header in headerGroup.headers"
                  :key="header.id"
                  :class="[
                    header.id === SELECT_COLUMN_ID ? 'w-12' : columnOf(header.id)?.class,
                    header.id === ACTIONS_COLUMN_ID
                      ? [headClass(), !tableFixed && 'w-px']
                      : 'whitespace-nowrap',
                    tableFixed && columnOf(header.id) && 'group/resize relative',
                  ]"
                  :style="headerStyle(header.id)"
                  :aria-sort="ariaSort(header.column.getIsSorted())"
                  :aria-labelledby="
                    tableFixed && columnOf(header.id) ? headerLabelId(header.id) : undefined
                  "
                >
                  <template v-if="header.id === SELECT_COLUMN_ID">
                    <div class="flex items-center">
                      <Checkbox
                        :disabled="!hasSelectableRows"
                        :model-value="allSelectedState"
                        :aria-label="$t('Pažymėti visus rodomus')"
                        @update:model-value="(value) => table.toggleAllRowsSelected(value === true)"
                      />
                    </div>
                  </template>
                  <button
                    v-else-if="header.column.getCanSort()"
                    type="button"
                    class="-mx-1 inline-flex items-center gap-1.5 px-1 hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring"
                    :class="
                      tableFixed && columnWidths[header.id] !== undefined
                        ? 'max-w-full [&>svg]:shrink-0'
                        : undefined
                    "
                    @click="header.column.toggleSorting(header.column.getIsSorted() === 'asc')"
                  >
                    <span
                      :id="headerLabelId(header.id)"
                      :class="
                        tableFixed && columnWidths[header.id] !== undefined ? 'truncate' : undefined
                      "
                      >{{ header.column.columnDef.header }}</span
                    >
                    <ArrowUp
                      v-if="header.column.getIsSorted() === 'asc'"
                      class="size-3.5 text-brand"
                      aria-hidden="true"
                    />
                    <ArrowDown
                      v-else-if="header.column.getIsSorted() === 'desc'"
                      class="size-3.5 text-brand"
                      aria-hidden="true"
                    />
                    <ArrowUpDown v-else class="size-3.5 opacity-50" aria-hidden="true" />
                  </button>
                  <span
                    v-else
                    :id="headerLabelId(header.id)"
                    :class="
                      tableFixed && columnWidths[header.id] !== undefined
                        ? 'block truncate'
                        : undefined
                    "
                  >
                    {{ header.column.columnDef.header }}
                  </span>
                  <!-- eslint-disable-next-line vuejs-accessibility/no-static-element-interactions -- a focusable separator is a widget -->
                  <div
                    v-if="tableFixed && columnOf(header.id)"
                    class="group/handle absolute inset-y-0 right-0 z-1 flex w-3 cursor-col-resize touch-none justify-center outline-none select-none pointer-coarse:w-6"
                    role="separator"
                    tabindex="0"
                    aria-orientation="vertical"
                    :aria-labelledby="headerLabelId(header.id)"
                    :aria-valuemin="MIN_COLUMN_WIDTH"
                    :aria-valuemax="
                      Math.max(4096, focusedWidth?.width ?? 0, header.column.getSize())
                    "
                    :aria-valuenow="
                      Math.round(
                        focusedWidth?.id === header.id
                          ? focusedWidth.width
                          : header.column.getSize(),
                      )
                    "
                    @focus="focusedWidth = { id: header.id, width: renderedWidth($event) }"
                    @blur="focusedWidth = null"
                    @pointerdown.stop="startResize($event, header.id)"
                    @pointermove="moveResize"
                    @lostpointercapture="drag = null"
                    @click.stop
                    @dblclick.stop="resetWidth($event, header.id)"
                    @keydown.left.prevent.stop="resizeWithKey($event, header.id, -16)"
                    @keydown.right.prevent.stop="resizeWithKey($event, header.id, 16)"
                  >
                    <span
                      class="h-4 w-px self-center bg-border opacity-0 group-hover/resize:opacity-100 group-focus-visible/handle:bg-foreground/60 group-focus-visible/handle:opacity-100 pointer-coarse:opacity-100"
                      aria-hidden="true"
                    />
                  </div>
                </TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <TableRow
                v-for="row in table.getRowModel().rows"
                :key="row.id"
                :data-state="row.getIsSelected() ? 'selected' : undefined"
                :class="[
                  TABLE_ROW_PENDING_CLASS,
                  'group hover:bg-foreground/[0.05] data-[state=selected]:bg-foreground/[0.07]',
                  rowMuted?.(row.original) && ROW_MUTED_CLASS,
                ]"
              >
                <TableCell
                  v-for="cell in row.getVisibleCells()"
                  :key="cell.id"
                  :class="[
                    cell.column.id === SELECT_COLUMN_ID ? 'w-12' : columnOf(cell.column.id)?.class,
                    selectable &&
                      (cell.column.id === SELECT_COLUMN_ID || cell.column.id === columns[0]?.key) &&
                      'pt-5 align-top leading-6 pointer-coarse:pt-6.5',
                    cell.column.id === ACTIONS_COLUMN_ID ? cellClass() : '',
                  ]"
                >
                  <div v-if="cell.column.id === SELECT_COLUMN_ID" class="flex h-6 items-center">
                    <Checkbox
                      v-if="row.getCanSelect() || selectionPending?.(row.original)"
                      :disabled="!row.getCanSelect()"
                      :model-value="row.getIsSelected()"
                      :aria-label="$t('Pažymėti')"
                      @click.capture="rememberShift"
                      @update:model-value="
                        (value) => toggleRow(row.id, value === true, { range: shiftHeld })
                      "
                    />
                  </div>
                  <div
                    v-else-if="cell.column.id === ACTIONS_COLUMN_ID"
                    ref="actionGroups"
                    data-slot="collection-actions-group"
                    class="ml-auto flex w-max items-center justify-end gap-2"
                  >
                    <slot
                      v-if="canShowTableAction?.(row.original)"
                      name="table-action"
                      :item="row.original"
                    />
                    <CollectionRowActions
                      :actions="rowActions?.(row.original) ?? []"
                      @select="(key) => emit('rowAction', row.original, key)"
                      @navigate="(key) => emit('rowNavigate', row.original, key)"
                    />
                  </div>
                  <slot
                    v-else-if="cell.column.id !== SELECT_COLUMN_ID"
                    name="cell"
                    :item="row.original"
                    :actions="rowActions?.(row.original) ?? []"
                    :column="columnOf(cell.column.id)!"
                    :pinned="isPinned(row.original)"
                  />
                </TableCell>
              </TableRow>
            </TableBody>
          </Table>
        </TableFrame>

        <ul
          v-else-if="view === 'cards'"
          class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
          data-slot="collection-cards"
        >
          <li
            v-for="row in table.getRowModel().rows"
            :key="row.id"
            :data-collection-key="row.id"
            class="min-w-0"
          >
            <slot
              name="card"
              :item="row.original"
              :actions="rowActions?.(row.original) ?? []"
              :pinned="isPinned(row.original)"
            />
          </li>
        </ul>

        <ul v-else ref="rowsEl" :class="ROW_LIST_PANEL_CLASS" data-slot="collection-rows">
          <li
            v-for="(row, index) in table.getRowModel().rows"
            :key="row.id"
            :data-collection-key="row.id"
            :class="[
              ROW_ITEM_CLASS,
              selectable &&
                'leading-6 [&_[data-collection-row-body]]:items-start [&_[data-collection-row]]:pt-2.5',
              view === 'preview' && 'cursor-pointer',
              (view === 'preview' && selectedKey === row.id) || row.getIsSelected()
                ? 'bg-secondary'
                : '',
              rowMuted?.(row.original) && ROW_MUTED_CLASS,
            ]"
          >
            <div
              v-if="selectable"
              class="flex w-10 shrink-0 items-start pt-3.5 pl-3 sm:w-12 sm:pl-4"
            >
              <Checkbox
                v-if="row.getCanSelect() || selectionPending?.(row.original)"
                :disabled="!row.getCanSelect()"
                :model-value="row.getIsSelected()"
                :aria-label="$t('Pažymėti')"
                @click.capture="rememberShift"
                @update:model-value="
                  (value) => toggleRow(row.id, value === true, { range: shiftHeld })
                "
              />
            </div>
            <div class="min-w-0 flex-1">
              <slot
                name="row"
                :index
                :item="row.original"
                :actions="rowActions?.(row.original) ?? []"
                :view
                :selected="selectedKey === row.id"
                :pinned="isPinned(row.original)"
              />
            </div>
          </li>
        </ul>

        <CollectionLoadMore :has-more :loading="isLoadingMore" @load="emit('loadMore')" />
      </div>

      <aside
        v-if="view === 'preview'"
        :class="[
          'hidden min-w-0 xl:sticky xl:block xl:self-start xl:overflow-y-auto xl:u-panel',
          'xl:top-[calc(var(--shell-chrome-height,0px)+1rem)]',
          'xl:max-h-[calc(var(--shell-scroll-height,100svh)-var(--shell-chrome-height,0px)-2rem)]',
        ]"
        data-slot="collection-preview"
      >
        <slot
          v-if="selectedItem"
          name="preview"
          :item="selectedItem"
          :actions="rowActions?.(selectedItem) ?? []"
        />
        <p v-else class="p-6 text-sm text-muted-foreground">
          {{ $t('Pasirink įrašą, kad matytum jo peržiūrą.') }}
        </p>
      </aside>
    </div>
  </div>
</template>

<script setup lang="ts" generic="T">
import { ArrowDown, ArrowUp, ArrowUpDown, Columns3 } from '@lucide/vue';
import { useEventListener } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, toRef, watch, useId, useTemplateRef } from 'vue';

import {
  ACTIONS_COLUMN_ID,
  SELECT_COLUMN_ID,
  useCollectionTable,
} from '@/Components/Collection/useCollectionTable';
import { CollectionSkeleton, EmptyState, RecordAlert, TopProgressBar } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { controlVariants } from '@/Components/ui/control';
import {
  DropdownMenu,
  DropdownMenuCheckboxItem,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/Components/ui/table';
import type { CollectionSortOption } from '@/Composables/useCollectionSource';
import type { CollectionViewMode } from '@/Composables/useCollectionView';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { capitalize } from '@/Utils/String';

import CollectionLoadMore from './CollectionLoadMore.vue';
import CollectionRowActions from './CollectionRowActions.vue';
import CollectionSortSelect from './CollectionSortSelect.vue';
import {
  ROW_ITEM_CLASS,
  ROW_LIST_PANEL_CLASS,
  ROW_MUTED_CLASS,
  TABLE_ROW_PENDING_CLASS,
} from './rowList';
import TableFrame from './TableFrame.vue';
import { fixedColumnWidthRem, MIN_COLUMN_WIDTH, tableMinWidth } from './tableWidth';
import type { CollectionColumn } from './types';
import { useActionsColumn } from './useActionsColumn';

const props = withDefaults(
  defineProps<{
    collection: string;
    view: CollectionViewMode;
    items: readonly T[];
    /** Rows shown above the results while the index catches up with a change the user just made. */
    pinned?: readonly T[];
    itemKey: (item: T) => string;
    columns?: CollectionColumn[];
    rowActions?: (item: T) => AdminRecordAction[];
    canShowTableAction?: (item: T) => boolean;
    isLoading: boolean;
    isLoadingMore: boolean;
    hasSearched: boolean;
    hasMore: boolean;
    error: string | null;
    /** A query or filter is narrowing the list: an empty result is "no results", not "nothing yet". */
    isFiltered: boolean;
    selectedKey: string | null;
    selectable?: boolean;
    selectionPending?: (item: T) => boolean;
    canSelect?: (item: T) => boolean;
    sortBy?: string;
    sortOptions?: CollectionSortOption[];
    total: number;
    tableFixed?: boolean;
    /** Rows that recede: the record exists but no longer needs attention. */
    rowMuted?: (item: T) => boolean;
  }>(),
  {
    pinned: () => [],
    canShowTableAction: undefined,
    columns: () => [],
    canSelect: undefined,
    sortBy: '',
    sortOptions: () => [],
  },
);

const selection = defineModel<string[]>('selection', { default: () => [] });

const emit = defineEmits<{
  clear: [];
  retry: [];
  loadMore: [];
  select: [key: string];
  sort: [value: string];
  rowAction: [item: T, key: string];
  rowNavigate: [item: T, key: string];
}>();

defineSlots<{
  row: (props: {
    item: T;
    index: number;
    actions: AdminRecordAction[];
    view: CollectionViewMode;
    selected: boolean;
    pinned: boolean;
  }) => unknown;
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
}>();

const pinnedList = computed(() => {
  const present = new Set(props.items.map(props.itemKey));

  return props.pinned.filter((item) => !present.has(props.itemKey(item)));
});

const allItems = computed<readonly T[]>(() => [...pinnedList.value, ...props.items]);

const hasRowActions = computed(() =>
  allItems.value.some(
    (item) => props.canShowTableAction?.(item) || (props.rowActions?.(item).length ?? 0) > 0,
  ),
);

const { table, hideableColumns, columnWidths, toggleRow } = useCollectionTable<T>({
  collection: props.collection,
  items: allItems,
  itemKey: props.itemKey,
  columns: toRef(props, 'columns'),
  hasRowActions,
  actionsLabel: $t('common.actions'),
  selectable: toRef(props, 'selectable'),
  canSelect: (item) => props.canSelect?.(item) ?? true,
  selection,
  sortBy: toRef(props, 'sortBy'),
  sortOptions: toRef(props, 'sortOptions'),
  setSortBy: (value) => emit('sort', value),
});

const hasSelectableRows = computed(() =>
  table.getRowModel().rows.some((row) => row.getCanSelect()),
);

// The checkbox's update event carries no modifiers, so the click that precedes it records Shift.
let shiftHeld = false;
const rememberShift = (event: MouseEvent) => {
  shiftHeld = event.shiftKey;
};

const headerIdPrefix = useId();
const headerLabelId = (id: string) => `${headerIdPrefix}-${id}`;
const columnOf = (id: string) => props.columns.find((column) => column.key === id);

const allSelectedState = computed<boolean | 'indeterminate'>(() => {
  if (table.getIsAllRowsSelected()) {
    return true;
  }

  return table.getIsSomeRowsSelected() && !table.getIsAllRowsSelected() ? 'indeterminate' : false;
});

function ariaSort(sorted: false | 'asc' | 'desc'): 'ascending' | 'descending' | undefined {
  if (sorted === 'asc') {
    return 'ascending';
  }

  return sorted === 'desc' ? 'descending' : undefined;
}

const isInitialLoad = computed(() => !props.hasSearched && props.items.length === 0);
const refreshing = computed(() => props.isLoading && props.items.length > 0);
const selectedItem = computed(
  () => allItems.value.find((item) => props.itemKey(item) === props.selectedKey) ?? null,
);
const isPinned = (item: T) =>
  pinnedList.value.some((candidate) => props.itemKey(candidate) === props.itemKey(item));

const rowsEl = ref<HTMLElement | null>(null);
const tableFrame = useTemplateRef<InstanceType<typeof TableFrame>>('tableFrame');
const tableEl = computed(() => tableFrame.value?.scroller ?? null);

const { actionGroups, actionsWidth, measureScroll, headClass, cellClass } =
  useActionsColumn(tableEl);

const hasCustomWidths = computed(() => Object.keys(columnWidths.value).length > 0);
const visibleColumns = computed(() =>
  props.columns.filter((column) => table.getColumn(column.key)?.getIsVisible() ?? true),
);
/** With only fixed columns the browser would stretch every one, the checkbox and actions columns too. */
const stretchedColumn = computed(() =>
  visibleColumns.value.every(
    (column) =>
      columnWidths.value[column.key] === undefined &&
      fixedColumnWidthRem(column.class) !== undefined,
  )
    ? visibleColumns.value[0]?.key
    : undefined,
);
const tableStyle = computed(() => {
  const visible = visibleColumns.value;
  const widths = columnWidths.value;
  const minWidth = tableMinWidth(visible, {
    selectable: props.selectable,
    actionsWidth: hasRowActions.value ? actionsWidth.value : undefined,
    widths,
  });
  const allSized =
    visible.some((column) => widths[column.key] !== undefined) &&
    visible.every(
      (column) =>
        widths[column.key] !== undefined || fixedColumnWidthRem(column.class) !== undefined,
    );

  return { minWidth, width: allSized ? minWidth : undefined };
});

function headerStyle(id: string): { width: string } | undefined {
  if (!props.tableFixed) return;
  if (id === ACTIONS_COLUMN_ID) return { width: actionsWidth.value };
  if (id === stretchedColumn.value) return { width: 'auto' };
  const width = columnWidths.value[id];
  return width === undefined ? undefined : { width: `${width}px` };
}

const focusedWidth = ref<{ id: string; width: number } | null>(null);
let drag: { id: string; pointer: number; x: number; width: number } | null = null;

function renderedWidth(event: Event): number {
  return Math.max(
    MIN_COLUMN_WIDTH,
    (event.currentTarget as HTMLElement).parentElement?.getBoundingClientRect().width ?? 0,
  );
}

function resizeColumn(id: string, width: number): void {
  width = Math.max(MIN_COLUMN_WIDTH, Math.round(width));
  if (focusedWidth.value?.id === id) focusedWidth.value.width = width;
  table.setColumnSizing((current) => ({ ...current, [id]: width }));
}

/** Columns sharing the table's spare width absorb every change, so the dragged edge would trail the pointer. */
function holdFlexibleColumns(event: Event): void {
  const heads = (event.currentTarget as HTMLElement).closest('tr')?.children;
  const held = table.getVisibleLeafColumns().flatMap(({ id }, index) => {
    const config = columnOf(id);
    const isFlexible =
      id === stretchedColumn.value || fixedColumnWidthRem(config?.class) === undefined;

    return config && isFlexible && heads?.[index] && columnWidths.value[id] === undefined
      ? [{ id, head: heads[index] }]
      : [];
  });

  if (held.length > 0) {
    const widths = Object.fromEntries(
      held.map(({ id, head }) => [id, Math.round(head.getBoundingClientRect().width)]),
    );
    table.setColumnSizing((current) => ({ ...widths, ...current }));
  }
}

function startResize(event: PointerEvent, id: string): void {
  if (!event.isPrimary || event.button !== 0) return;
  const handle = event.currentTarget as HTMLElement;
  handle.setPointerCapture(event.pointerId);
  drag = { id, pointer: event.pointerId, x: event.clientX, width: renderedWidth(event) };
}

function moveResize(event: PointerEvent): void {
  if (
    !drag ||
    drag.pointer !== event.pointerId ||
    (drag.x === event.clientX && columnWidths.value[drag.id] === undefined)
  )
    return;
  holdFlexibleColumns(event);
  resizeColumn(drag.id, drag.width + event.clientX - drag.x);
}

function resizeWithKey(event: KeyboardEvent, id: string, delta: number): void {
  const width = columnWidths.value[id] ?? renderedWidth(event);
  holdFlexibleColumns(event);
  resizeColumn(id, width + delta);
}

async function resetWidth(event: MouseEvent, id: string): Promise<void> {
  const head = (event.currentTarget as HTMLElement).parentElement;
  table.getColumn(id)?.resetSize();
  await nextTick();
  if (focusedWidth.value?.id === id && head) {
    focusedWidth.value.width = head.getBoundingClientRect().width;
  }
}

watch(allItems, () => nextTick(measureScroll));

/**
 * In the preview view a row selects on click. Modified title-link clicks keep their browser
 * meaning, and secondary controls inside the row are left alone.
 * Delegated on the list so rows stay plain markup.
 */
useEventListener(
  rowsEl,
  'click',
  (event: MouseEvent) => {
    if (
      props.view !== 'preview' ||
      event.button !== 0 ||
      event.metaKey ||
      event.ctrlKey ||
      event.shiftKey
    ) {
      return;
    }

    const target = event.target as Element | null;
    const row = target?.closest('[data-collection-key]');
    if (!row) {
      return;
    }

    const opener = target?.closest('[data-collection-open]');
    if (
      !opener &&
      target?.closest('a, button, input, select, textarea, [role="button"], [role="checkbox"]')
    ) {
      return;
    }

    const key = row.getAttribute('data-collection-key');
    if (!key) {
      return;
    }

    if (opener) {
      event.preventDefault();
      event.stopPropagation();
    }
    emit('select', key);
  },
  { capture: true },
);
</script>
