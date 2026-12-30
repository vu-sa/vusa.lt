<template>
  <CollectionPage
    v-model:selection="selection"
    :create-action="
      canCreate && !isTrash
        ? { label: entityText('new', 'institution'), href: route('institutions.create') }
        : undefined
    "
    :row-actions="(item) => actionsFor(item)"
    :source
    collection="institutions"
    :eyebrow
    :title="$t('Institucijos')"
    :lead="$t('VU SA ir VU organai, kuriuose dirba studentų atstovai.')"
    default-view="rows"
    :item-key="institutionKey"
    :columns
    record-dates
    table-fixed
    :row-muted="isInactive"
    :search-placeholder="entityText('search', 'institution')"
    :trash="{ resource: 'institutions', count: deletedCount, active: isTrash }"
    :quick-filters
    :selectable="!isTrash"
    @row-action="(item, key) => onRowAction(key, item)"
    @quick-filter="toggleQuickFilter"
  >
    <template #row="{ item, actions: recordActions, view }">
      <CollectionRow
        :actions="view === 'preview' ? [] : recordActions"
        class="px-3 py-2.5 sm:px-4"
        data-slot="institution-collection-row"
        @select="(key) => onRowAction(key, item)"
      >
        <InstitutionTitleCell
          :institution="item"
          :title="nameOf(item)"
          :inactive="isInactive(item)"
          :href="isTrash ? undefined : route('institutions.show', item.id)"
        />
        <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-xs text-muted-foreground">
          <template v-for="(part, index) in rowFacts(item)" :key="part">
            <span v-if="index > 0" aria-hidden="true">·</span>
            <span>{{ part }}</span>
          </template>
          <template v-if="isFollowed(item)">
            <span v-if="rowFacts(item).length > 0" aria-hidden="true">·</span>
            <span
              class="inline-flex items-center gap-1 text-foreground"
              data-slot="institution-followed"
            >
              <Eye class="size-3.5" aria-hidden="true" />
              {{ $t('Seki') }}
            </span>
          </template>
        </p>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <InstitutionTitleCell
        v-if="column.key === 'name'"
        :institution="item"
        :title="nameOf(item)"
        :inactive="isInactive(item)"
        :href="isTrash ? undefined : route('institutions.show', item.id)"
      >
        <template v-if="isFollowed(item)" #sub>
          <span class="inline-flex items-center gap-1">
            <Eye class="size-3.5" aria-hidden="true" />
            {{ $t('Seki') }}
          </span>
        </template>
      </InstitutionTitleCell>
      <template v-else-if="column.key === 'activity'">
        <StatusBadge v-if="activityStatus(item)" :status="activityStatus(item)!" />
        <template v-else> — </template>
      </template>
      <template v-else-if="column.key === 'tenant'">
        {{ item.tenant_shortname ?? '—' }}
      </template>
      <template v-else-if="column.key === 'types'">
        <span class="line-clamp-2">{{
          getSearchTranslations(item, 'type_titles').join(', ') || '—'
        }}</span>
      </template>
      <InstitutionMembersSummary
        v-else-if="column.key === 'members'"
        :institution-id="item.id"
        :current-count="item.current_user_names?.length ?? 0"
        :total-count="item.members_total ?? 0"
      />
    </template>

    <template #preview="{ item, actions: recordActions }">
      <InstitutionPreview :key="item.id" :institution="item" :trashed="isTrash">
        <template v-if="isInactive(item)" #status>
          <StatusBadge :status="archivedStatus" />
        </template>
        <template #actions>
          <CollectionRowActions
            :actions="previewTrashActions(recordActions)"
            layout="preview"
            full-labels
            @select="(key) => onRowAction(key, item)"
          />
        </template>
      </InstitutionPreview>
    </template>

    <template #bulk-actions="{ selected, clear }">
      <template v-if="canMerge">
        <Button
          variant="outline"
          voice="sentence"
          :disabled="selected.length < 2 || mergeBlockedReason(selected) !== null"
          @click="openMerge(selected)"
        >
          <Merge aria-hidden="true" />
          {{ $t('common.merge') }}
        </Button>
        <p
          v-if="mergeBlockedReason(selected)"
          role="status"
          class="max-w-72 text-xs text-muted-foreground"
          data-slot="merge-blocked"
        >
          {{ mergeBlockedReason(selected) }}
        </p>
      </template>
      <Button
        v-if="selected.some((item) => !isFollowed(item) && canFollow(item))"
        variant="outline"
        voice="sentence"
        :disabled="subscriptions.bulkLoading.value"
        @click="setFollowed(selected, true, clear)"
      >
        <Eye aria-hidden="true" />
        {{ $t('Sekti') }}
      </Button>
      <Button
        v-if="selected.some(isFollowed)"
        variant="outline"
        voice="sentence"
        :disabled="subscriptions.bulkLoading.value"
        @click="setFollowed(selected, false, clear)"
      >
        <EyeOff aria-hidden="true" />
        {{ $t('Nebesekti') }}
      </Button>
    </template>

    <template #empty>
      <EmptyState
        v-if="mineOnly && ownIds.size === 0"
        mode="no-results"
        :icon="InstitutionIcon"
        :title="$t('Neturi priskirtų institucijų')"
        :description="$t('Šiuo metu neturi priskirtų institucijų.')"
        :clear-label="$t('Rodyti visas institucijas')"
        @clear="toggleQuickFilter('mine')"
      />
      <EmptyState
        v-else-if="followedOnly && followedIds.size === 0"
        mode="no-results"
        :icon="Eye"
        :title="$t('Dar nieko neseki')"
        :description="
          $t('Pažymėk institucijas sąraše ir spausk „Sekti“ – jų posėdžiai atsiras tavo pradžioje.')
        "
        :clear-label="$t('Rodyti visas institucijas')"
        @clear="toggleQuickFilter('followed')"
      />
      <EmptyState
        v-else
        mode="empty"
        :icon="InstitutionIcon"
        :title="
          isTrash ? entityText('empty_trash', 'institution') : entityText('empty', 'institution')
        "
        :description="
          isTrash
            ? undefined
            : $t(
                'Čia atsiras VU SA ir VU organai. Sukūrusi instituciją, jos puslapyje pridėsi pareigybes ir narius.',
              )
        "
        :action-label="canCreate && !isTrash ? entityText('new', 'institution') : undefined"
        :action-href="canCreate && !isTrash ? route('institutions.create') : undefined"
      />
    </template>
  </CollectionPage>

  <MergeRecordsDialog
    :open="mergeRecords.length > 0"
    type="institutions"
    :records="mergeRecords"
    :keepable-ids="keepableMergeIds"
    :submit-url="route('institutions.mergeInstitutions')"
    target-field="target_institution_id"
    source-field="source_institution_ids"
    @close="mergeRecords = []"
    @merged="finishMerge"
  />
  <ArchiveRecordDialog
    v-if="archiving"
    v-model:open="archiveOpen"
    entity="institutions"
    :record-id="archiving.id"
    :name="nameOf(archiving)"
    @archived="archiveChanged(archiving.id, false)"
  />
  <UnarchiveConfirmDialog
    v-model:confirmation="unarchive.confirmation.value"
    @confirm="unarchive.confirm"
  />
  <CollectionConfirmAction
    :dialog="actions.dialog.value"
    @confirm="actions.confirm"
    @cancel="actions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
  Archive,
  ArchiveRestore,
  Trash2,
  Pencil,
  Eye,
  EyeOff,
  Calendar as CalendarIcon,
  ExternalLink,
  Merge,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { ArchiveRecordDialog, UnarchiveConfirmDialog, useUnarchive } from '@/Components/Archive';
