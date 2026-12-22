<template>
  <CollectionPage
    :row-actions="item => actionsFor(item)"
    :source
    collection="study-sets"
    :eyebrow="$t('shell.workspaces.svetaine.title')"
    :title="$t('Studijų komplektai')"
    :lead="isTrash
      ? $t('Ištrinti komplektai. Atkurk tai, ko dar reikia.')
      : $t('Individualių studijų dalykų komplektai, rodomi viešoje svetainėje eilės tvarka.')"
    default-view="table"
    :item-key="set => String(set.id)"
    :columns
    table-fixed
    actions-width="w-44"
    table-min-width="min-w-[59rem]"
    :trash="{ resource: 'studySets', count: deletedCount, active: isTrash }"
    :search-placeholder="$t('Ieškoti komplektų')"
    @row-action="(item, key) => actions.select(key)"
  >
    <template #actions>
      <Button v-if="canCreate && !isTrash" as-child variant="brand" size="lg">
        <Link :href="route('studySets.create')">
          <Plus aria-hidden="true" />
          {{ $t('Naujas komplektas') }}
        </Link>
      </Button>
    </template>

    <template #row="{ item, actions: recordActions }">
      <CollectionRow :actions="recordActions" :spotlight="item === source?.items.value[0]" class="px-3 py-2.5 sm:px-4" @select="key => actions.select(key)">
        <div class="min-w-0 flex-1">
          <div class="flex items-start justify-between gap-3">
            <CollectionPrimaryCell :title="nameOf(item)" :href="isTrash || !rowAbilities.can(item.id, 'update') ? undefined : route('studySets.edit', item.id)" :sub="item.tenant?.shortname" />
            <StatusBadge v-if="!item.is_visible" :status="contentStatuses.draft" class="shrink-0" />
          </div>
          <p class="mt-2 text-xs tabular-nums text-muted-foreground">
            {{ $tChoice(':count dalykas|:count dalykai|:count dalykų', item.courses_count ?? 0, { count: item.courses_count ?? 0 }) }} · #{{ item.order }}
          </p>
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell v-if="column.key === 'name'" :title="nameOf(item)" :href="isTrash || !rowAbilities.can(item.id, 'update') ? undefined : route('studySets.edit', item.id)" />
      <span v-else-if="column.key === 'tenant'" class="text-muted-foreground">{{ item.tenant?.shortname ?? '—' }}</span>
      <span v-else-if="column.key === 'courses'" class="tabular-nums text-muted-foreground">{{ item.courses_count ?? 0 }}</span>
      <span v-else-if="column.key === 'order'" class="tabular-nums text-muted-foreground">{{ item.order }}</span>
      <StatusBadge v-else-if="column.key === 'status' && !item.is_visible" :status="contentStatuses.draft" />
      <span v-else-if="column.key === 'created_at' || column.key === 'updated_at'" class="tabular-nums">{{ formatRecordDate(item[column.key]) }}</span>
    </template>
  </CollectionPage>

  <CollectionConfirmAction :dialog="actions.dialog.value" @confirm="actions.confirm" @cancel="actions.pending.value = null" />
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { Plus } from '@lucide/vue';
import { computed, toRef } from 'vue';

import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionColumn } from '@/Components/Collection/types';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { contentStatuses } from '@/Constants/statusIcons';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import { isTrashView, useLocalCollectionSource } from '@/Composables/useCollectionSource';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { formatRecordDate } from '@/Utils/dateTime';

type StudySetRow = App.Entities.StudySet & { courses_count?: number; tenant?: { id: number; shortname: string } | null };

const props = defineProps<{
  studySets: StudySetRow[];
  deletedCount: number;
}>();

const page = usePage();
const isTrash = isTrashView();
const canCreate = computed(() => Boolean(page.props.auth?.can?.create?.studySet));
const canForceDelete = computed(() => Boolean(page.props.auth?.can?.forceDelete?.studySet));

const nameOf = (set: StudySetRow) => getTranslatedValue(set.name) || $t('Be pavadinimo');

const source = useLocalCollectionSource<StudySetRow>({
  items: toRef(props, 'studySets'),
  searchText: set => [getTranslatedValue(set.name, 'lt'), getTranslatedValue(set.name, 'en')],
  defaultSort: 'order:asc',
  sortOptions: () => [
    { value: 'updated_at:desc', label: `${$t('Atnaujinta')} ↓`, by: item => item.updated_at ? new Date(item.updated_at).getTime() : 0 },
    { value: 'updated_at:asc', label: `${$t('Atnaujinta')} ↑`, by: item => item.updated_at ? new Date(item.updated_at).getTime() : 0 },
    { value: 'created_at:desc', label: `${$t('Sukurta')} ↓`, by: item => item.created_at ? new Date(item.created_at).getTime() : 0 },
    { value: 'created_at:asc', label: `${$t('Sukurta')} ↑`, by: item => item.created_at ? new Date(item.created_at).getTime() : 0 },
    { value: 'order:asc', label: $t('Eilės tvarka'), by: set => set.order },
    { value: 'order:desc', label: $t('Eilės tvarka (atvirkščiai)'), by: set => set.order },
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)'), by: nameOf },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)'), by: nameOf },
    { value: 'courses_count:desc', label: $t('Daugiausia dalykų'), by: set => set.courses_count ?? 0 },
    { value: 'courses_count:asc', label: $t('Mažiausiai dalykų'), by: set => set.courses_count ?? 0 },
  ],
  facets: [{ field: 'tenant', label: $t('Padalinys'), get: set => set.tenant?.shortname }],
});

const rowAbilities = useRowAbilities('studySets', () => isTrash ? [] : source.items.value.map(item => item.id));

const actions = useCollectionRecordActions({
  source,
  canEdit: item => rowAbilities.can(item.id, 'update'),
  routePrefix: 'studySets',
  canDelete: () => canCreate.value,
  canRestore: () => canCreate.value,
  canForceDelete: () => canForceDelete.value,
});
const actionsFor = (set: StudySetRow) => actions.rowActions(set, nameOf(set), isTrash);

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('Komplektas'), sortField: 'name' },
  { key: 'tenant', label: $t('Padalinys'), class: 'w-32' },
  { key: 'courses', label: $t('Dalykai'), class: 'w-28', sortField: 'courses_count' },
  { key: 'order', label: $t('Eilė'), class: 'w-20', sortField: 'order' },
  { key: 'status', label: $t('Būsena'), class: 'w-36' },
  { key: 'created_at', label: $t('Sukurta'), class: 'w-36', sortField: 'created_at', defaultHidden: true },
  { key: 'updated_at', label: $t('Atnaujinta'), class: 'w-36', sortField: 'updated_at', defaultHidden: true },
]);
</script>
