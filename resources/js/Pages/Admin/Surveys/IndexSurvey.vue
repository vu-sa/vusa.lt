<template>
  <CollectionPage
    :row-actions="item => rowActions(item)"
    :source
    collection="surveys"
    :eyebrow="$t('shell.workspaces.organizacija.title')"
    :title="isDeleted ? $t('surveys.trash_title') : $t('surveys.title')"
    :lead="isDeleted ? $t('surveys.trash_lead') : $t('surveys.lead')"
    default-view="rows"
    :available-views="['rows', 'table']"
    :item-key="surveyKey"
    :trash="{ count: deletedCount ?? 0, active: isDeleted }"
    :columns
    table-fixed
    actions-width="w-44"
    table-min-width="min-w-[60rem]"
    :quick-filters
    :search-placeholder="$t('surveys.search_placeholder')"
    @row-action="(item, key) => selectRowAction(key, item)"
    @quick-filter="selectQuickFilter"
  >
    <template #actions>
      <Button v-if="canCreate && !isDeleted" as-child variant="brand" size="lg" data-testid="create-survey-button">
        <Link :href="route('surveys.create')">
          <Plus aria-hidden="true" />
          {{ $t('surveys.actions.create') }}
        </Link>
      </Button>
    </template>

    <template #row="{ item, actions: recordActions }">
      <CollectionRow
        :actions="recordActions"
        :spotlight="item === source.items.value[0]"
        class="px-3 py-3 sm:px-4"
        @select="key => selectRowAction(key, item)"
      >
        <div class="flex min-w-0 flex-1 flex-wrap items-start justify-between gap-2">
          <div class="min-w-0 flex-1">
            <CollectionPrimaryCell
              :title="item.name || $t('Be pavadinimo')"
              :href="item.can.view && !isDeleted ? route('surveys.show', item.id) : undefined"
              :sub="rowMeta(item)"
            />
          </div>
          <StatusBadge v-if="surveyStatuses[item.status]" :status="surveyStatuses[item.status]" class="shrink-0" />
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell
        v-if="column.key === 'name'"
        :title="item.name || $t('Be pavadinimo')"
        title-lines="wrap"
        :href="item.can.view && !isDeleted ? route('surveys.show', item.id) : undefined"
      />
      <StatusBadge
        v-else-if="column.key === 'status' && surveyStatuses[item.status]"
        :status="surveyStatuses[item.status]"
      />
      <span v-else-if="column.key === 'tenant'" class="truncate text-xs">
        {{ item.tenant ?? '—' }}
      </span>
      <span v-else-if="column.key === 'author'" class="truncate text-xs">
        {{ item.author ?? '—' }}
      </span>
      <span v-else-if="column.key === 'question_count'" class="tabular-nums">
        {{ item.question_count }}
      </span>
      <span v-else-if="column.key === 'created_at'" class="tabular-nums text-muted-foreground">
        {{ formatRecordDate(item.created_at) }}
      </span>
      <span v-else-if="column.key === 'deleted_at'" class="tabular-nums text-muted-foreground">
        {{ formatRecordDate(item.deleted_at) }}
      </span>
    </template>

    <template #empty>
      <EmptyState
        :mode="isFiltered ? 'no-results' : 'empty'"
        :icon="SurveyIcon"
        :title="isFiltered ? undefined : (isDeleted ? $t('surveys.empty.trash_title') : $t('surveys.empty.title'))"
        :description="isFiltered ? undefined : (isDeleted ? $t('surveys.empty.trash_description') : $t('surveys.empty.description'))"
        :action-label="canCreate && !isDeleted && !isFiltered ? $t('surveys.actions.create') : undefined"
        :action-href="canCreate && !isDeleted && !isFiltered ? route('surveys.create') : undefined"
        @clear="clearAllFilters"
      />
    </template>
  </CollectionPage>

  <CollectionConfirmAction
    :dialog="recordActions.dialog.value"
    @confirm="recordActions.confirm"
    @cancel="recordActions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { ArrowUpRight, Pencil, Plus, RotateCcw, Trash2 } from '@lucide/vue';
import { computed } from 'vue';

import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import { SurveyIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState, StatusBadge } from '@/Components/Patterns';
import type { SurveyPage, SurveyRow } from '@/Components/Surveys';
import { Button } from '@/Components/ui/button';
import { useDatabaseCollectionSource, type DatabaseFacetDefinition } from '@/Composables/useCollectionSource';
import { surveyStatuses } from '@/Constants/statusIcons';
import { formatRecordDate } from '@/Utils/dateTime';

const props = defineProps<{
  surveys: SurveyPage<SurveyRow>;
  filters?: Record<string, unknown>;
  sorting?: { id: string; desc: boolean }[];
  showDeleted?: boolean;
  deletedCount?: number;
  statusOptions: { value: string; label: string }[];
  canCreate: boolean;
}>();

const isDeleted = computed(() => Boolean(props.showDeleted));
const surveyKey = (item: SurveyRow) => String(item.id);
const tenants = computed(() => usePage().props.tenants ?? []);

const MINE = 'mine';
const userId = computed(() => String(usePage().props.auth?.user?.id ?? ''));

