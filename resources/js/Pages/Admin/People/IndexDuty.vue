<template>
  <CollectionPage
    :create-action="
      canCreate && !isDeleted
        ? { label: entityText('new', 'duty'), href: route('duties.create') }
        : undefined
    "
    :row-actions="(item) => rowActions(item)"
    :source
    collection="duties"
    :eyebrow="$t('shell.workspaces.organizacija.title')"
    :title="$t('Pareigybės')"
    default-view="rows"
    :item-key="dutyKey"
    :trash="{ resource: 'duties', count: deletedCount ?? 0, active: isDeleted }"
    :row-muted="isInactive"
    :columns
    record-dates
    table-fixed
    :selectable="mergeMode"
    :quick-filters
    :search-placeholder="entityText('search', 'duty')"
    @row-action="(item, key) => onRowAction(key, item)"
    @quick-filter="toggleQuickFilter"
  >
    <template #actions>
      <Button
        v-if="canMerge && !isDeleted"
        variant="outline"
        :aria-pressed="mergeMode"
        @click="mergeMode = !mergeMode"
      >
        <Merge aria-hidden="true" />{{
          mergeMode ? $t('Atšaukti sujungimą') : $t('Sujungti pareigybes')
        }}
      </Button>
    </template>

    <template #row="{ item, actions: recordActions, view }">
      <CollectionRow
        :actions="view === 'preview' ? [] : recordActions"
        class="px-3 py-2.5 sm:px-4"
        data-slot="duty-collection-row"
        @select="(key) => onRowAction(key, item)"
      >
        <CollectionPrimaryCell
          :title="title(item)"
          :href="isDeleted ? undefined : route('duties.show', item.id)"
        >
          <span class="inline-flex items-baseline gap-1.5">
            <template v-if="isInactive(item)">
              <component
                :is="archivedStatus.icon"
                class="size-4 shrink-0 self-center"
                aria-hidden="true"
                data-slot="duty-inactive-mark"
              />
              <span class="sr-only">{{ $t(archivedStatus.label) }}:</span>
            </template>
            <InflectedDutyName :name="title(item)" />
          </span>
        </CollectionPrimaryCell>
        <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-xs text-muted-foreground">
          <InstitutionName
            v-if="institutionTitle(item) !== '—'"
            :name="institutionTitle(item)"
            :archived="item.institution?.is_active === false"
            :href="institutionHref(item)"
            :data-slot="institutionHref(item) ? 'duty-row-institution-link' : undefined"
          />
          <template v-for="fact in secondaryRowFacts(item)" :key="fact">
            <span v-if="item.institution?.id || institutionTitle(item) !== '—'" aria-hidden="true"
              >·</span
            >
            <span>{{ fact }}</span>
          </template>
        </p>
        <LastDutyMembers
          v-if="item.last_members?.length && view !== 'preview'"
          :members="item.last_members"
          class="mt-1"
        />
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell
        v-if="column.key === 'name'"
        :title="title(item)"
        :href="isDeleted ? undefined : route('duties.show', item.id)"
      >
        <span class="inline-flex items-baseline gap-1.5">
          <template v-if="isInactive(item)">
            <component
              :is="archivedStatus.icon"
              class="size-4 shrink-0 self-center"
              aria-hidden="true"
              data-slot="duty-inactive-mark"
            />
            <span class="sr-only">{{ $t(archivedStatus.label) }}:</span>
          </template>
          <InflectedDutyName :name="title(item)" />
        </span>
      </CollectionPrimaryCell>
      <InstitutionName
        v-else-if="column.key === 'institution'"
        :name="institutionTitle(item)"
        :archived="item.institution?.is_active === false"
        :href="institutionHref(item)"
        class="text-muted-foreground [&_[data-slot=institution-name-text]]:truncate"
        :data-slot="institutionHref(item) ? 'duty-cell-institution-link' : undefined"
      />
      <span v-else-if="column.key === 'email'" class="text-muted-foreground">{{
        item.email || '—'
      }}</span>
      <span v-else-if="column.key === 'types'" class="flex flex-wrap gap-1">
        <Badge
          v-for="type in item.types"
          :key="type.id"
          variant="secondary"
          class="max-w-full break-words whitespace-normal"
        >
          {{ titleOf(type.title) }}
        </Badge>
        <span v-if="!item.types?.length" class="text-muted-foreground">—</span>
      </span>
      <template v-else-if="column.key === 'occupancy'">
        <span
          v-if="isDeleted"
          class="tabular-nums"
          :class="
            !isInactive(item) && currentUsersCount(item) === 0
              ? 'text-status-attention'
              : 'text-muted-foreground'
          "
          data-slot="duty-occupancy-cell"
          >{{ occupancyLabel(item) }}</span
        >
        <DutyMembersSummary
          v-else
          :duty-id="String(item.id)"
          :current-count="currentUsersCount(item)"
          :total-count="totalUsersCount(item)"
        >
          <template
            v-if="currentUsersCount(item) === 0 || totalUsersCount(item) <= currentUsersCount(item)"
            #default
          >
            <span
              class="tabular-nums"
              :class="
                !isInactive(item) && currentUsersCount(item) === 0
                  ? 'text-status-attention'
                  : 'text-foreground'
              "
              data-slot="duty-occupancy-cell"
              >{{ occupancyLabel(item) }}</span
            >
            <!-- An empty duty still says so first, whoever held it before. -->
            <span
              v-if="totalUsersCount(item) > currentUsersCount(item)"
              class="text-muted-foreground"
            >
              · {{ $t(':count iš viso', { count: String(totalUsersCount(item)) }) }}
            </span>
          </template>
        </DutyMembersSummary>
        <LastDutyMembers
          v-if="item.last_members?.length"
          :members="item.last_members"
          stacked
          class="mt-1 flex"
        />
      </template>
    </template>

    <template #preview="{ item, actions: recordActions }">
      <DutyPreview :key="item.id" :duty="dutyPreviewFromRecord(item)">
        <template v-if="isInactive(item)" #status>
          <StatusBadge :status="archivedStatus" />
        </template>
        <template #actions>
          <CollectionRowActions
            :actions="recordActions"
            layout="preview"
            full-labels
            @select="(key) => onRowAction(key, item)"
          />
        </template>
      </DutyPreview>
    </template>

    <template #bulk-actions="{ selected }">
      <Button
        variant="brand"
        size="sm"
        :disabled="selected.length < 2"
        @click="mergeRecords = toMergeRecords(selected)"
      >
        <Merge aria-hidden="true" />{{ $t('common.merge') }}
      </Button>
    </template>

    <template #empty>
      <EmptyState
        :mode="isFiltered ? 'no-results' : 'empty'"
        :icon="DutyIcon"
        :title="isDeleted ? entityText('empty_trash', 'duty') : entityText('empty', 'duty')"
        :description="
          isDeleted ? undefined : $t('Sukurk pareigybę ir galėsi priskirti jos narius.')
        "
        :action-label="canCreate && !isDeleted ? entityText('new', 'duty') : undefined"
        @action="router.visit(route('duties.create'))"
      />
    </template>
  </CollectionPage>

  <MergeRecordsDialog
    :open="mergeRecords.length > 0"
    type="duties"
    :records="mergeRecords"
    :initial-target-id="mergeTargetId"
    :submit-url="route('duties.mergeDuties')"
    target-field="target_duty_id"
    source-field="source_duty_ids"
    @close="closeMerge"
    @merged="merged"
  />
  <ArchiveRecordDialog
    v-if="archiving"
    v-model:open="archiveOpen"
    entity="duties"
    :record-id="archiving.id"
    :name="title(archiving)"
    @archived="source.refresh()"
  />
  <UnarchiveConfirmDialog
    v-model:confirmation="unarchive.confirmation.value"
    @confirm="unarchive.confirm"
  />
  <CollectionConfirmAction
    :dialog="deleteActions.dialog.value"
    @confirm="deleteActions.confirm"
    @cancel="deleteActions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Archive, ArchiveRestore, Merge, Pencil, Trash2 } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, shallowRef } from 'vue';

