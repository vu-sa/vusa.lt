<template>
  <CollectionPage
    :create-action="
      canCreate && !isTrash
        ? {
            label: $t('Fiksuoti posėdį'),
            onClick: () => actionWindow.open({ flow: 'meeting.create' }),
          }
        : undefined
    "
    :row-actions="(item) => actionsFor(item)"
    :source
    collection="meetings"
    :eyebrow
    :title="$t('Posėdžiai')"
    default-view="rows"
    :item-key="meetingKey"
    :quick-filters
    :columns
    table-fixed
    :pinned-items="pinnedMeetings"
    :search-placeholder="entityText('search', 'meeting')"
    :trash="{ resource: 'meetings', count: deletedCount, active: isTrash }"
    @row-action="(item, key) => actions.select(key)"
    @quick-filter="toggleQuickFilter"
  >
    <template #row="{ item, actions: recordActions, pinned, view }">
      <CollectionRow
        v-if="isTrash"
        :actions="recordActions"
        class="px-3 py-2.5 sm:px-4"
        @select="(key) => actions.select(key)"
      >
        <CollectionPrimaryCell
          :match="item._searchMatch"
          :title-matches="item._searchTitleMatches"
          :title="item.title"
          :title-lines="2"
          :sub="getSearchTranslation(item, 'institution_name')"
        />
        <p class="mt-0.5 text-xs text-muted-foreground tabular-nums">
          {{ formatDate(new Date((item.start_time ?? 0) * 1000)) }}
        </p>
      </CollectionRow>
      <MeetingCollectionRow
        v-else
        :meeting="item"
        :actions="view === 'preview' ? [] : recordActions"
        :compact="view === 'preview'"
        :pinned
        @select="(key) => actions.select(key)"
      />
    </template>

    <template #cell="{ item, column }">
      <MeetingCollectionCell :item :column :linkless="isTrash" />
    </template>

    <template #preview="{ item, actions: recordActions }">
      <MeetingPreview :key="item.id" :meeting="item" :trashed="isTrash">
        <template #actions>
          <CollectionRowActions
            :actions="previewTrashActions(recordActions)"
            layout="preview"
            full-labels
            @select="(key) => actions.select(key)"
          />
        </template>
      </MeetingPreview>
    </template>

    <template #empty>
      <EmptyState
        mode="empty"
        :icon="MeetingIcon"
        :title="isTrash ? entityText('empty_trash', 'meeting') : entityText('empty', 'meeting')"
        :description="
          isTrash
            ? undefined
            : $t(
                'Čia atsiras institucijų posėdžiai. Užfiksuok pirmąjį — užtenka institucijos ir datos, likusį gali papildyti vėliau.',
              )
        "
        :action-label="canCreate && !isTrash ? $t('Fiksuoti posėdį') : undefined"
        @action="actionWindow.open({ flow: 'meeting.create' })"
      />
    </template>
  </CollectionPage>

  <CollectionConfirmAction
    :dialog="actions.dialog.value"
    @confirm="actions.confirm"
    @cancel="actions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { RotateCcw, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import { collectionCopyLinkAction } from '@/Components/Collection/collectionCopyLinkAction';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import { previewTrashActions } from '@/Components/Collection/useCollectionRecordActions';
import { MeetingIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import {
  meetingColumns,
  meetingKey,
  meetingValueLabel,
  useMeetingRowActions,
} from '@/Components/Meetings/meetingCollection';
import MeetingCollectionCell from '@/Components/Meetings/MeetingCollectionCell.vue';
import MeetingCollectionRow from '@/Components/Meetings/MeetingCollectionRow.vue';
import MeetingPreview from '@/Components/Meetings/MeetingPreview.vue';
import { EmptyState } from '@/Components/Patterns';
import { useActionWindow } from '@/Composables/useActionWindow';
import {
  isTrashView,
  useTrashCollectionSource,
  useTypesenseCollectionSource,
  type CollectionSource,
} from '@/Composables/useCollectionSource';
import { getSearchTranslation } from '@/Composables/useTranslatedTitle';
import type { MeetingSearchResult } from '@/Search/core/types';
import { formatDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

const props = defineProps<{
  /** Soft-deleted meetings the viewer could restore. */
  deletedCount: number;
  /** Meetings the user changed moments ago, until the search index reflects them (O1). */
  recentlyChanged: MeetingSearchResult[];
  /** The user's own padaliniai: a first visit starts filtered to them. */
  defaultTenantShortnames: string[];
}>();

const page = usePage();
const actionWindow = useActionWindow();
const isTrash = isTrashView();
const canCreate = computed(() => Boolean(page.props.auth?.can?.create?.meeting));

const eyebrow = computed(() => $t('shell.workspaces.atstovavimas.title'));

// Built directly rather than through useTrashAwareSource: the quick filters need the scoped
// key's own institutions, which only the live source knows.
const liveSource = isTrash
  ? null
  : useTypesenseCollectionSource<MeetingSearchResult>({
      collection: 'meetings',
      preserveUrlKeys: ['view', 'item'],
      defaultFilters: { tenant_shortnames: props.defaultTenantShortnames },
      collapsedChips: { institution_ids: $t('Mano institucijos') },
      valueLabel: meetingValueLabel,
    });
const source: CollectionSource<MeetingSearchResult> =
  liveSource ?? useTrashCollectionSource<MeetingSearchResult>('meetings');

const { actions, actionsFor: liveActionsFor } = useMeetingRowActions(source, () =>
  isTrash ? [] : [...source.items.value, ...props.recentlyChanged].map((item) => item.id),
);
type MeetingRow = MeetingSearchResult & { abilities?: { restore: boolean; forceDelete: boolean } };

const actionsFor = (meeting: MeetingRow) =>
  isTrash
    ? [
        ...(meeting.abilities?.restore
          ? [
              {
                key: `restore:${meeting.id}:${meeting.title}`,
                label: $t('common.restore'),
                icon: RotateCcw,
                primary: !meeting.abilities?.forceDelete,
              },
            ]
          : []),
        ...(meeting.abilities?.forceDelete
          ? [
              {
                key: `forceDelete:${meeting.id}:${meeting.title}`,
                label: $t('trash.delete_forever'),
                icon: Trash2,
                destructive: true,
              },
            ]
          : []),
      ]
    : [...liveActionsFor(meeting), collectionCopyLinkAction(route('meetings.show', meeting.id))];

const columns = computed<CollectionColumn[]>(() => meetingColumns());

// --- Quick filters (.ai/rules/js-pages-admin.md) ---------------------------------------------

const currentYear = new Date().getFullYear();

const asList = (value: unknown): string[] => (Array.isArray(value) ? value.map(String) : []);

const quickFilters = computed<CollectionQuickFilter[]>(() => {
  if (!liveSource) {
    return [];
  }

  const filters = liveSource.filters.value;
  const mine = liveSource.directInstitutionIds.value;
  const chosenInstitutions = asList(filters.institution_ids);

  return [
    ...(mine.length > 0
      ? [
          {
            id: 'mine',
            label: $t('Mano institucijos'),
            active:
              chosenInstitutions.length === mine.length &&
              mine.every((id) => chosenInstitutions.includes(id)),
          },
        ]
      : []),
    {
      id: 'no_votes',
      label: $t('Neužpildyti'),
      active: asList(filters.completion_status).includes('incomplete'),
    },
    {
      id: 'this_year',
      label: $t('Šie metai'),
      active: asList(filters.year).includes(String(currentYear)),
    },
  ];
});

function toggleQuickFilter(id: string): void {
  const active = quickFilters.value.find((filter) => filter.id === id)?.active ?? false;

  if (id === 'mine') {
    source.setFilter(
      'institution_ids',
      active ? undefined : liveSource?.directInstitutionIds.value,
    );
  } else if (id === 'no_votes') {
    source.toggleFilter('completion_status', 'incomplete');
  } else if (id === 'this_year') {
    source.toggleFilter('year', String(currentYear));
  }
}

// A pinned change would contradict an active search or filter, so it only shows on the plain list.
const pinnedMeetings = computed(() =>
  !isTrash && source.query.value.trim() === '' && source.activeFilterCount.value === 0
    ? props.recentlyChanged
    : [],
);
</script>