import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowActions, {
  type CollectionRowAction,
} from '@/Components/Collection/CollectionRowActions.vue';
import { quickFilterLabel } from '@/Components/Collection/quickFilterLabel';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import {
  previewTrashActions,
  useCollectionRecordActions,
} from '@/Components/Collection/useCollectionRecordActions';
import { InstitutionIcon } from '@/Components/icons';
import InstitutionMembersSummary from '@/Components/Institutions/InstitutionMembersSummary.vue';
import InstitutionPreview from '@/Components/Institutions/InstitutionPreview.vue';
import InstitutionTitleCell from '@/Components/Institutions/InstitutionTitleCell.vue';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import MergeRecordsDialog, { type MergeRecord } from '@/Components/Merge/MergeRecordsDialog.vue';
import { EmptyState, StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { useActionWindow } from '@/Composables/useActionWindow';
import { useAdminNavigation } from '@/Composables/useAdminNavigation';
import {
  isTrashView,
  useTrashCollectionSource,
  useTypesenseCollectionSource,
  type CollectionSource,
} from '@/Composables/useCollectionSource';
import { useInstitutionSubscription } from '@/Composables/useInstitutionSubscription';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import { resolveTenantSubdomain } from '@/Composables/useTenantSubdomain';
import { getSearchTranslation, getSearchTranslations } from '@/Composables/useTranslatedTitle';
import { archivedStatus, institutionActivityStatuses, statusFor } from '@/Constants/statusIcons';
import { escapeFilterValue } from '@/Search/admin/Services/AdminSearchService';
import type { InstitutionSearchResult } from '@/Search/core/types';
import { entityText } from '@/Utils/entityText';
import { localizedRoute } from '@/Utils/LocalizedRoutes';

type InstitutionRow = InstitutionSearchResult & { force_delete_blocked_reason?: string | null };

const props = withDefaults(
  defineProps<{
    /** Soft-deleted institutions the viewer could restore. */
    deletedCount: number;
    /** Following is per user, so Typesense cannot filter on it; the ids become a filter instead. */
    followedInstitutionIds: string[];
    /** Institutions the user currently serves in (duty or secretary); drives `?mine=1`. */
    ownInstitutionIds?: string[];
    attentionInstitutionIds?: string[] | null;
    /** The user's own padaliniai: a first visit starts filtered to them. */
    defaultTenantShortnames: string[];
    /** Institution types whose meetings are public (MeetingSettings). */
    publicMeetingTypeIds: number[];
  }>(),
  {
    ownInstitutionIds: () => [],
    attentionInstitutionIds: null,
  },
);

const page = usePage();
const isTrash = isTrashView();
const canCreate = computed(() => Boolean(page.props.auth?.can?.create?.institution));
const canForceDelete = computed(() => Boolean(page.props.auth?.can?.forceDelete?.institution));

const { activeWorkspace, hasCollectionAction } = useAdminNavigation();
const eyebrow = computed(() =>
  $t(activeWorkspace.value?.label ?? 'shell.workspaces.atstovavimas.title'),
);

// --- Mano ir sekamos ---------------------------------------------------------------------------

const ownIds = computed(() => new Set(props.ownInstitutionIds.map(String)));
const attentionOnly = ref(props.attentionInstitutionIds != null);
const mineOnly = ref(
  !attentionOnly.value && new URLSearchParams(window.location.search).get('mine') === '1',
);
const followedIds = ref(new Set(props.followedInstitutionIds));
const followedOnly = ref(
  !attentionOnly.value &&
    !mineOnly.value &&
    new URLSearchParams(window.location.search).get('followed') === '1',
);
const selection = ref<string[]>([]);
const subscriptions = useInstitutionSubscription();
const canMerge = computed(() => !isTrash && hasCollectionAction('institutions.index', 'merge'));
const mergeRecords = ref<MergeRecord[]>([]);
const keepableMergeIds = ref<string[]>([]);

/** One kept institution and up to twenty merged into it, as MergeInstitutionsRequest allows. */
const MERGE_LIMIT = 21;

function mergeBlockedReason(records: InstitutionRow[]): string | null {
  if (records.length < 2) return null;
  if (records.every(isInactive)) return $t('institutions.merge.target_archived');
  const tenantIds = new Set(records.map((record) => record.tenant_id).filter((id) => id != null));
  if (tenantIds.size > 1) return $t('institutions.merge.tenant');
  return records.length > MERGE_LIMIT
    ? $t('institutions.merge.limit', { count: String(MERGE_LIMIT) })
    : null;
}

function openMerge(records: InstitutionRow[]): void {
  keepableMergeIds.value = records
    .filter((record) => !isInactive(record))
    .map((record) => record.id);
  mergeRecords.value = records.map((record) => ({
    id: record.id,
    label: nameOf(record),
    context: record.tenant_shortname ?? '',
  }));
}

function finishMerge(): void {
  mergeRecords.value = [];
  selection.value = [];
  source.refresh();
}

// Empty subsets still filter: an empty list is the honest answer, and `id:=[]` is not valid syntax.
const subsetFilter = computed(() => {
  if (!attentionOnly.value && !mineOnly.value && !followedOnly.value) {
    return undefined;
  }

  const ids = attentionOnly.value
    ? (props.attentionInstitutionIds ?? [])
    : [...(mineOnly.value ? ownIds.value : followedIds.value)];

  return `id:=[${ids.length > 0 ? ids.map(escapeFilterValue).join(',') : '__none__'}]`;
});

const quickFilters = computed<CollectionQuickFilter[]>(() =>
  isTrash
    ? []
    : [
        ...(attentionOnly.value
          ? [
              {
                id: 'attention',
                label: $t('visak.institution_summary.needs_attention'),
                active: true,
              },
            ]
          : []),
        ...(ownIds.value.size > 0 || mineOnly.value
          ? [
              {
                id: 'mine',
                label: quickFilterLabel($t('Mano institucijos'), ownIds.value.size),
                active: mineOnly.value,
              },
            ]
          : []),
        {
          id: 'followed',
          label: quickFilterLabel($t('Sekamos'), followedIds.value.size),
          active: followedOnly.value,
        },
      ],
);

function toggleQuickFilter(id: string): void {
  const nextMine = id === 'mine' ? !mineOnly.value : false;
  const nextFollowed = id === 'followed' ? !followedOnly.value : false;

  const url = new URL(window.location.href);
  if (nextMine) url.searchParams.set('mine', '1');
  else url.searchParams.delete('mine');
  if (nextFollowed) url.searchParams.set('followed', '1');
  else url.searchParams.delete('followed');
  url.searchParams.delete('pages');
  for (const key of ['attention', 'attention_tenants', 'attention_types'])
    url.searchParams.delete(key);
  window.history.replaceState(window.history.state, '', url.toString());

  selection.value = [];
  attentionOnly.value = false;
  mineOnly.value = nextMine;
  followedOnly.value = nextFollowed;

  // Mano and Sekamos span every unit, as a direct ?mine=1 visit does, so the default unit facet gives way.
  if (
    (nextMine || nextFollowed) &&
    liveSource &&
    isDefaultTenantFilter(liveSource.filters.value.tenant_shortname)
  ) {
    liveSource.setFilter('tenant_shortname', undefined);
  }
}

function isDefaultTenantFilter(value: unknown): boolean {
  const defaults = props.defaultTenantShortnames ?? [];
  const current = Array.isArray(value) ? value.map(String) : [];

  return (
    defaults.length > 0 &&
    current.length === defaults.length &&
    defaults.every((shortname) => current.includes(shortname))
  );
}

const isFollowed = (institution: InstitutionRow) => followedIds.value.has(String(institution.id));

function markFollowed(ids: string[], followed: boolean): void {
  const next = new Set(followedIds.value);
  ids.forEach((id) => (followed ? next.add(id) : next.delete(id)));
  followedIds.value = next;
}

async function toggleFollow(institution: InstitutionRow): Promise<void> {
  const id = String(institution.id);
  const followed = await subscriptions.toggleFollow(id, {
    is_followed: isFollowed(institution),
    is_duty_based: false,
  });
  markFollowed([id], followed);
}

async function setFollowed(
  institutions: InstitutionRow[],
  followed: boolean,
  clear: () => void,
): Promise<void> {
  const ids = institutions
    .filter(
      (institution) =>
        isFollowed(institution) !== followed && (!followed || canFollow(institution)),
    )
    .map((institution) => String(institution.id));

  if (await subscriptions.setFollowedMany(ids, followed)) {
    markFollowed(ids, followed);
    clear();
  }
}

// Built directly rather than through useTrashAwareSource: following needs the key's access scope.
const liveSource = isTrash
  ? null
  : useTypesenseCollectionSource<InstitutionRow>({
      collection: 'institutions',
      preserveUrlKeys: [
        'view',
        'item',
        'followed',
        'mine',
        'attention',
        'attention_tenants',
        'attention_types',
      ],
      explicitFilterKeys: ['attention'],
      baseFilterBy: subsetFilter,
      defaultFilters: attentionOnly.value
        ? undefined
        : {
            is_archived: ['false'],
            ...(mineOnly.value || followedOnly.value
              ? {}
              : { tenant_shortname: props.defaultTenantShortnames }),
          },
      valueLabel: (field, value) =>
        field === 'is_archived'
          ? $t(String(value) === 'true' ? archivedStatus.label : 'archive.live')
          : undefined,
    });
const source: CollectionSource<InstitutionRow> =
  liveSource ?? useTrashCollectionSource<InstitutionRow>('institutions');

/**
 * Following means hearing about the meetings, so it is offered where they are public or the user
 * reaches the institution in full — the client side of InstitutionPolicy::follow().
 */
function canFollow(institution: InstitutionRow): boolean {
  const scope = liveSource?.accessScope.value;

  return Boolean(
    scope &&
    (scope.isSuperAdmin ||
      (institution.type_ids ?? []).some((typeId) => props.publicMeetingTypeIds.includes(typeId)) ||
      (institution.tenant_id !== undefined &&
        scope.tenantIds.includes(Number(institution.tenant_id))) ||
      scope.institutionIds.includes(String(institution.id))),
  );
}

const actionWindow = useActionWindow();
const rowAbilities = useRowAbilities('institutions', () =>
  isTrash ? [] : source.items.value.map((item) => item.id),
);
const canRecordActivity = (institution: InstitutionRow) =>
  rowAbilities.can(institution.id, 'recordMeeting') ||
  rowAbilities.can(institution.id, 'reportActivity');

const actions = useCollectionRecordActions({
  source,
  routePrefix: 'institutions',
  onMutated: (id) => rowAbilities.invalidate([id]),
  canRestore: () => canCreate.value,
  canForceDelete: () => canForceDelete.value,
});

const institutionKey = (institution: InstitutionRow) => String(institution.id);
const nameOf = (institution: InstitutionRow) =>
  getSearchTranslation(institution, 'name').trim() ||
  `${$t('Be pavadinimo')} · ${institution.alias || institution.id}`;
const actionsFor = (institution: InstitutionRow): CollectionRowAction[] =>
  isTrash
    ? actions.rowActions(institution, nameOf(institution), true)
    : [
        {
          key: 'open',
          label: $t('common.open'),
          href: route('institutions.show', institution.id),
          role: 'open' as const,
          primary: true,
        },
        ...(rowAbilities.can(institution.id, 'update')
          ? [
              {
                key: 'edit',
                label: $t('common.edit'),
                icon: Pencil,
                role: 'edit' as const,
                href: route('institutions.edit', institution.id),
              },
            ]
          : []),
        ...(rowAbilities.can(institution.id, 'update')
          ? [
              {
                key: 'archive',
                group: 'change' as const,
                label: $t('archive.archive'),
                icon: Archive,
              },
            ]
          : []),
        ...(rowAbilities.can(institution.id, 'unarchive')
          ? [
              {
                key: 'unarchive',
                group: 'work' as const,
                label: $t('archive.unarchive'),
                icon: ArchiveRestore,
              },
            ]
          : []),
        ...(rowAbilities.can(institution.id, 'delete')
          ? [
              {
                key: `delete:${institution.id}:${nameOf(institution)}`,
                label: $t('common.delete'),
                icon: Trash2,
                destructive: true,
              },
            ]
          : []),
        ...(canRecordActivity(institution)
          ? [
              {
                key: 'activity',
                group: 'work' as const,
                label: $t('action_window.report.title'),
                icon: CalendarIcon,
              },
            ]
          : []),
        ...(isInactive(institution) || institution.is_public === false
          ? []
          : [
              {
                key: 'public',
                group: 'view' as const,
                label: $t('Atidaryti vusa.lt'),
                icon: ExternalLink,
                external: true,
                href: localizedRoute(
                  'contacts.institution',
                  {
                    institution: institution.id,
                    subdomain: resolveTenantSubdomain(institution.tenant_id),
                  },
                  page.props.app?.locale || 'lt',
                ),
              },
            ]),
        ...(isFollowed(institution)
          ? [{ key: 'follow', group: 'personal' as const, label: $t('Nebesekti'), icon: EyeOff }]
          : canFollow(institution)
            ? [{ key: 'follow', group: 'personal' as const, label: $t('Sekti'), icon: Eye }]
            : []),
      ];

function onRowAction(key: string, institution: InstitutionRow): void {
  if (key === 'activity' && canRecordActivity(institution)) {
    actionWindow.open({
      flow: 'institution.report',
      institution: {
        id: institution.id,
        name: nameOf(institution),
        isInternal: rowAbilities.can(institution.id, 'isInternal'),
      },
    });
    return;
  }
  if (key === 'archive') {
    archiving.value = institution;
    archiveOpen.value = true;
    return;
  }
  if (key === 'unarchive') {
    unarchive.execute(institution.id);
    return;
  }
  if (key === 'follow') {
    void toggleFollow(institution);
    return;
  }

  actions.select(key, institution.force_delete_blocked_reason);
}

const archiving = ref<InstitutionRow | null>(null);
const archiveOpen = ref(false);
const unarchive = useUnarchive('institutions', (id) => archiveChanged(id, true));

function archiveChanged(id: string | number, active: boolean): void {
  rowAbilities.invalidate([id]);
  source.patchItems(
    [String(id)],
    active ? { is_active: true } : { is_active: false, current_user_names: [] },
  );
  source.refresh();
}

const rowFacts = (item: InstitutionRow): string[] =>
  [
    item.tenant_shortname,
    ...getSearchTranslations(item, 'type_titles'),
    item.current_user_names?.length
      ? $t('Narių: :count', { count: String(item.current_user_names.length) })
      : null,
  ].filter((part): part is string => Boolean(part));

const isInactive = (item: InstitutionRow) => item.is_active === false || item.is_active === 0;

// A closed institution owes no meetings, so "Vėluoja" would be a false alarm.
const activityStatus = (item: InstitutionRow) =>
  isInactive(item) ? null : statusFor(institutionActivityStatuses, item.activity_status);

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('Institucija'), sortField: 'name_lt' },
  { key: 'tenant', label: $t('forms.fields.tenant'), class: 'w-28' },
  { key: 'activity', label: $t('Veiklos būklė'), class: 'w-40' },
  { key: 'types', label: $t('Tipas'), class: 'w-48', defaultHidden: true },
  { key: 'members', label: $t('Nariai'), class: 'w-40' },
]);
</script>