import { ArchiveRecordDialog, UnarchiveConfirmDialog, useUnarchive } from '@/Components/Archive';
import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowActions, {
  type CollectionRowAction,
} from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import DutyMembersSummary from '@/Components/Duties/DutyMembersSummary.vue';
import { dutyPreviewFromRecord } from '@/Components/Duties/dutyPreview';
import DutyPreview from '@/Components/Duties/DutyPreview.vue';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import LastDutyMembers from '@/Components/Duties/LastDutyMembers.vue';
import { DutyIcon } from '@/Components/icons';
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import MergeRecordsDialog, { type MergeRecord } from '@/Components/Merge/MergeRecordsDialog.vue';
import { EmptyState, StatusBadge } from '@/Components/Patterns';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { useAdminNavigation } from '@/Composables/useAdminNavigation';
import { useDatabaseCollectionSource } from '@/Composables/useCollectionSource';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { archivedStatus } from '@/Constants/statusIcons';
import type { LastDutyMember } from '@/Types/DutyAssignment';
import { entityText } from '@/Utils/entityText';

interface Translation {
  lt?: string;
  en?: string;
}
type Duty = App.Entities.Duty & {
  name: Translation;
  email?: string | null;
  dutiables_count: number;
  current_users_count?: number;
  members_total?: number;
  last_members?: LastDutyMember[];
  can_update?: boolean;
  can_delete?: boolean;
  can_unarchive?: boolean;
  can_view_institution?: boolean;
  is_active?: boolean;
  institution?: {
    id: string | number;
    name?: Translation;
    is_active?: boolean;
    short_name?: Translation | null;
  } | null;
  types?: { id: string | number; title: Translation }[];
};

