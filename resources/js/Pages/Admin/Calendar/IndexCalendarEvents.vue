<template>
  <CollectionPage
    :row-actions="item => actionsFor(item)"
    :source
    collection="calendar"
    :eyebrow
    :title="$t('Renginiai')"
    :lead="isTrash
      ? $t('Ištrinti renginiai. Atkurk tai, ko dar reikia.')
      : $t('Visi kalendoriaus renginiai. Juodraščiai matomi tik čia, kol jų nepaskelbsi.')"
    default-view="table"
    :item-key="eventKey"
    :columns
    table-fixed
    actions-width="w-44"
    table-min-width="min-w-[56rem]"
    :quick-filters
    :trash="{ resource: 'calendar', count: deletedCount, active: isTrash }"
    :search-placeholder="$t('Ieškoti renginių')"
    @row-action="(item, key) => select(key, item)"
    @quick-filter="id => source.toggleFilter(id, 'true')"
  >
    <template #actions>
      <Button v-if="canCreate && !isTrash" as-child variant="brand" size="lg">
        <Link :href="route('calendar.create')">
          <Plus aria-hidden="true" />
          {{ $t('Naujas renginys') }}
        </Link>
      </Button>
    </template>

    <template #row="{ item, actions: recordActions, view }">
      <CollectionRow :actions="view === 'preview' ? [] : recordActions" :spotlight="item === source?.items.value[0]" class="px-3 py-2.5 sm:px-4" @select="key => select(key, item)">
        <template v-if="view !== 'preview'" #lead>
          <CollectionStatusIcon :status="item.is_draft ? contentStatuses.draft : contentStatuses.published" />
        </template>
        <div class="flex items-start justify-between gap-3">
          <CollectionPrimaryCell :title="titleOf(item)" :clickable="view === 'preview'" :href="isTrash || !rowAbilities.can(item.id, 'update') ? undefined : route('calendar.edit', item.id)" />
        </div>
        <p class="mt-0.5 text-xs text-muted-foreground">
          {{ [dateOf(item), item.tenant?.shortname].filter(Boolean).join(' · ') }}
        </p>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell
        v-if="column.key === 'title'"
        title-lines="wrap"
        :title="titleOf(item)"
        :href="isTrash || !rowAbilities.can(item.id, 'update') ? undefined : route('calendar.edit', item.id)"
        :sub="item.tenant?.shortname"
      />
      <span v-else-if="column.key === 'date'" class="tabular-nums text-muted-foreground">{{ dateOf(item) }}</span>
      <NativeSelect
        v-else-if="column.key === 'type' && rowAbilities.can(item.id, 'update') && !isTrash"
        size="sm"
        class="w-full text-xs"
        :aria-label="$t('Renginio tipas')"
        :model-value="item.event_type_id == null ? 'none' : String(item.event_type_id)"
        :options="eventTypeOptions"
        @update:model-value="value => updateType(item, String(value))"
      />
      <span v-else-if="column.key === 'type'" class="text-muted-foreground">{{ eventTypeOf(item) }}</span>
      <CollectionStatusMenu
        v-else-if="column.key === 'status'"
        :status="item.is_draft ? contentStatuses.draft : contentStatuses.published"
        :model-value="item.is_draft ? 'draft' : 'published'"
        :options="statusOptions"
        :editable="rowAbilities.can(item.id, 'update') && !isTrash"
        @update:model-value="value => updateEvent(item, { is_draft: value === 'draft' })"
      />
      <ContentViewsCell v-else-if="column.key === 'views'" :state="contentViews.stateOf(item.id)" />
      <span v-else-if="column.key === 'created_at' || column.key === 'updated_at'" class="tabular-nums">{{ formatRecordDate(item[column.key]) }}</span>
    </template>

    <template #preview="{ item, actions: recordActions }">
      <CalendarEventPreview :key="item.id" :event="calendarEventPreviewFromRecord(item)" :trashed="isTrash">
        <template #status>
          <CollectionStatusMenu
            :status="item.is_draft ? contentStatuses.draft : contentStatuses.published"
            :model-value="item.is_draft ? 'draft' : 'published'"
            :options="statusOptions"
            :editable="rowAbilities.can(item.id, 'update') && !isTrash"
            @update:model-value="value => updateEvent(item, { is_draft: value === 'draft' })"
          />
        </template>
        <template #actions>
          <CollectionRowActions :actions="recordActions" layout="preview" full-labels @select="key => select(key, item)" />
        </template>
      </CalendarEventPreview>
    </template>

    <template #empty>
      <EmptyState
        mode="empty"
        :icon="CalendarIcon"
        :title="isTrash ? $t('Ištrintų renginių nėra') : $t('Renginių dar nėra')"
        :description="isTrash ? undefined : $t('Renginys atsiras viešame kalendoriuje, kai jį paskelbsi.')"
        :action-label="canCreate && !isTrash ? $t('Naujas renginys') : undefined"
        :action-href="canCreate && !isTrash ? route('calendar.create') : undefined"
      />
    </template>
  </CollectionPage>

  <CollectionConfirmAction :dialog="actions.dialog.value" @confirm="actions.confirm" @cancel="actions.pending.value = null" />
