<template>
  <CollectionPage
    :row-actions="item => rowActions(item)"
    :row-muted="item => !item.is_active"
    :source
    collection="surveyTemplates"
    :eyebrow="$t('shell.workspaces.organizacija.title')"
    :title="isDeleted ? $t('surveys.templates_trash_title') : $t('surveys.templates')"
    :lead="isDeleted ? $t('surveys.templates_trash_lead') : $t('surveys.templates_lead')"
    default-view="rows"
    :available-views="['rows', 'table']"
    :item-key="templateKey"
    :trash="{ count: deletedCount ?? 0, active: isDeleted }"
    :columns
    table-fixed
    actions-width="w-44"
    table-min-width="min-w-[60rem]"
    :quick-filters
    :search-placeholder="$t('surveys.template_search_placeholder')"
    @row-action="(item, key) => selectRowAction(key, item)"
    @quick-filter="selectQuickFilter"
  >
    <template #actions>
      <Button v-if="canCreate && !isDeleted" as-child variant="brand" size="lg" data-testid="create-template-button">
        <Link :href="route('surveyTemplates.create')">
          <Plus aria-hidden="true" />
          {{ $t('surveys.actions.new_template') }}
        </Link>
      </Button>
    </template>

    <template #row="{ item, actions: itemActions }">
      <CollectionRow
        :actions="itemActions"
        :muted="!item.is_active"
        :spotlight="item === source.items.value[0]"
        class="px-3 py-3 sm:px-4"
        @select="key => selectRowAction(key, item)"
      >
        <div class="flex min-w-0 flex-1 flex-wrap items-start justify-between gap-2">
          <div class="min-w-0 flex-1">
            <CollectionPrimaryCell
              :title="item.name || $t('Be pavadinimo')"
              :href="item.can.view && !isDeleted ? route('surveyTemplates.show', item.id) : undefined"
              :sub="rowMeta(item)"
            />
          </div>
          <StatusBadge
            v-if="!item.is_active"
            :status="inactiveStatus"
            class="shrink-0"
            data-testid="template-inactive-badge"
          />
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell
        v-if="column.key === 'name'"
        :title="item.name || $t('Be pavadinimo')"
        title-lines="wrap"
        :href="item.can.view && !isDeleted ? route('surveyTemplates.show', item.id) : undefined"
      />
      <span v-else-if="column.key === 'kind'" class="text-xs">
        {{ $t(`surveys.template.kind.${item.kind}`) }}
      </span>
      <span v-else-if="column.key === 'category'" class="truncate text-xs">
        {{ item.category ?? '—' }}
      </span>
      <span v-else-if="column.key === 'tenant'" class="truncate text-xs">
        {{ item.tenant ?? $t('surveys.template.shared') }}
      </span>
      <span v-else-if="column.key === 'version'" class="text-xs tabular-nums">
        {{ versionLabel(item) }}
      </span>
      <StatusBadge
        v-else-if="column.key === 'status' && !item.is_active"
        :status="inactiveStatus"
      />
      <span v-else-if="column.key === 'status'" class="text-xs text-muted-foreground">
        —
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
        :icon="SurveyTemplateIcon"
        :title="isFiltered ? undefined : (isDeleted ? $t('surveys.empty.templates_trash_title') : $t('surveys.empty.templates_title'))"
        :description="isFiltered ? undefined : (isDeleted ? $t('surveys.empty.templates_trash_description') : $t('surveys.empty.templates_description'))"
        :action-label="canCreate && !isDeleted && !isFiltered ? $t('surveys.actions.new_template') : undefined"
        :action-href="canCreate && !isDeleted && !isFiltered ? route('surveyTemplates.create') : undefined"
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
import { ArrowUpRight, CircleOff, Plus, RotateCcw, Trash2 } from '@lucide/vue';
import { computed, onMounted } from 'vue';

import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import { quickFilterLabel } from '@/Components/Collection/quickFilterLabel';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import { SurveyTemplateIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState, StatusBadge } from '@/Components/Patterns';
import type { SurveyPage, SurveyTemplateKindOption, SurveyTemplateRow } from '@/Components/Surveys';
import { Button } from '@/Components/ui/button';
import { useDatabaseCollectionSource, type DatabaseFacetDefinition } from '@/Composables/useCollectionSource';
import type { StatusPresentation } from '@/Constants/statusIcons';
import { formatRecordDate } from '@/Utils/dateTime';

const props = defineProps<{
  templates: SurveyPage<SurveyTemplateRow>;
  filters?: Record<string, unknown>;
  sorting?: { id: string; desc: boolean }[];
  showDeleted?: boolean;
  deletedCount?: number;
  kinds: SurveyTemplateKindOption[];
  canCreate: boolean;
}>();

const isDeleted = computed(() => Boolean(props.showDeleted));
const templateKey = (item: SurveyTemplateRow) => String(item.id);
const tenants = computed(() => usePage().props.tenants ?? []);