// Getters: the source keeps these objects, and translations may load after the page mounts.
const facets = computed<DatabaseFacetDefinition[]>(() => [
  {
    field: 'status',
    get label() { return $t('surveys.fields.status'); },
    values: props.statusOptions.map(option => ({ value: option.value, label: option.label })),
  },
  ...(userId.value
    ? [{
        field: 'created_by_id',
        get label() { return $t('surveys.facts.author'); },
        values: [{ value: userId.value, get label() { return $t('surveys.filters.mine'); } }],
      }]
    : []),
  ...(tenants.value.length > 0
    ? [{
        field: 'tenant.id',
        get label() { return $tChoice('entities.tenant.model', 1); },
        values: tenants.value.map(tenant => ({ value: String(tenant.id), get label() { return $t(tenant.shortname); } })),
      }]
    : []),
]);

const source = useDatabaseCollectionSource<SurveyRow>({
  endpoint: route('api.v1.admin.surveys.index'),
  initial: {
    items: props.surveys.data,
    total: props.surveys.meta.total,
    perPage: props.surveys.meta.per_page,
    currentPage: props.surveys.meta.current_page,
    lastPage: props.surveys.meta.last_page,
  },
  defaultSort: 'created_at:desc',
  sortOptions: () => [
    { value: 'created_at:desc', label: $t('surveys.sort.newest') },
    { value: 'created_at:asc', label: $t('Seniausios sukurtos') },
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)') },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)') },
    { value: 'status:asc', label: $t('Pagal būseną (A–Z)') },
    { value: 'status:desc', label: $t('Pagal būseną (Z–A)') },
  ],
  preserveUrlKeys: ['showDeleted'],
  facets: facets.value,
});

const selectedAuthors = computed(() => {
  const raw = source.filters.value.created_by_id;
  return Array.isArray(raw) ? raw.map(String) : raw ? [String(raw)] : [];
});

const selectedStatuses = computed(() => {
  const raw = source.filters.value.status;
  return Array.isArray(raw) ? raw.map(String) : raw ? [String(raw)] : [];
});

const quickFilters = computed<CollectionQuickFilter[]>(() => {
  if (isDeleted.value) {
    return [];
  }

  return [
    ...(userId.value
      ? [{ id: MINE, label: $t('surveys.filters.mine'), active: selectedAuthors.value.includes(userId.value) }]
      : []),
    ...props.statusOptions.map(option => ({
      id: option.value,
      label: option.label,
      active: selectedStatuses.value.includes(option.value),
    })),
  ];
});

function selectQuickFilter(id: string): void {
  if (id === MINE) {
    source.toggleFilter('created_by_id', userId.value);
    return;
  }
  source.toggleFilter('status', id);
}

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('surveys.fields.name'), sortField: 'name' },
  { key: 'status', label: $t('surveys.fields.status'), class: 'w-44', sortField: 'status' },
  { key: 'tenant', label: $t('surveys.fields.tenant'), class: 'w-32' },
  { key: 'author', label: $t('surveys.facts.author'), class: 'w-44' },
  { key: 'question_count', label: $t('surveys.facts.question_count'), class: 'w-28' },
  ...(isDeleted.value ? [{ key: 'deleted_at', label: $t('Ištrinta'), class: 'w-36' }] : []),
  { key: 'created_at', label: $t('Sukurta'), class: 'w-36', sortField: 'created_at', defaultHidden: true },
]);

const recordActions = useCollectionRecordActions({
  source,
  routePrefix: 'surveys',
});

function rowActions(item: SurveyRow): CollectionRowAction[] {
  if (isDeleted.value) {
    return [
      ...(item.can.restore
        ? [{ key: `restore:${item.id}`, label: $t('trash.restore'), icon: RotateCcw, primary: !item.can.forceDelete }]
        : []),
      ...(item.can.forceDelete
        ? [{ key: `forceDelete:${item.id}:${item.name}`, label: $t('trash.permanently_delete'), icon: Trash2, destructive: true }]
        : []),
    ];
  }

  return [
    ...(item.can.view
      ? [{ key: 'open', label: $t('Atidaryti'), icon: ArrowUpRight, role: 'open' as const, primary: true, href: route('surveys.show', item.id) }]
      : []),
    ...(item.can.update
      ? [{ key: 'edit', label: $t('Redaguoti'), icon: Pencil, role: 'edit' as const, menuOnly: true, href: route('surveys.edit', item.id) }]
      : []),
    ...(item.can.delete
      ? [{ key: `delete:${item.id}:${item.name}`, label: $t('Ištrinti'), icon: Trash2, destructive: true }]
      : []),
  ];
}

function selectRowAction(key: string, _item: SurveyRow): void {
  recordActions.select(key);
}

function rowMeta(item: SurveyRow): string {
  const parts = [
    item.tenant,
    item.author,
    `${$t('surveys.facts.question_count')}: ${item.question_count}`,
    isDeleted.value && item.deleted_at
      ? `${$t('Ištrinta')}: ${formatRecordDate(item.deleted_at)}`
      : formatRecordDate(item.created_at),
  ];

  return parts.filter(Boolean).join(' · ');
}

const isFiltered = computed(() => source.query.value.trim() !== '' || source.activeFilterCount.value > 0);

function clearAllFilters(): void {
  source.clearFilters();
  source.search('', true);
}
</script>
