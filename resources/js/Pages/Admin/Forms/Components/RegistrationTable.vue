<template>
  <div class="space-y-4">
    <div class="flex gap-2">
      <SearchField
        v-model="search"
        data-admin-collection-search
        :placeholder="$t('common.search_placeholder')"
        class="w-full max-w-sm"
      />
      <DataTableFilter
        v-for="field in choiceFields"
        :key="field.id"
        :value="enumFilters[field.id] ?? []"
        :options="field.choices"
        @update:value="enumFilters[field.id] = $event"
      >
        {{ field.label }}
      </DataTableFilter>
    </div>

    <div class="relative flex flex-col overflow-hidden rounded-lg border border-border" data-slot="data-table">
      <div :class="['pointer-events-none absolute inset-0', PANEL_GROUND_CLASS]" aria-hidden="true" />
      <div ref="tableScrollRef" class="relative w-full overflow-auto max-h-[50vh] md:max-h-[calc(100vh-360px)]">
        <Table class="w-full table-fixed isolate">
          <TableHeader>
            <TableRow v-for="headerGroup in table.getHeaderGroups()" :key="headerGroup.id">
              <TableHead
                v-for="header in headerGroup.headers"
                :key="header.id"
                class="sticky top-0 z-10 border-b border-border bg-secondary/80 backdrop-blur-xs"
                :class="{
                  'cursor-pointer select-none hover:bg-secondary transition-colors': header.column.getCanSort(),
                }"
                :style="{ width: columnWidth(header.column.columnDef) }"
                :aria-sort="header.column.getIsSorted() ? (header.column.getIsSorted() === 'asc' ? 'ascending' : 'descending') : undefined"
                @click="header.column.getCanSort() ? header.column.getToggleSortingHandler()?.($event) : undefined"
              >
                <div class="flex items-center justify-between">
                  <button
                    v-if="header.column.getCanSort()"
                    type="button"
                    :class="[
                      '-mx-1 inline-flex w-full items-center justify-between gap-1 px-1',
                      'uppercase tracking-[inherit] hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring',
                    ]"
                    @click.stop="header.column.getToggleSortingHandler()?.($event)"
                  >
                    <span class="truncate">
                      <FlexRender v-if="!header.isPlaceholder" :header />
                    </span>
                    <span class="inline-flex shrink-0 items-center ml-1.5">
                      <ArrowUp v-if="header.column.getIsSorted() === 'asc'" class="size-3.5 text-brand" aria-hidden="true" />
                      <ArrowDown v-else-if="header.column.getIsSorted() === 'desc'" class="size-3.5 text-brand" aria-hidden="true" />
                      <ArrowUpDown v-else class="size-3.5 opacity-50" aria-hidden="true" />
                    </span>
                  </button>
                  <div v-else class="truncate">
                    <FlexRender v-if="!header.isPlaceholder" :header />
                  </div>
                </div>
              </TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <template v-if="table.getRowModel().rows?.length">
              <TableRow
                v-for="row in table.getRowModel().rows"
                :key="row.id"
                class="border-b border-border/60 transition-colors last:border-b-0 hover:bg-secondary/40"
              >
                <TableCell
                  v-for="cell in row.getAllCells()"
                  :key="cell.id"
                  class="min-w-0"
                  :style="{ width: columnWidth(cell.column.columnDef) }"
                >
                  <FlexRender :cell />
                </TableCell>
              </TableRow>
            </template>
            <template v-else>
              <TableRow>
                <TableCell :colspan="table.getAllColumns().length" class="h-24 text-center">
                  <slot name="empty" />
                </TableCell>
              </TableRow>
            </template>
          </TableBody>
        </Table>
      </div>

      <div v-if="table.getPageCount() > 1" class="relative flex flex-wrap items-center justify-between gap-3 border-t border-border bg-(--inset) px-4 py-2.5">
        <div class="text-xs text-muted-foreground shrink-0 tabular-nums">
          {{ pagination.pageIndex * pagination.pageSize + 1 }}
          –
          {{ Math.min((pagination.pageIndex + 1) * pagination.pageSize, table.getRowCount()) }}
          / {{ table.getRowCount() }}
        </div>
        <Pagination
          :items-per-page="pagination.pageSize"
          :total="table.getRowCount()"
          :page="pagination.pageIndex + 1"
          class="min-w-0"
          @update:page="table.setPageIndex($event - 1)"
        >
          <PaginationContent class="gap-1">
            <PaginationFirst size="icon-sm">
              <ChevronsLeft class="size-4" />
              <span class="sr-only">{{ $t('tables.first_page') }}</span>
            </PaginationFirst>
            <PaginationPrevious size="icon-sm">
              <ChevronLeft class="size-4" />
              <span class="sr-only">{{ $t('tables.previous_page') }}</span>
            </PaginationPrevious>

            <div class="flex items-center text-xs font-bold px-2 tabular-nums">
              {{ pagination.pageIndex + 1 }} / {{ table.getPageCount() }}
            </div>

            <PaginationNext size="icon-sm">
              <ChevronRight class="size-4" />
              <span class="sr-only">{{ $t('tables.next_page') }}</span>
            </PaginationNext>
            <PaginationLast size="icon-sm">
              <ChevronsRight class="size-4" />
              <span class="sr-only">{{ $t('tables.last_page') }}</span>
            </PaginationLast>
          </PaginationContent>
        </Pagination>
      </div>
    </div>

    <Dialog v-model:open="showModal">
      <DialogContent class="max-h-[85vh] w-full max-w-4xl overflow-y-auto">
        <DialogHeader>
          <DialogTitle>{{ $t('forms.registrations.details') }}</DialogTitle>
          <DialogDescription>
            {{ $t('forms.registrations.details_hint') }}
          </DialogDescription>
        </DialogHeader>

        <div v-if="selectedRegistration" class="space-y-4 pt-2">
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div
              v-for="field in displayFields"
              :key="field.key"
              class="border border-border u-inset p-3"
            >
              <div class="text-xs font-medium uppercase tracking-wider text-muted-foreground">
                {{ field.title }}
              </div>
              <div class="mt-1 text-sm font-medium text-foreground break-words">
                {{ formatFieldValue(field.key, selectedRegistration[field.key]) }}
              </div>
            </div>
          </div>
        </div>
        <DialogFooter v-if="canDelete">
          <Button variant="outline" voice="sentence" class="text-destructive hover:text-destructive" data-testid="delete-registration" @click="showDelete = true">
            <Trash2 class="size-4" aria-hidden="true" />
            {{ $t('common.delete') }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
    <ConfirmDialog
      v-model:open="showDelete"
      v-bind="deleteDialog(`#${selectedRegistration?.id ?? ''}`, { irreversible: true })"
      @confirm="deleteRegistration"
    />
  </div>
</template>

<script setup lang="tsx">
import { router, usePage } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight, Eye, Trash2 } from '@lucide/vue';
import {
  createFilteredRowModel,
  createPaginatedRowModel,
  createSortedRowModel,
  columnFilteringFeature,
  filterFn_includesString,
  FlexRender,
  globalFilteringFeature,
  rowPaginationFeature,
  rowSortingFeature,
  tableFeatures,
  useTable,
  type ColumnDef,
  type PaginationState,
  type SortingState,
  type Updater,
} from '@tanstack/vue-table';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, watch, type Ref } from 'vue';

