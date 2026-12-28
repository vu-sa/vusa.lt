<template>
  <CollectionPage
    :create-action="
      canCreate && !isTrash
        ? { label: $t(`shell.actions.${createAction}.title`), href: route(`${resource}.create`) }
        : undefined
    "
    :row-actions="(item) => actionsFor(item)"
    :source
    :collection="resource"
    :eyebrow="$t('shell.workspaces.sistema.title')"
    :title="$t(`types.${typeKind}.title`)"
    :lead="isTrash ? undefined : $t(`types.${typeKind}.lead`)"
    default-view="table"
    :item-key="(type) => String(type.id)"
    :columns
    compact
    :row-muted="(type) => Boolean(type.is_archived)"
    table-fixed
    :trash="{ resource, count: deletedCount, active: isTrash }"
    :search-placeholder="$t('Ieškoti tipų')"
    @row-action="(item, key) => actions.select(key, item.force_delete_blocked_reason)"
  >
    <template #row="{ item, actions: recordActions }">
      <CollectionRow
        :actions="recordActions"
        class="px-4 py-4"
        @select="(key) => actions.select(key, item.force_delete_blocked_reason)"
      >
        <div class="min-w-0 flex-1">
          <CollectionPrimaryCell
            :title="titleOf(item)"
            :href="isTrash ? undefined : route(`${resource}.show`, item.id)"
            :sub="subOf(item)"
            mono
          >
            <span class="inline-flex max-w-full items-baseline gap-1.5">
              <ArchivedMark v-if="item.is_archived" />
              <span class="truncate">{{ titleOf(item) }}</span>
            </span>
          </CollectionPrimaryCell>
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell
        v-if="column.key === 'title'"
        :title="titleOf(item)"
        :href="isTrash ? undefined : route(`${resource}.show`, item.id)"
        :sub="subOf(item)"
        mono
      >
        <span class="inline-flex max-w-full items-baseline gap-1.5">
          <ArchivedMark v-if="item.is_archived" />
          <span class="truncate">{{ titleOf(item) }}</span>
        </span>
      </CollectionPrimaryCell>
    </template>
  </CollectionPage>

  <ArchiveRecordDialog
    v-if="actions.archiving.value"
    v-model:open="actions.archiveOpen.value"
    :entity="resource"
    :record-id="actions.archiving.value.id"
    :name="actions.archiving.value.name"
    @archived="actions.archived(actions.archiving.value.id)"
  />
  <CollectionConfirmAction
    :dialog="actions.dialog.value"
    @confirm="actions.confirm"
    @cancel="actions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, toRef } from 'vue';

import { ArchivedMark, ArchiveRecordDialog } from '@/Components/Archive';
import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionColumn } from '@/Components/Collection/types';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { isTrashView, useLocalCollectionSource } from '@/Composables/useCollectionSource';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { archivedStatus } from '@/Constants/statusIcons';

type TypeRow = (App.Entities.InstitutionType | App.Entities.DutyType) & {
  force_delete_blocked_reason?: string | null;
};

const props = defineProps<{
  typeKind: 'institutionType' | 'dutyType';
  types: TypeRow[];
  deletedCount: number;
  /** From the type policy: only super admins delete, and restore follows delete, not create. */
  abilities: { delete: boolean; restore: boolean };
}>();

const resource = props.typeKind === 'institutionType' ? 'institutionTypes' : 'dutyTypes';
const createAction =
  props.typeKind === 'institutionType' ? 'new_institution_type' : 'new_duty_type';
const page = usePage();
const isTrash = isTrashView();
const canCreate = computed(() => Boolean(page.props.auth?.can?.create?.[props.typeKind]));
const canForceDelete = computed(() => Boolean(page.props.auth?.can?.forceDelete?.[props.typeKind]));

const titleOf = (type: TypeRow) =>
  getTranslatedValue(type.title) || ('slug' in type ? type.slug : null) || '—';
const subOf = (type: TypeRow): string | undefined => {
  const slug =
    props.typeKind === 'institutionType' ? (type as App.Entities.InstitutionType).slug : undefined;
  return slug && slug !== titleOf(type) ? slug : undefined;
};

const source = useLocalCollectionSource<TypeRow>({
  items: toRef(props, 'types'),
  searchText: (type) =>
    'slug' in type && type.slug ? [titleOf(type), type.slug] : [titleOf(type)],
  defaultSort: 'title:asc',
  defaultFilters: isTrash ? undefined : { is_archived: ['false'] },
  facets: isTrash
    ? []
    : [
        {
          field: 'is_archived',
          label: $t('Būsena'),
          get: (type) => String(Boolean(type.is_archived)),
          valueLabel: (value) => $t(value === 'true' ? archivedStatus.label : 'archive.live'),
        },
      ],
  sortOptions: () => [
    { value: 'title:asc', label: $t('Pagal pavadinimą (A–Z)'), by: titleOf },
    { value: 'title:desc', label: $t('Pagal pavadinimą (Z–A)'), by: titleOf },
  ],
});

const rowAbilities = useRowAbilities(resource, () =>
  isTrash ? [] : source.items.value.map((item) => item.id),
);

const actions = useCollectionRecordActions<TypeRow>({
  source,
  canEdit: (item) => rowAbilities.can(item.id, 'update'),
  routePrefix: resource,
  openHref: (id) => route(`${resource}.show`, id),
  canArchive: (item) => rowAbilities.can(item.id, 'update'),
  canUnarchive: (item) => rowAbilities.can(item.id, 'unarchive'),
  onMutated: (id) => rowAbilities.invalidate([id]),
  canDelete: (item) => !item.is_archived && props.abilities.delete,
  canRestore: () => props.abilities.restore,
  canForceDelete: () => canForceDelete.value,
});
const actionsFor = (type: TypeRow) => actions.rowActions(type, titleOf(type), isTrash);

const columns = computed<CollectionColumn[]>(() => [
  { key: 'title', label: $t('Tipas'), sortField: 'title' },
]);
</script>
