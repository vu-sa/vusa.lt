import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick, ref } from 'vue';

import type { CollectionColumn } from '@/Components/Collection/types';

import { ACTIONS_COLUMN_ID, SELECT_COLUMN_ID, useCollectionTable } from '../useCollectionTable';

interface Row {
  id: string;
  title: string;
  locked?: boolean;
}

const columns: CollectionColumn[] = [
  { key: 'title', label: 'Pavadinimas', sortField: 'title' },
  { key: 'date', label: 'data', sortField: 'created_at' },
  { key: 'status', label: 'Būsena', pinned: true },
];

function makeTable(
  options: {
    selectable?: boolean;
    sortBy?: string;
    rows?: Row[];
    columns?: CollectionColumn[];
  } = {},
) {
  const selection = ref<string[]>([]);
  const setSortBy = vi.fn();
  const items = ref<Row[]>(
    options.rows ?? [
      { id: 'a', title: 'A' },
      { id: 'b', title: 'B', locked: true },
    ],
  );

  const result = useCollectionTable<Row>({
    collection: 'test-rows',
    items,
    itemKey: (row) => row.id,
    columns: ref(options.columns ?? columns),
    selectable: ref(options.selectable ?? false),
    hasRowActions: ref(true),
    actionsLabel: 'Veiksmai',
    canSelect: (row) => !row.locked,
    selection,
    sortBy: ref(options.sortBy ?? 'title:asc'),
    // `created_at` has only one direction, so its header is not a toggle.
    sortOptions: ref([
      { value: 'title:asc', label: 'A–Z' },
      { value: 'title:desc', label: 'Z–A' },
      { value: 'created_at:desc', label: 'Naujausi' },
    ]),
    setSortBy,
  });

  return { ...result, selection, setSortBy };
}

describe('useCollectionTable', () => {
  it('appends the built-in actions column last and keeps it out of visibility controls', () => {
    const { table, hideableColumns } = makeTable({ selectable: true });
    expect(table.getAllLeafColumns().at(-1)?.id).toBe(ACTIONS_COLUMN_ID);
    expect(table.getColumn(ACTIONS_COLUMN_ID)?.getCanHide()).toBe(false);
    expect(hideableColumns.value.map((column) => column.key)).not.toContain(ACTIONS_COLUMN_ID);
    table.getColumn(ACTIONS_COLUMN_ID)?.toggleVisibility(false);
    expect(table.getVisibleLeafColumns().at(-1)?.id).toBe(ACTIONS_COLUMN_ID);
  });

  beforeEach(() => localStorage.clear());

  it('starts every header with a capital, however its label is written', () => {
    expect(makeTable().table.getColumn('date')?.columnDef.header).toBe('Data');
  });

  it('makes a header sortable only when the source offers both directions', () => {
    const { table } = makeTable();

    expect(table.getColumn('title')?.getCanSort()).toBe(true);
    expect(table.getColumn('date')?.getCanSort()).toBe(false);
    expect(table.getColumn('title')?.getIsSorted()).toBe('asc');
  });

  it('hands a header sort to the source instead of sorting rows itself', () => {
    const { table, setSortBy } = makeTable();

    table.getColumn('title')?.toggleSorting(true);

    expect(setSortBy).toHaveBeenCalledWith('title:desc');
    expect(table.getRowModel().rows.map((row) => row.id)).toEqual(['a', 'b']);
  });

  it('adds a selection column and skips rows that may not be selected', () => {
    const { table, selection } = makeTable({ selectable: true });

    expect(table.getAllLeafColumns()[0].id).toBe(SELECT_COLUMN_ID);

    table.toggleAllRowsSelected(true);

    expect(selection.value).toEqual(['a']);
    expect(table.getRow('b').getCanSelect()).toBe(false);
  });

  it('keeps the first and pinned columns out of the column menu and remembers hidden ones', async () => {
    const { table, hideableColumns } = makeTable();

    expect(hideableColumns.value.map((column) => column.key)).toEqual(['date']);

    table.getColumn('date')?.toggleVisibility(false);
    await nextTick();

    expect(JSON.parse(localStorage.getItem('admin-collection-columns:test-rows') ?? '{}')).toEqual({
      date: false,
    });
  });

  it('remembers when a column hidden by default is shown', async () => {
    const options = {
      columns: [...columns, { key: 'types', label: 'Tipai', defaultHidden: true }],
    };
    const { table } = makeTable(options);
    expect(table.getVisibleLeafColumns().map((column) => column.id)).not.toContain('types');

    table.getColumn('types')!.toggleVisibility(true);
    await nextTick();

    const key = 'admin-collection-columns:test-rows';
    expect(JSON.parse(localStorage.getItem(key) ?? '{}')).toMatchObject({ types: true });
    const reopened = makeTable(options);
    expect(
      reopened.table.getHeaderGroups().flatMap((group) => group.headers.map((header) => header.id)),
    ).toContain('types');
  });

  it('restores valid column widths, clamps them, and keeps them separate from visibility', async () => {
    const key = 'admin-collection-widths:test-rows';
    localStorage.setItem(
      key,
      JSON.stringify({ title: 280, date: 5, stale: 240, [ACTIONS_COLUMN_ID]: 300 }),
    );
    const { table, columnWidths } = makeTable({ selectable: true });
    expect(columnWidths.value).toEqual({ title: 280, date: 64 });

    table.setColumnSizing((current) => ({ ...current, date: 180, [SELECT_COLUMN_ID]: 100 }));
    await nextTick();
    expect(JSON.parse(localStorage.getItem(key) ?? '{}')).toEqual({ title: 280, date: 180 });

    table.getColumn('title')?.resetSize();
    await nextTick();
    expect(JSON.parse(localStorage.getItem(key) ?? '{}')).toEqual({ date: 180 });

    table.resetColumnSizing(true);
    await nextTick();
    expect(JSON.parse(localStorage.getItem(key) ?? '{}')).toEqual({});
    expect(JSON.parse(localStorage.getItem('admin-collection-columns:test-rows') ?? '{}')).toEqual(
      {},
    );
  });

  describe('shift-click range selection', () => {
    const rows: Row[] = ['a', 'b', 'c', 'd', 'e'].map((id) => ({
      id,
      title: id.toUpperCase(),
      locked: id === 'c',
    }));

    it('selects every selectable row between the anchor and the clicked row, in either direction', () => {
      const { toggleRow, selection } = makeTable({ selectable: true, rows });

      toggleRow('e', true);
      toggleRow('b', true, { range: true });

      expect([...selection.value].sort()).toEqual(['b', 'd', 'e']);
    });

    it('clears the range when the clicked row is being unticked', () => {
      const { table, toggleRow, selection } = makeTable({ selectable: true, rows });
      table.toggleAllRowsSelected(true);

      toggleRow('a', false);
      toggleRow('d', false, { range: true });

      expect(selection.value).toEqual(['e']);
    });

    it('toggles only the clicked row when there is no anchor yet', () => {
      const { toggleRow, selection } = makeTable({ selectable: true, rows });

      toggleRow('d', true, { range: true });

      expect(selection.value).toEqual(['d']);
    });
  });
});