import { ConfirmDialog } from '@/Components/Patterns';
import { PANEL_GROUND_CLASS } from '@/Components/Patterns/panel';
import SearchField from '@/Components/Shared/SearchField.vue';
import { Button } from '@/Components/ui/button';
import { DateCell, TruncatedText } from '@/Components/ui/data-table/cells';
import DataTableFilter, { type FilterValue } from '@/Components/ui/data-table/DataTableFilter.vue';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import {
  Pagination,
  PaginationContent,
  PaginationFirst,
  PaginationLast,
  PaginationNext,
  PaginationPrevious,
} from '@/Components/ui/pagination';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { preferredScrollBehavior } from '@/Composables/useAccessibilityPreferences';
import { formatDateTime, parseDate } from '@/Utils/dateTime';
import { deleteDialog } from '@/Utils/deleteDialog';

const features = tableFeatures({
  rowSortingFeature,
  sortedRowModel: createSortedRowModel(),
  columnFilteringFeature,
  filteredRowModel: createFilteredRowModel(),
  globalFilteringFeature,
  filterFns: { includesString: filterFn_includesString },
  rowPaginationFeature,
  paginatedRowModel: createPaginatedRowModel(),
});

type RegistrationRow = Record<string, unknown>;
type RegistrationColumn = ColumnDef<typeof features, RegistrationRow, unknown> & { size?: number };