const props = defineProps<{
  duties: {
    data: Duty[];
    meta: { total: number; per_page: number; current_page: number; last_page: number };
  };
  deletedCount?: number;
  showDeleted?: boolean;
  dutyTypes: { id: number; title: Translation }[];
  mergePreset?: { target_id: string; duties: Duty[] } | null;
}>();
const isDeleted = computed(() => Boolean(props.showDeleted));
const canCreate = computed(() => Boolean(usePage().props.auth?.can?.create?.duty));
const canForceDelete = computed(() => Boolean(usePage().props.auth?.can?.forceDelete?.duty));
const { hasCollectionAction } = useAdminNavigation();
const canMerge = computed(() => hasCollectionAction('duties.index', 'merge'));
const mergeMode = ref(false);
const mergeRecords = ref<MergeRecord[]>([]);
const mergeTargetId = ref<string | null>(null);

const rowActions = (item: Duty): CollectionRowAction[] =>
  isDeleted.value
    ? deleteActions.rowActions(item, titleOf(item.name), true)
    : [
        {
          key: 'open',
          label: $t('common.open'),
          role: 'open' as const,
          primary: true,
          href: route('duties.show', item.id),
        },
        ...(item.can_update
          ? [
              {
                key: 'edit',
                role: 'edit' as const,
                label: $t('common.edit'),
                icon: Pencil,
                href: route('duties.edit', item.id),
              },
            ]
          : []),
        ...(item.can_update
          ? [
              {
                key: 'archive',
                group: 'change' as const,
                label: $t('archive.archive'),
                icon: Archive,
              },
            ]
          : []),
        ...(item.can_unarchive
          ? [
              {
                key: 'unarchive',
                group: 'work' as const,
                label: $t('archive.unarchive'),
                icon: ArchiveRestore,
              },
            ]
          : []),
        ...(item.can_delete
          ? [
              {
                key: `delete:${item.id}:${titleOf(item.name)}`,
                label: $t('common.delete'),
                icon: Trash2,
                destructive: true,
              },
            ]
          : []),
      ];