const inactiveStatus = computed<StatusPresentation>(() => ({
  role: 'neutral',
  icon: CircleOff,
  label: $t('surveys.inactive_template'),
}));

const facets = computed<DatabaseFacetDefinition[]>(() => [
  {
    field: 'kind',
    get label() { return $t('surveys.fields.kind'); },
    values: props.kinds.map(option => ({ value: option.value, label: option.label })),
  },
  {
    field: 'is_active',
    get label() { return $t('surveys.fields.is_active'); },
    values: [
      { value: '1', get label() { return $t('surveys.editor.yes'); } },
      { value: '0', get label() { return $t('surveys.editor.no'); } },
    ],
  },
  ...(tenants.value.length > 0
    ? [{
        field: 'tenant.id',
        get label() { return $tChoice('entities.tenant.model', 1); },
        values: tenants.value.map(tenant => ({ value: String(tenant.id), get label() { return $t(tenant.shortname); } })),
      }]
    : []),
]);

const source = useDatabaseCollectionSource<SurveyTemplateRow>({
  endpoint: route('api.v1.admin.surveyTemplates.index'),
  initial: {
    items: props.templates.data,
    total: props.templates.meta.total,
    perPage: props.templates.meta.per_page,
    currentPage: props.templates.meta.current_page,
    lastPage: props.templates.meta.last_page,
  },
  defaultSort: 'created_at:desc',
  sortOptions: () => [
    { value: 'created_at:desc', label: $t('surveys.sort.newest') },
    { value: 'created_at:asc', label: $t('Seniausios sukurtos') },
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)') },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)') },
  ],
  preserveUrlKeys: ['showDeleted'],
  facets: facets.value,
});

onMounted(() => {
  if (!isDeleted.value) {
    source.loadFacets?.();
  }
});

const selectedKinds = computed(() => {
  const raw = source.filters.value.kind;
  return Array.isArray(raw) ? raw.map(String) : raw ? [String(raw)] : [];
});

function kindCount(kind: string): number {
  const facet = source.facets.value.find(item => item.field === 'kind');
  return facet?.values.find(entry => entry.value === kind)?.count ?? 0;
}

const quickFilters = computed<CollectionQuickFilter[]>(() => {
  if (isDeleted.value) {
    return [];
  }

  return props.kinds.map(option => ({
    id: option.value,
    label: quickFilterLabel(option.label, kindCount(option.value)),
    active: selectedKinds.value.includes(option.value),
  }));
});

function selectQuickFilter(id: string): void {
  source.toggleFilter('kind', id);
}

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('surveys.fields.name'), sortField: 'name' },
  { key: 'kind', label: $t('surveys.fields.kind'), class: 'w-32' },
  { key: 'category', label: $t('surveys.fields.category'), class: 'w-40' },
  { key: 'tenant', label: $t('surveys.fields.tenant'), class: 'w-32' },
  { key: 'version', label: $t('surveys.fields.version'), class: 'w-32' },
  { key: 'status', label: $t('surveys.fields.status'), class: 'w-32' },
  ...(isDeleted.value ? [{ key: 'deleted_at', label: $t('Ištrinta'), class: 'w-36' }] : []),
  { key: 'created_at', label: $t('Sukurta'), class: 'w-36', sortField: 'created_at', defaultHidden: true },
]);

const recordActions = useCollectionRecordActions({
  source,
  routePrefix: 'surveyTemplates',
});

function rowActions(item: SurveyTemplateRow): CollectionRowAction[] {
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
      ? [{ key: 'open', label: $t('Atidaryti'), icon: ArrowUpRight, role: 'open' as const, primary: true, href: route('surveyTemplates.show', item.id) }]
      : []),
    ...(item.can.delete
      ? [{ key: `delete:${item.id}:${item.name}`, label: $t('Ištrinti'), icon: Trash2, destructive: true }]
      : []),
  ];
}

function selectRowAction(key: string, _item: SurveyTemplateRow): void {
  recordActions.select(key);
}

function versionLabel(item: SurveyTemplateRow): string {
  return item.latest_version_number !== null
    ? $t('surveys.template.version_number', { number: String(item.latest_version_number) })
    : $t('surveys.template.unpublished');
}

function rowMeta(item: SurveyTemplateRow): string {
  const parts = [
    $t(`surveys.template.kind.${item.kind}`),
    item.category,
    item.tenant ?? $t('surveys.template.shared'),
    versionLabel(item),
    isDeleted.value && item.deleted_at ? `${$t('Ištrinta')}: ${formatRecordDate(item.deleted_at)}` : null,
  ];

  return parts.filter(Boolean).join(' · ');
}

const isFiltered = computed(() => source.query.value.trim() !== '' || source.activeFilterCount.value > 0);

function clearAllFilters(): void {
  source.clearFilters();
  source.search('', true);
}
</script>