interface FieldOption {
  value: string | number;
  label: string;
}

const props = defineProps<{
  form: App.Entities.Form;
  registrations: App.Entities.Registration[];
  institutions: { id: string; name: string }[];
  canDelete?: boolean;
}>();

const search = ref('');
const sorting = ref<SortingState>([]);
const pagination = ref<PaginationState>({ pageIndex: 0, pageSize: 15 });
const enumFilters = ref<Record<string, FilterValue[]>>({});
const showModal = ref(false);
const selectedRegistration = ref<RegistrationRow | null>(null);
const showDelete = ref(false);
const tableScrollRef = ref<HTMLDivElement>();

const formFields = computed(() => props.form.form_fields ?? []);

const localized = (label: unknown): string => String(
  (label && typeof label === 'object' ? (label as Record<string, string>)[usePage().props.app.locale] : label) ?? '',
);

const choicesOf = (field: App.Entities.FormField): FieldOption[] => {
  if (!['enum', 'select'].includes(field.type)) return [];

  if (field.option_source === 'tenant') {
    return (usePage().props.tenants ?? []).map(tenant => ({ value: tenant.id, label: tenant.shortname }));
  }

  if (field.option_source === 'institution') {
    return props.institutions.map(({ id, name }) => ({ value: id, label: name }));
  }

  return Array.isArray(field.options)
    ? (field.options as { value: string | number; label?: unknown }[]).map(({ value, label }) => ({ value, label: localized(label) }))
    : [];
};

const choiceFields = computed(() => formFields.value
  .map(field => ({ id: String(field.id), label: localized(field.label), choices: choicesOf(field) }))
  .filter(({ choices }) => choices.length > 0));

/** `response` is a JSON object, although its generated type says array. */
const answerOf = (response: unknown): unknown => (response as { value?: unknown } | null)?.value;

const tableData = computed(() => props.registrations
  .map((registration): RegistrationRow => ({
    ...registration,
    ...Object.fromEntries((registration.field_responses ?? [])
      .map(({ form_field_id, response }) => [String(form_field_id), answerOf(response) ?? ''])),
  }))
  .filter(row => Object.entries(enumFilters.value)
    .every(([fieldId, selected]) => !selected.length || selected.includes(row[fieldId] as FilterValue))));

const formatFieldValue = (key: string, value: unknown): string => {
  if (value === null || value === undefined || value === '') return '—';
  if (key === 'created_at') return formatDateTime(value as string) || String(value);

  const field = formFields.value.find(({ id }) => String(id) === key);
  if (field?.type === 'boolean') return value ? $t('common.yes') : $t('common.no');
  if (!field || !['enum', 'select'].includes(field.type)) return String(value);

  const choice = choicesOf(field).find(option => String(option.value) === String(value));
  switch (field.option_source) {
    case 'tenant': return choice ? `${choice.label} (ID: ${String(value)})` : `ID: ${String(value)}`;
    case 'institution': return choice?.label ?? `ID: ${String(value)}`;
    default: return choice ? `${choice.label} (${String(value)})` : String(value);
  }
};