</template>

<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { Plus } from '@lucide/vue';
import { computed } from 'vue';

import CalendarEventPreview from '@/Components/Calendar/CalendarEventPreview.vue';
import { calendarEventPreviewFromRecord } from '@/Components/Calendar/calendarEventPreview';
import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionStatusIcon from '@/Components/Collection/CollectionStatusIcon.vue';
import CollectionStatusMenu from '@/Components/Collection/CollectionStatusMenu.vue';
import { quickFilterLabel } from '@/Components/Collection/quickFilterLabel';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import { CalendarIcon } from '@/Components/icons';
import ContentViewsCell from '@/Components/Analytics/ContentViewsCell.vue';
import { useContentViews } from '@/Components/Analytics/useContentViews';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { contentStatuses } from '@/Constants/statusIcons';
import { NativeSelect } from '@/Components/ui/native-select';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import { isTrashView, useDatabaseCollectionSource, type DatabaseFacetDefinition } from '@/Composables/useCollectionSource';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { formatDateTime, formatRecordDate } from '@/Utils/dateTime';

type EventRow = App.Entities.Calendar & { force_delete_blocked_reason?: string | null };

const props = defineProps<{
  calendar: {
    data: EventRow[];
    meta: { total: number; current_page: number; per_page: number; last_page: number };
  };
  eventTypes: App.Entities.EventType[];
  deletedCount: number;
}>();

const page = usePage();
const isTrash = isTrashView();
const canCreate = computed(() => Boolean(page.props.auth?.can?.create?.calendar));
const canForceDelete = computed(() => Boolean(page.props.auth?.can?.forceDelete?.calendar));

const eyebrow = computed(() => $t('shell.workspaces.svetaine.title'));

const eventTypeOptions = computed(() => [
  { value: 'none', label: $t('Be tipo') },
  ...props.eventTypes.map(type => ({
    value: String(type.id),
    label: getTranslatedValue(type.name),
  })),
]);

const statusOptions = [
  { value: 'published', status: contentStatuses.published },
  { value: 'draft', status: contentStatuses.draft },
];

const facets: DatabaseFacetDefinition[] = [
  {
    field: 'event_type_id',
    label: $t('Renginio tipas'),
    values: props.eventTypes.map(type => ({ value: String(type.id), label: getTranslatedValue(type.name) })),
  },
  {
    field: 'is_draft',
    label: $t('Būsena'),
    values: [
      { value: '0', label: $t('Paskelbta') },
      { value: '1', label: $t('Juodraštis') },
    ],
  },
  { field: 'untyped', label: $t('Be tipo'), single: true, values: [{ value: 'true', label: $t('Taip') }] },
];

