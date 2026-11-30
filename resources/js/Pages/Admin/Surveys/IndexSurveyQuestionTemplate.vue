<template>
  <CollectionPage
    :row-actions="item => rowActions(item)"
    :source
    collection="surveyQuestionTemplates"
    :eyebrow="$t('shell.workspaces.organizacija.title')"
    :title="isDeleted ? $t('surveys.question_bank_trash_title') : $t('surveys.question_bank')"
    :lead="isDeleted ? $t('surveys.question_bank_trash_lead') : $t('surveys.question_bank_lead')"
    default-view="rows"
    :available-views="['rows', 'table']"
    :item-key="templateKey"
    :trash="{ count: deletedCount ?? 0, active: isDeleted }"
    :columns
    table-fixed
    actions-width="w-44"
    table-min-width="min-w-[58rem]"
    :quick-filters
    :row-muted="item => !item.is_active"
    :search-placeholder="$t('surveys.bank_search_placeholder')"
    @row-action="(item, key) => selectRowAction(key, item)"
    @quick-filter="id => source.toggleFilter('type', id)"
  >
    <template #actions>
      <Button v-if="canCreate && !isDeleted" as-child variant="brand" size="lg" data-testid="create-template-button">
        <Link :href="route('surveyQuestionTemplates.create')">
          <Plus aria-hidden="true" />
          {{ $t('surveys.actions.create_template') }}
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
              :title="item.question || item.title"
              :href="item.can.update && !isDeleted ? route('surveyQuestionTemplates.edit', item.id) : undefined"
              :sub="rowMeta(item)"
            />
          </div>
          <StatusBadge v-if="!item.is_active" :status="inactiveStatus" class="shrink-0" />
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell
        v-if="column.key === 'question'"
        :title="item.question || item.title"
        title-lines="wrap"
        :href="item.can.update && !isDeleted ? route('surveyQuestionTemplates.edit', item.id) : undefined"
      />
      <span v-else-if="column.key === 'type'" class="text-xs text-muted-foreground">
        {{ typeLabel(item.type) }}
      </span>
      <span v-else-if="column.key === 'tenant'" class="truncate text-xs">
        {{ item.tenant ?? $t('surveys.global_template') }}
      </span>
      <span v-else-if="column.key === 'title'" class="font-mono text-xs text-muted-foreground">
        {{ item.title }}
      </span>
      <span v-else-if="column.key === 'order'" class="tabular-nums text-muted-foreground">
        {{ item.order }}
      </span>
    </template>

    <template #empty>
      <EmptyState
        :mode="isFiltered ? 'no-results' : 'empty'"
        :icon="SurveyQuestionTemplateIcon"
        :title="isFiltered ? undefined : (isDeleted ? $t('surveys.empty.bank_trash_title') : $t('surveys.empty.bank_title'))"
        :description="isFiltered ? undefined : (isDeleted ? $t('surveys.empty.bank_trash_description') : $t('surveys.empty.bank_description'))"
        :action-label="canCreate && !isDeleted && !isFiltered ? $t('surveys.actions.create_template') : undefined"
        :action-href="canCreate && !isDeleted && !isFiltered ? route('surveyQuestionTemplates.create') : undefined"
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
import { CircleSlash, Pencil, Plus, RotateCcw, Trash2 } from '@lucide/vue';
import { computed } from 'vue';

import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import { SurveyQuestionTemplateIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState, StatusBadge } from '@/Components/Patterns';
import type { QuestionTypeOption, SurveyPage, TemplateRow } from '@/Components/Surveys';
import { Button } from '@/Components/ui/button';
import { useDatabaseCollectionSource, type DatabaseFacetDefinition } from '@/Composables/useCollectionSource';
import type { StatusPresentation } from '@/Constants/statusIcons';

const props = defineProps<{
  templates: SurveyPage<TemplateRow>;
  filters?: Record<string, unknown>;
  sorting?: { id: string; desc: boolean }[];
  showDeleted?: boolean;
  deletedCount?: number;
  questionTypes: QuestionTypeOption[];
  canCreate: boolean;
}>();

const isDeleted = computed(() => Boolean(props.showDeleted));
const templateKey = (item: TemplateRow) => String(item.id);
const tenants = computed(() => usePage().props.tenants ?? []);

