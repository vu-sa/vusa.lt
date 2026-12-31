<template>
  <CollectionPage
    :create-action="
      canCreate && !isDeleted
        ? { label: entityText('new', 'survey'), href: route('surveys.create') }
        : undefined
    "
    :row-actions="(item) => rowActions(item)"
    :source
    collection="surveys"
    :eyebrow="$t('shell.workspaces.organizacija.title')"
    :title="isDeleted ? $t('surveys.trash_title') : $t('shell.sections.apklausos')"
    :lead="isDeleted ? $t('surveys.trash_lead') : $t('surveys.lead')"
    default-view="rows"
    :available-views="['rows', 'table']"
    :item-key="surveyKey"
    :trash="{ resource: 'surveys', count: deletedCount ?? 0, active: isDeleted }"
    :columns
    record-dates
    table-fixed
    :quick-filters
    :search-placeholder="entityText('search', 'survey')"
    @row-action="(item, key) => selectRowAction(key, item)"
    @quick-filter="selectQuickFilter"
  >
    <template #row="{ item, actions: itemActions }">
      <CollectionRow
        :actions="itemActions"
        class="px-3 py-3 sm:px-4"
        @select="(key) => selectRowAction(key, item)"
      >
        <div class="flex min-w-0 flex-1 flex-wrap items-start justify-between gap-2">
          <div class="min-w-0 flex-1">
            <CollectionPrimaryCell
              :title="item.name || $t('Be pavadinimo')"
              :href="item.can.view && !isDeleted ? route('surveys.show', item.id) : undefined"
              :sub="rowMeta(item)"
            />
          </div>
          <StatusBadge
            v-if="surveyStatuses[item.status]"
            :status="surveyStatuses[item.status]"
            class="shrink-0"
          />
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
    </template>

    <template #empty>
      <EmptyState
        :mode="isFiltered ? 'no-results' : 'empty'"
        :icon="isDeleted ? Trash2 : undefined"
        :title="
          isFiltered
            ? undefined
            : isDeleted
              ? entityText('empty_trash', 'survey')
              : entityText('empty', 'survey')
        "
        :description="isFiltered || isDeleted ? undefined : $t('surveys.empty.description')"
        :action-label="
          canCreate && !isDeleted && !isFiltered ? entityText('new', 'survey') : undefined
        "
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
import { usePage } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, onMounted } from 'vue';

import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import { quickFilterLabel } from '@/Components/Collection/quickFilterLabel';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState, StatusBadge } from '@/Components/Patterns';
import {
  useDatabaseCollectionSource,
  type DatabaseFacetDefinition,
} from '@/Composables/useCollectionSource';
import { surveyStatuses } from '@/Constants/statusIcons';
import type { SurveyPage, SurveyRow } from '@/Features/Admin/Surveys';
import { formatRecordDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

const props = defineProps<{
  surveys: SurveyPage<SurveyRow>;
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
    get label() {
      return $t('goals.filters.status');
    },
    values: props.statusOptions.map((option) => ({ value: option.value, label: option.label })),
  },
  ...(userId.value
    ? [
        {
          field: 'created_by_id',
          get label() {
            return $t('surveys.facts.author');
          },
          values: [
            {
              value: userId.value,
              get label() {
                return $t('surveys.filters.mine');
              },
            },
          ],
        },
      ]
    : []),
  ...(tenants.value.length > 0
    ? [
        {
          field: 'tenant.id',
          get label() {
            return $tChoice('entities.tenant.model', 1);
          },
          values: tenants.value.map((tenant) => ({
            value: String(tenant.id),
            get label() {
              return $t(tenant.shortname);
            },
          })),
        },
      ]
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
    { value: 'created_at:desc', label: $t('Naujausios sukurtos') },
    { value: 'created_at:asc', label: $t('Seniausios sukurtos') },
    { value: 'updated_at:desc', label: $t('Naujausios atnaujintos') },
    { value: 'updated_at:asc', label: $t('Seniausios atnaujintos') },
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)') },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)') },
  ],
  preserveUrlKeys: ['showDeleted'],
  facets,
});

onMounted(() => {
  if (!isDeleted.value) {
    source.loadFacets?.();
  }
});

const selectedAuthors = computed(() => {
  const raw = source.filters.value.created_by_id;
  return Array.isArray(raw) ? raw.map(String) : raw ? [String(raw)] : [];
});

const selectedStatuses = computed(() => {
  const raw = source.filters.value.status;
  return Array.isArray(raw) ? raw.map(String) : raw ? [String(raw)] : [];
});

function facetCount(field: string, value: string): number {
  const facet = source.facets.value.find((item) => item.field === field);
  return facet?.values.find((entry) => entry.value === value)?.count ?? 0;
}

const quickFilters = computed<CollectionQuickFilter[]>(() => {
  if (isDeleted.value) {
    return [];
  }

  return [
    ...(userId.value
      ? [
          {
            id: MINE,
            label: quickFilterLabel(
              $t('surveys.filters.mine'),
              facetCount('created_by_id', userId.value),
            ),
            active: selectedAuthors.value.includes(userId.value),
          },
        ]
      : []),
    ...props.statusOptions.map((option) => ({
      id: option.value,
      label: quickFilterLabel(option.label, facetCount('status', option.value)),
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
  { key: 'name', label: $t('forms.fields.title'), sortField: 'name' },
  { key: 'status', label: $t('goals.filters.status'), class: 'w-44', sortField: 'status' },
  { key: 'tenant', label: $t('forms.fields.tenant'), class: 'w-32' },
  { key: 'author', label: $t('surveys.facts.author'), class: 'w-44' },
  { key: 'question_count', label: $t('surveys.tabs.questions'), class: 'w-28' },
]);

const recordActions = useCollectionRecordActions<SurveyRow>({
  source,
  routePrefix: 'surveys',
  openHref: (id) => route('surveys.show', id),
  editHref: (id) => route('surveys.edit', id),
  canEdit: (item) => item.can.update,
  canDelete: (item) => item.can.delete,
  canRestore: (item) => item.can.restore,
  canForceDelete: (item) => item.can.forceDelete,
});

function rowActions(item: SurveyRow): CollectionRowAction[] {
  return recordActions.rowActions(item, item.name || $t('Be pavadinimo'), isDeleted.value);
}

function selectRowAction(key: string, _item: SurveyRow): void {
  recordActions.select(key);
}

function rowMeta(item: SurveyRow): string {
  const parts = [
    item.tenant,
    item.author,
    `${$t('surveys.tabs.questions')}: ${item.question_count}`,
    isDeleted.value ? null : formatRecordDate(item.created_at),
  ];

  return parts.filter(Boolean).join(' · ');
}

const isFiltered = computed(
  () => source.query.value.trim() !== '' || source.activeFilterCount.value > 0,
);

function clearAllFilters(): void {
  source.clearFilters();
  source.search('', true);
}
</script>
