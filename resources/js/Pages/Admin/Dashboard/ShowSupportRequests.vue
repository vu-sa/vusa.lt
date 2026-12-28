<template>
  <CollectionPage
    :create-action="{ label: $t('Naujas pranešimas'), href: route('mySupportRequests.create') }"
    :row-actions
    :source
    collection="supportRequests"
    :eyebrow="$t('vusa.lt pagalba')"
    :title="$t('vusa.lt pagalba')"
    default-view="rows"
    :available-views="['rows']"
    :item-key="(item) => item.id"
    :quick-filters="tabs"
    @row-action="(_item, key) => collectionActions.select(key)"
    @quick-filter="changeTab"
  >
    <template #row="{ item, actions: recordActions }">
      <CollectionRow
        :actions="recordActions"
        class="px-4 py-4"
        @select="(key) => collectionActions.select(key)"
      >
        <div class="min-w-0 flex-1">
          <CollectionPrimaryCell
            :title="item.title"
            :href="route('supportRequests.show', item.id)"
            :sub="`${translatedName(item.type?.name)} · ${translatedName(item.area?.name)}`"
          />
          <p class="mt-2 text-xs text-muted-foreground">
            {{ item.creator?.name ?? item.reporter_name ?? $t('Svečias') }} ·
            {{ formatDate(item.created_at) }} · {{ supportRequestVisibilityLabel(item) }}
          </p>
        </div>
        <StatusBadge :status="statusOf(item)" class="mt-2" />
      </CollectionRow>
    </template>

    <template #empty>
      <EmptyState
        :title="$t('Pranešimų nerasta')"
        :description="$t('Pakeisk filtrus arba pateik naują pranešimą.')"
        :action-label="$t('Naujas pranešimas')"
        :action-href="route('mySupportRequests.create')"
      />
    </template>
  </CollectionPage>
  <CollectionConfirmAction
    :dialog="collectionActions.dialog.value"
    @confirm="collectionActions.confirm"
    @cancel="collectionActions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Trash2, Pencil } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import { quickFilterLabel } from '@/Components/Collection/quickFilterLabel';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState, StatusBadge } from '@/Components/Patterns';
import { supportRequestVisibilityLabel } from '@/Components/SupportRequests/visibility';
import { useDatabaseCollectionSource } from '@/Composables/useCollectionSource';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { supportRequestStatuses } from '@/Constants/statusIcons';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import type { SupportRequestItem, SupportRequestTaxonomyItem } from '@/Types/supportRequests';

const props = defineProps<{
  requests: {
    data: SupportRequestItem[];
    total: number;
    per_page: number;
    current_page: number;
    last_page: number;
  };
  currentTab: 'all' | 'mine';
  tabCounts: { all: number; mine: number };
  types: SupportRequestTaxonomyItem[];
  areas: SupportRequestTaxonomyItem[];
  assignees: Array<{ id: string; name: string }>;
}>();

const page = usePage();
const locale = computed(() => (page.props as { app?: { locale?: string } }).app?.locale ?? 'lt');
const translatedName = (name: SupportRequestTaxonomyItem['name'] | undefined): string =>
  getTranslatedValue(name, locale.value, '—');
const tabs = computed(() => [
  {
    id: 'all',
    label: quickFilterLabel($t('Visi'), props.tabCounts.all),
    active: props.currentTab === 'all',
  },
  {
    id: 'mine',
    label: quickFilterLabel($t('Mano pranešimai'), props.tabCounts.mine),
    active: props.currentTab === 'mine',
  },
]);

const source = useDatabaseCollectionSource<SupportRequestItem>({
  endpoint: route('api.v1.admin.supportRequests.index'),
  initial: {
    items: props.requests.data,
    total: props.requests.total,
    perPage: props.requests.per_page,
    currentPage: props.requests.current_page,
    lastPage: props.requests.last_page,
  },
  preserveUrlKeys: ['tab'],
  defaultSort: 'created_at:desc',
  sortOptions: () => [
    { value: 'created_at:desc', label: $t('Naujausi') },
    { value: 'created_at:asc', label: $t('Seniausi') },
    { value: 'title:asc', label: $t('Pagal pavadinimą') },
  ],
  facets: [
    {
      field: 'status',
      label: $t('Būsena'),
      values: Object.entries(supportRequestStatuses).map(([value, status]) => ({
        value,
        label: status.label,
      })),
    },
    {
      field: 'type',
      label: $t('Tipas'),
      values: props.types.map((type) => ({
        value: String(type.id),
        label: translatedName(type.name),
      })),
    },
    {
      field: 'area',
      label: $t('Sritis'),
      values: props.areas.map((area) => ({
        value: String(area.id),
        label: translatedName(area.name),
      })),
    },
    {
      field: 'assigned_to',
      label: $t('Priskirta'),
      values: props.assignees.map((user) => ({ value: user.id, label: user.name })),
    },
  ],
});

function statusOf(item: SupportRequestItem) {
  const value = typeof item.status === 'string' ? item.status : item.status.value;
  return supportRequestStatuses[value as keyof typeof supportRequestStatuses];
}

function formatDate(value: string): string {
  return new Intl.DateTimeFormat(locale.value, {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  }).format(new Date(value));
}

function changeTab(tab: string): void {
  router.get(route('mySupportRequests.index'), { tab }, { preserveState: false });
}
const rowActions = (item: SupportRequestItem): AdminRecordAction[] => [
  {
    key: 'open',
    label: $t('common.open'),
    role: 'open' as const,
    primary: true,
    href: route('supportRequests.show', item.id),
  },
  ...(rowAbilities.can(item.id, 'update')
    ? [
        {
          key: 'edit',
          label: $t('common.edit'),
          icon: Pencil,
          role: 'edit' as const,
          href: route('supportRequests.edit', item.id),
        },
      ]
    : []),
  ...(rowAbilities.can(item.id, 'delete')
    ? [
        {
          key: `delete:${item.id}:${item.title}`,
          label: $t('common.delete'),
          icon: Trash2,
          destructive: true,
        },
      ]
    : []),
];

const rowAbilities = useRowAbilities('supportRequests', () =>
  source.items.value.map((item) => item.id),
);
const collectionActions = useCollectionRecordActions({
  source,
  routePrefix: 'supportRequests',
  deletePermanently: true,
  onMutated: (id) => rowAbilities.invalidate([id]),
});
</script>