const inactiveStatus: StatusPresentation = {
  label: 'surveys.inactive_template',
  role: 'neutral',
  icon: CircleSlash,
};

const typeLabels = computed(() =>
  Object.fromEntries(props.questionTypes.map(type => [type.value, type.label])),
);

const typeLabel = (type: string): string => typeLabels.value[type] ?? type;

// Getters: the source keeps these objects, and translations may load after the page mounts.
const facets = computed<DatabaseFacetDefinition[]>(() => [
  {
    field: 'type',
    get label() { return $t('surveys.fields.type'); },
    values: props.questionTypes.map(type => ({ value: type.value, label: type.label })),
  },
  {
    field: 'is_active',
    get label() { return $t('surveys.fields.status'); },
    values: [
      { value: '1', get label() { return $t('surveys.fields.is_active'); } },
      { value: '0', get label() { return $t('surveys.inactive_template'); } },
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

const source = useDatabaseCollectionSource<TemplateRow>({
  endpoint: route('api.v1.admin.surveyQuestionTemplates.index'),
  initial: {
    items: props.templates.data,
    total: props.templates.meta.total,
    perPage: props.templates.meta.per_page,
    currentPage: props.templates.meta.current_page,
    lastPage: props.templates.meta.last_page,
  },
  defaultSort: 'order:asc',
  sortOptions: () => [
    { value: 'order:asc', label: $t('Eilės tvarka') },
    { value: 'order:desc', label: $t('Eilės tvarka (atvirkščiai)') },
    { value: 'title:asc', label: $t('Pagal pavadinimą (A–Z)') },
    { value: 'title:desc', label: $t('Pagal pavadinimą (Z–A)') },
  ],
  preserveUrlKeys: ['showDeleted'],
  facets: facets.value,
});

const selectedTypes = computed(() => {
  const raw = source.filters.value.type;
  return Array.isArray(raw) ? raw.map(String) : raw ? [String(raw)] : [];
});

const quickFilters = computed<CollectionQuickFilter[]>(() => {
  if (isDeleted.value) {
    return [];
  }

  return props.questionTypes.map(type => ({
    id: type.value,
    label: type.label,
    active: selectedTypes.value.includes(type.value),
  }));
});

const columns = computed<CollectionColumn[]>(() => [
  { key: 'question', label: $t('surveys.fields.question') },
  { key: 'type', label: $t('surveys.fields.type'), class: 'w-40' },
  { key: 'tenant', label: $t('surveys.fields.tenant'), class: 'w-36' },
  { key: 'order', label: $t('surveys.fields.order'), class: 'w-24', sortField: 'order' },
  { key: 'title', label: $t('surveys.fields.title'), class: 'w-28', sortField: 'title', defaultHidden: true },
]);

const recordActions = useCollectionRecordActions({
  source,
  routePrefix: 'surveyQuestionTemplates',
});

function rowActions(item: TemplateRow): CollectionRowAction[] {
  if (isDeleted.value) {
    return [
      ...(item.can.restore
        ? [{ key: `restore:${item.id}`, label: $t('trash.restore'), icon: RotateCcw, primary: !item.can.forceDelete }]
        : []),
      ...(item.can.forceDelete
        ? [{ key: `forceDelete:${item.id}:${item.question || item.title}`, label: $t('trash.permanently_delete'), icon: Trash2, destructive: true }]
        : []),
    ];
  }

  return [
    ...(item.can.update
      ? [{ key: 'edit', label: $t('Redaguoti'), icon: Pencil, role: 'edit' as const, primary: true, href: route('surveyQuestionTemplates.edit', item.id) }]
      : []),
    ...(item.can.delete
      ? [{ key: `delete:${item.id}:${item.question || item.title}`, label: $t('Ištrinti'), icon: Trash2, destructive: true }]
      : []),
  ];
}

function selectRowAction(key: string, _item: TemplateRow): void {
  recordActions.select(key);
}

function rowMeta(item: TemplateRow): string {
  return [
    typeLabel(item.type),
    item.tenant ?? $t('surveys.global_template'),
    item.title,
  ].filter(Boolean).join(' · ');
}

const isFiltered = computed(() => source.query.value.trim() !== '' || source.activeFilterCount.value > 0);

function clearAllFilters(): void {
  source.clearFilters();
  source.search('', true);
}
</script>