const registrationColumns = computed<RegistrationColumn[]>(() => {
  const columns: RegistrationColumn[] = [
    {
      id: 'actions',
      header: () => <span class="sr-only">{$t('common.actions')}</span>,
      cell: ({ row }) => (
        <div class="flex justify-center">
          <Button
            variant="ghost"
            size="sm"
            {...{
              'aria-label': $t('forms.registrations.details'),
              'onClick': () => {
                selectedRegistration.value = row.original;
                showModal.value = true;
              },
            }}
          >
            <Eye class="h-4 w-4" />
          </Button>
        </div>
      ),
      size: 50,
      enableSorting: false,
    },
    {
      accessorKey: 'created_at',
      header: () => $t('Sukūrimo laikas'),
      cell: ({ row }) => {
        const date = parseDate(row.original.created_at as string);
        return date
          ? <DateCell date={date} mode="absolute" format={{ year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' }} />
          : <TruncatedText text={null} />;
      },
      size: 160,
    },
    {
      accessorKey: 'id',
      header: () => 'ID',
      cell: ({ row }) => <TruncatedText text={String(row.original.id)} />,
      size: 60,
    },
    ...formFields.value.map((field): RegistrationColumn => {
      const label = localized(field.label);

      return {
        accessorKey: String(field.id),
        id: String(field.id),
        size: field.type === 'enum' ? 180 : 130,
        enableSorting: true,
        header: () => (
          <TooltipProvider>
            <Tooltip>
              <TooltipTrigger asChild>
                <span class="truncate">{label}</span>
              </TooltipTrigger>
              <TooltipContent side="top" align="start">
                <p class="max-w-xs">{label}</p>
              </TooltipContent>
            </Tooltip>
          </TooltipProvider>
        ),
        cell: ({ row }) => {
          const value = row.getValue(String(field.id));
          const formattedValue = formatFieldValue(String(field.id), value);

          if (formattedValue.length > 20) {
            return (
              <TooltipProvider>
                <Tooltip>
                  <TooltipTrigger asChild>
                    <div class="max-w-[150px] truncate cursor-help">
                      {formattedValue}
                    </div>
                  </TooltipTrigger>
                  <TooltipContent side="top" align="start">
                    <p class="max-w-xs">{formattedValue}</p>
                  </TooltipContent>
                </Tooltip>
              </TooltipProvider>
            );
          }

          return formattedValue;
        },
      };
    }),
  ];

  return columns;
});

function deleteRegistration() {
  router.delete(route('forms.registrations.destroy', { form: props.form.id, registration: String(selectedRegistration.value?.id) }), {
    only: ['registrationPanel', 'flash'],
    preserveScroll: true,
    onSuccess: () => {
      showDelete.value = false;
      showModal.value = false;
    },
  });
}

const displayFields = computed(() => [
  { key: 'id', title: 'ID' },
  ...formFields.value.map(field => ({ key: String(field.id), title: localized(field.label) })),
  { key: 'created_at', title: $t('Sukūrimo laikas') },
]);

const columnWidth = (column: object): string =>
  'size' in column && typeof column.size === 'number' && column.size ? `${column.size}px` : 'auto';

function applyTo<T>(state: Ref<T>) {
  return (updater: Updater<T>) => {
    state.value = typeof updater === 'function' ? (updater as (old: T) => T)(state.value) : updater;
  };
}

const table = useTable<typeof features, RegistrationRow>({
  features,
  get data() { return tableData.value; },
  get columns() { return registrationColumns.value; },
  globalFilterFn: 'includesString',
  state: {
    get sorting() { return sorting.value; },
    get globalFilter() { return search.value; },
    get pagination() { return pagination.value; },
  },
  onSortingChange: applyTo(sorting),
  onPaginationChange: applyTo(pagination),
});

watch(() => pagination.value.pageIndex, () => {
  void nextTick(() => tableScrollRef.value?.scrollTo({ top: 0, behavior: preferredScrollBehavior() }));
});
</script>