const source = useDatabaseCollectionSource<EventRow>({
  endpoint: route('api.v1.admin.calendar.index'),
  initial: {
    items: props.calendar.data,
    total: props.calendar.meta.total,
    perPage: props.calendar.meta.per_page,
    currentPage: props.calendar.meta.current_page,
    lastPage: props.calendar.meta.last_page,
  },
  defaultSort: 'date:desc',
  sortOptions: () => [
    { value: 'updated_at:desc', label: `${$t('Atnaujinta')} ↓` },
    { value: 'updated_at:asc', label: `${$t('Atnaujinta')} ↑` },
    { value: 'created_at:asc', label: `${$t('Sukurta')} ↑` },
    { value: 'date:desc', label: $t('Naujausi pirmi') },
    { value: 'date:asc', label: $t('Seniausi pirmi') },
    { value: 'title:asc', label: $t('Pagal pavadinimą (A–Z)') },
    { value: 'title:desc', label: $t('Pagal pavadinimą (Z–A)') },
    { value: 'created_at:desc', label: $t('Neseniai sukurti') },
  ],
  preserveUrlKeys: ['showDeleted'],
  facets,
});

const quickFilters = computed<CollectionQuickFilter[]>(() => (isTrash
  ? []
  : [{ id: 'untyped', label: quickFilterLabel($t('Be tipo'), source.facets?.value.find(facet => facet.field === 'untyped')?.values.find(option => option.value === 'true')?.count ?? 0), active: source.filters.value.untyped === 'true' }]));

const rowAbilities = useRowAbilities('calendar', () => isTrash ? [] : source.items.value.map(item => item.id));

const actions = useCollectionRecordActions({
  source,
  canEdit: item => rowAbilities.can(item.id, 'update'),
  routePrefix: 'calendar',
  canDuplicate: () => canCreate.value,
  canDelete: () => canCreate.value,
  canRestore: () => canCreate.value,
  canForceDelete: () => canForceDelete.value,
});

const eventKey = (item: EventRow) => String(item.id);
const titleOf = (item: EventRow) => getTranslatedValue(item.title) || $t('Be pavadinimo');
const eventTypeOf = (item: EventRow) => (item.event_type ? getTranslatedValue(item.event_type.name) : $t('Be tipo'));
const dateOf = (item: EventRow) => (item.date ? formatDateTime(item.date) : '—');

const actionsFor = (item: EventRow) => actions.rowActions(item, titleOf(item), isTrash);

function select(key: string, item: EventRow): void {
  actions.select(key, item.force_delete_blocked_reason);
}

function updateEvent(item: EventRow, patch: Partial<EventRow>): void {
  const undo = source.patchItems([String(item.id)], patch);
  router.patch(route('calendar.updateIndex', item.id), patch, {
    preserveScroll: true,
    preserveState: true,
    onError: undo,
  });
}

function updateType(item: EventRow, value: string): void {
  const eventType = props.eventTypes.find(type => String(type.id) === value);
  updateEvent(item, { event_type_id: eventType?.id ?? null, event_type: eventType });
}

// Loads only for rendered cells (the column starts hidden); trash rows have no public page to count.
const contentViews = useContentViews('calendar', () => !isTrash);

const columns = computed<CollectionColumn[]>(() => [
  { key: 'title', label: $t('Renginys'), class: 'w-72', sortField: 'title' },
  { key: 'date', label: $t('Data'), class: 'w-48', sortField: 'date' },
  { key: 'type', label: $t('Renginio tipas'), class: 'w-44' },
  { key: 'status', label: $t('Būsena'), class: 'w-36' },
  ...(isTrash ? [] : [{ key: 'views', label: $t('analytics.views_column'), class: 'w-24 text-right', defaultHidden: true }]),
  { key: 'created_at', label: $t('Sukurta'), class: 'w-36', sortField: 'created_at', defaultHidden: true },
  { key: 'updated_at', label: $t('Atnaujinta'), class: 'w-36', sortField: 'updated_at', defaultHidden: true },
]);
</script>