const source = useDatabaseCollectionSource<Duty>({
  endpoint: route('api.v1.admin.duties.index'),
  initial: {
    items: props.duties.data,
    total: props.duties.meta.total,
    perPage: props.duties.meta.per_page,
    currentPage: props.duties.meta.current_page,
    lastPage: props.duties.meta.last_page,
  },
  defaultSort: 'name:asc',
  sortOptions: () => [
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)') },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)') },
    { value: 'email:asc', label: $t('Pagal el. paštą (A–Z)') },
    { value: 'email:desc', label: $t('Pagal el. paštą (Z–A)') },
    { value: 'current_users_count:desc', label: $t('Daugiausia narių') },
    { value: 'current_users_count:asc', label: $t('Mažiausiai narių') },
    { value: 'created_at:asc', label: `${$t('Sukurta')} · ↑` },
    { value: 'created_at:desc', label: `${$t('Sukurta')} · ↓` },
    { value: 'updated_at:asc', label: `${$t('Atnaujinta')} · ↑` },
    { value: 'updated_at:desc', label: `${$t('Atnaujinta')} · ↓` },
  ],
  preserveUrlKeys: ['showDeleted'],
  defaultFilters: props.showDeleted || props.mergePreset ? undefined : { is_archived: '0' },
  facets: [
    {
      field: 'is_archived',
      label: $t('Būsena'),
      single: true,
      values: [
        { value: '0', label: $t('archive.live') },
        { value: '1', label: $t(archivedStatus.label) },
      ],
    },
    {
      field: 'data_quality',
      label: $t('Duomenų kokybė'),
      single: true,
      values: [
        { value: 'vacant', label: $t('Neužimtos') },
        { value: 'missing_en_name', label: $t('Trūksta EN pavadinimo') },
        { value: 'missing_lt_name', label: $t('Trūksta LT pavadinimo') },
        { value: 'duplicate_holders', label: $t('Pasikartojantys nariai') },
        // Only live duties are compared, so the trash has none to show.
        ...(isDeleted.value
          ? []
          : [{ value: 'possible_duplicates', label: $t('forms.duty_duplicate.filter') }]),
      ],
    },
    {
      field: 'history',
      get label() {
        return $t('Istorija');
      },
      single: true,
      values: [
        {
          value: 'any',
          get label() {
            return $t('Su istorija');
          },
        },
        {
          value: 'renamed',
          get label() {
            return $t('Pervadintos');
          },
        },
        {
          value: 'linked',
          get label() {
            return $t('dutiables.lineage.filter');
          },
        },
      ],
    },
    {
      field: 'duty_type_id',
      get label() {
        return $t('forms.duty_type_filter.label');
      },
      single: true,
      values: [
        {
          value: 'none',
          get label() {
            return $t('Be tipo');
          },
        },
        ...props.dutyTypes.map((type) => ({
          value: String(type.id),
          get label() {
            return getTranslatedValue(type.title);
          },
        })),
      ],
    },
  ],
});

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('Pareigybė'), sortField: 'name' },
  { key: 'institution', label: $t('Institucija'), class: 'w-52' },
  { key: 'email', label: $t('El. paštas'), class: 'w-52', sortField: 'email' },
  { key: 'types', label: $t('types.dutyType.title'), class: 'w-48', defaultHidden: true },
  { key: 'occupancy', label: $t('Nariai'), class: 'w-44', sortField: 'current_users_count' },
]);
const isInactive = (item: Duty) => item.is_active === false;
const currentUsersCount = (item: Duty) => item.current_users_count ?? 0;
const totalUsersCount = (item: Duty) => Math.max(item.members_total ?? 0, currentUsersCount(item));
const occupancyLabel = (item: Duty) => {
  const count = currentUsersCount(item);
  if (count === 0) return isInactive(item) ? '—' : $t('Neužimta');
  return $tChoice('dutiables.members_count', count, { count: String(count) });
};
const secondaryRowFacts = (item: Duty): string[] =>
  [item.email, item.types?.map((type) => titleOf(type.title)).join(', ')].filter(
    (fact): fact is string => Boolean(fact),
  );
