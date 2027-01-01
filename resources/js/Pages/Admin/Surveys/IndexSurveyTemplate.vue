<template>
  <CollectionPage
    :create-action="
      canCreate && !isDeleted
        ? { label: entityText('new', 'surveyTemplate'), href: route('surveyTemplates.create') }
        : undefined
    "
    :row-actions="(item) => rowActions(item)"
    :row-muted="(item) => !item.is_active"
    :source
    collection="surveyTemplates"
    :eyebrow="$t('shell.workspaces.organizacija.title')"
    :title="
      isDeleted ? $t('surveys.templates_trash_title') : $t('shell.sections.apklausu_sablonai')
    "
    :lead="isDeleted ? $t('surveys.templates_trash_lead') : $t('surveys.templates_lead')"
    default-view="rows"
    :available-views="['rows', 'table']"
    :item-key="templateKey"
    :trash="{ resource: 'surveyTemplates', count: deletedCount ?? 0, active: isDeleted }"
    :columns
    record-dates
    table-fixed
    :quick-filters
    :search-placeholder="entityText('search', 'surveyTemplate')"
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
              :href="
                item.can.view && !isDeleted ? route('surveyTemplates.show', item.id) : undefined
              "
              :sub="rowMeta(item)"
            />
          </div>
          <StatusBadge
            v-if="!item.is_active"
            :status="surveyTemplateStatuses.inactive"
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
        {{ $t(SURVEY_TEMPLATE_KIND_KEYS[item.kind]) }}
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
        :status="surveyTemplateStatuses.inactive"
      />
      <span v-else-if="column.key === 'status'" class="text-xs text-muted-foreground"> — </span>
    </template>

    <template #empty>
      <EmptyState
        :mode="isFiltered ? 'no-results' : 'empty'"
        :icon="isDeleted ? Trash2 : undefined"
        :title="
          isFiltered
            ? undefined
            : isDeleted
              ? entityText('empty_trash', 'surveyTemplate')
              : entityText('empty', 'surveyTemplate')
        "
        :description="
          isFiltered || isDeleted ? undefined : $t('surveys.empty.templates_description')
        "
        :action-label="
          canCreate && !isDeleted && !isFiltered ? entityText('new', 'surveyTemplate') : undefined
        "
        :action-href="
          canCreate && !isDeleted && !isFiltered ? route('surveyTemplates.create') : undefined
        "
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
import { surveyTemplateStatuses } from '@/Constants/statusIcons';
import {
  SURVEY_TEMPLATE_KIND_KEYS,
  type SurveyPage,
  type SurveyTemplateKind,
  type SurveyTemplateRow,
} from '@/Features/Admin/Surveys';
import { entityText } from '@/Utils/entityText';

const KIND_ORDER: SurveyTemplateKind[] = ['question', 'section', 'survey'];

const props = defineProps<{
  templates: SurveyPage<SurveyTemplateRow>;
  showDeleted?: boolean;
  deletedCount?: number;
  canCreate: boolean;
}>();

const isDeleted = computed(() => Boolean(props.showDeleted));
const templateKey = (item: SurveyTemplateRow) => String(item.id);
const tenants = computed(() => usePage().props.tenants ?? []);

const facets = computed<DatabaseFacetDefinition[]>(() => [
  {
    field: 'kind',
    get label() {
      return $t('surveys.fields.kind');
    },
    values: KIND_ORDER.map((kind) => ({
      value: kind,
      get label() {
        return $t(SURVEY_TEMPLATE_KIND_KEYS[kind]);
      },
    })),
  },
  {
    field: 'is_active',
    get label() {
      return $t('navigation.builder.active');
    },
    values: [
      {
        value: '1',
        get label() {
          return $t('common.yes');
        },
      },
      {
        value: '0',
        get label() {
          return $t('common.no');
        },
      },
    ],
  },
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

const selectedKinds = computed(() => {
  const raw = source.filters.value.kind;
  return Array.isArray(raw) ? raw.map(String) : raw ? [String(raw)] : [];
});

function kindEntry(kind: SurveyTemplateKind): { label: string; count: number } {
  const facet = source.facets.value.find((item) => item.field === 'kind');
  const entry = facet?.values.find((item) => item.value === kind);
  return {
    label: entry?.label ?? $t(SURVEY_TEMPLATE_KIND_KEYS[kind]),
    count: entry?.count ?? 0,
  };
}

const quickFilters = computed<CollectionQuickFilter[]>(() => {
  if (isDeleted.value) {
    return [];
  }

  return KIND_ORDER.map((kind) => {
    const { label, count } = kindEntry(kind);
    return {
      id: kind,
      label: quickFilterLabel(label, count),
      active: selectedKinds.value.includes(kind),
    };
  });
});

function selectQuickFilter(id: string): void {
  source.toggleFilter('kind', id);
}

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('forms.fields.title'), sortField: 'name' },
  { key: 'kind', label: $t('surveys.fields.kind'), class: 'w-32' },
  { key: 'category', label: $t('reservations.resource.category'), class: 'w-40' },
  { key: 'tenant', label: $t('forms.fields.tenant'), class: 'w-32' },
  { key: 'version', label: $t('surveys.fields.version'), class: 'w-32' },
  { key: 'status', label: $t('goals.filters.status'), class: 'w-32' },
]);

const recordActions = useCollectionRecordActions<SurveyTemplateRow>({
  source,
  routePrefix: 'surveyTemplates',
  openHref: (id) => route('surveyTemplates.show', id),
  canEdit: () => false,
  canDelete: (item) => item.can.delete,
  canRestore: (item) => item.can.restore,
  canForceDelete: (item) => item.can.forceDelete,
});

function rowActions(item: SurveyTemplateRow): CollectionRowAction[] {
  return recordActions.rowActions(item, item.name || $t('Be pavadinimo'), isDeleted.value);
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
    $t(SURVEY_TEMPLATE_KIND_KEYS[item.kind]),
    item.category,
    item.tenant ?? $t('surveys.template.shared'),
    versionLabel(item),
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
