<template>
  <CollectionPage
    :create-action="
      canCreate
        ? { label: entityText('new', 'role'), href: route('responsibilities.create') }
        : undefined
    "
    :row-actions
    :source
    collection="roles"
    :eyebrow="$t('shell.workspaces.sistema.title')"
    :title="$t('shell.sections.roles')"
    :lead="$t('responsibilities.index.lead')"
    default-view="table"
    :item-key="(responsibility) => responsibility.id"
    :columns
    compact
    table-fixed
    :search-placeholder="entityText('search', 'role')"
    @row-action="(_item, key) => collectionActions.select(key)"
  >
    <template #row="{ item, actions: recordActions }">
      <CollectionRow
        :actions="recordActions"
        class="px-4 py-4"
        @select="(key) => collectionActions.select(key)"
      >
        <CollectionPrimaryCell
          :title="item.title"
          :href="route('responsibilities.show', item.id)"
          :sub="item.description"
          :sub-lines="3"
        />
        <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
          <PurposeChip :label="item.purpose_label" show-access />
          <span aria-hidden="true">·</span>
          <span>{{ counts(item) }}</span>
        </p>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <div v-if="column.key === 'title'" class="min-w-0 space-y-1">
        <CollectionPrimaryCell
          :title="item.title"
          :href="route('responsibilities.show', item.id)"
          :sub="item.description"
          :sub-lines="3"
        />
      </div>
      <PurposeChip v-else-if="column.key === 'purpose'" :label="item.purpose_label" />
      <span v-else-if="column.key === 'permissions'" class="text-muted-foreground tabular-nums">{{
        item.permissions_count
      }}</span>
      <span v-else-if="column.key === 'duties'" class="text-muted-foreground tabular-nums">{{
        item.duties_count
      }}</span>
      <span v-else-if="column.key === 'people'" class="text-muted-foreground tabular-nums">{{
        item.people_count
      }}</span>
    </template>
  </CollectionPage>
  <CollectionConfirmAction
    :dialog="collectionActions.dialog.value"
    @confirm="collectionActions.confirm"
    @cancel="collectionActions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Trash2, Pencil } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, toRef } from 'vue';

import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionColumn } from '@/Components/Collection/types';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { useLocalCollectionSource } from '@/Composables/useCollectionSource';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import PurposeChip from '@/Features/Admin/Responsibilities/PurposeChip.vue';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { entityText } from '@/Utils/entityText';

interface ResponsibilityRow {
  is_super_admin: boolean;
  delete_blocked: boolean;
  id: string;
  title: string;
  description: string | null;
  purpose: string | null;
  purpose_label: string | null;
  permissions_count: number;
  duties_count: number;
  people_count: number;
  created_at: string | null;
  updated_at: string | null;
}

const props = defineProps<{
  responsibilities: ResponsibilityRow[];
}>();

const canCreate = computed(() => Boolean(usePage().props.auth?.can?.create?.role));

const source = useLocalCollectionSource<ResponsibilityRow>({
  items: toRef(props, 'responsibilities'),
  searchText: (row) => [row.title, row.description ?? '', row.purpose_label ?? ''],
  defaultSort: 'purpose:asc',
  sortOptions: () => [
    {
      value: 'purpose:asc',
      label: $t('responsibilities.index.sort_purpose'),
      by: (row) => `${row.purpose ? 0 : 1}${row.title}`,
    },
    { value: 'title:asc', label: $t('Pagal pavadinimą (A–Z)'), by: (row) => row.title },
    { value: 'title:desc', label: $t('Pagal pavadinimą (Z–A)'), by: (row) => row.title },
    {
      value: 'people:desc',
      label: $t('responsibilities.index.sort_people'),
      by: (row) => row.people_count,
    },
    { value: 'people:asc', label: $t('Mažiausiai žmonių'), by: (row) => row.people_count },
  ],
});

const counts = (row: ResponsibilityRow) =>
  [
    $tChoice('responsibilities.index.permissions', row.permissions_count, {
      count: row.permissions_count,
    }),
    $tChoice('responsibilities.index.duties', row.duties_count, { count: row.duties_count }),
    $tChoice('responsibilities.index.people', row.people_count, { count: row.people_count }),
  ].join(' · ');

const columns = computed<CollectionColumn[]>(() => [
  { key: 'title', label: $t('responsibilities.entity.singular'), sortField: 'title' },
  { key: 'purpose', label: $t('responsibilities.index.purpose'), class: 'w-56' },
  { key: 'permissions', label: $t('responsibilities.facts.permissions'), class: 'w-24' },
  { key: 'duties', label: $t('responsibilities.facts.duties'), class: 'w-28' },
  { key: 'people', label: $t('responsibilities.facts.people'), class: 'w-24', sortField: 'people' },
]);
const rowActions = (item: ResponsibilityRow): AdminRecordAction[] => [
  {
    key: 'open',
    label: $t('common.open'),
    role: 'open' as const,
    primary: true,
    href: route('responsibilities.show', item.id),
  },
  ...(rowAbilities.can(item.id, 'update') && !item.is_super_admin
    ? [
        {
          key: 'edit',
          label: $t('common.edit'),
          icon: Pencil,
          role: 'edit' as const,
          href: route('responsibilities.edit', item.id),
        },
      ]
    : []),
  ...(rowAbilities.can(item.id, 'delete') && !item.delete_blocked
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

const rowAbilities = useRowAbilities('responsibilities', () =>
  source.items.value.map((item) => item.id),
);
const collectionActions = useCollectionRecordActions({
  source,
  deletePermanently: true,
  routePrefix: 'responsibilities',
  onMutated: (id) => rowAbilities.invalidate([id]),
});
</script>