const dutyKey = (duty: Duty) => String(duty.id);
const titleOf = (value: Translation | string | null | undefined) =>
  getTranslatedValue(value, undefined, '—');
const title = (duty: Duty) => titleOf(duty.name);
const institutionTitle = (duty: Duty) =>
  titleOf(duty.institution?.short_name || duty.institution?.name);
const institutionHref = (duty: Duty) =>
  duty.institution?.id && duty.can_view_institution
    ? route('institutions.show', duty.institution.id)
    : undefined;
const toMergeRecords = (duties: Duty[]): MergeRecord[] =>
  duties.map((duty) => ({ id: duty.id, label: title(duty), context: institutionTitle(duty) }));
const isFiltered = computed(
  () => source.query.value.trim() !== '' || source.activeFilterCount.value > 0,
);
const quickFilters = computed<CollectionQuickFilter[]>(() => [
  { id: 'vacant', label: $t('Neužimtos'), active: source.filters.value.data_quality === 'vacant' },
  {
    id: 'untyped',
    label: $t('Be tipo'),
    active: source.filters.value.duty_type_id === 'none',
  },
  {
    id: 'history',
    label: $t('Su istorija'),
    active: source.filters.value.history === 'any',
  },
  ...(isDeleted.value
    ? []
    : [
        {
          id: 'possible_duplicates',
          label: $t('forms.duty_duplicate.filter'),
          active: source.filters.value.data_quality === 'possible_duplicates',
          spotlight: {
            id: 'duty-duplicates-v1',
            title: $t('forms.duty_duplicate.filter'),
            description: $t('forms.duty_duplicate.filter_spotlight'),
          },
        },
      ]),
]);
function toggleQuickFilter(id: string): void {
  if (id === 'history') {
    source.setFilter('history', source.filters.value.history === 'any' ? undefined : 'any');
    return;
  }
  if (id === 'untyped') {
    source.setFilter(
      'duty_type_id',
      source.filters.value.duty_type_id === 'none' ? undefined : 'none',
    );
    return;
  }
  source.setFilter('data_quality', source.filters.value.data_quality === id ? undefined : id);
}
if (isDeleted.value && source.filters.value.data_quality === 'possible_duplicates') {
  source.setFilter('data_quality', undefined);
}
// Opened from the duplicate warning's "merge into this one" link.
if (props.mergePreset) {
  mergeRecords.value = toMergeRecords(props.mergePreset.duties);
  mergeTargetId.value = props.mergePreset.target_id;
}

function closeMerge(): void {
  mergeRecords.value = [];
  if (mergeTargetId.value === null) {
    return;
  }
  mergeTargetId.value = null;
  // Drop the link's parameters so a reload does not reopen the dialog.
  const url = new URL(window.location.href);
  ['merge', 'source', 'target'].forEach((key) => url.searchParams.delete(key));
  window.history.replaceState(window.history.state, '', url.toString());
}

function merged(): void {
  mergeRecords.value = [];
  mergeMode.value = false;
  source.refresh();
}

const deleteActions = useCollectionRecordActions<Duty>({
  source,
  routePrefix: 'duties',
  canForceDelete: () => canForceDelete.value,
});
const archiving = shallowRef<Duty | null>(null);
const archiveOpen = ref(false);
const unarchive = useUnarchive('duties', () => source.refresh());

function onRowAction(key: string, item: Duty): void {
  if (key === 'archive') {
    archiving.value = item;
    archiveOpen.value = true;
  } else if (key === 'unarchive') {
    unarchive.execute(item.id);
  } else {
    deleteActions.select(key);
  }
}
</script>
