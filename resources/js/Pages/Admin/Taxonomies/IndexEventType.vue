<template>
  <CollectionPage
    :create-action="
      canCreate && !isDeleted
        ? { label: entityText('new', 'eventType'), onClick: () => openSheet() }
        : undefined
    "
    :row-actions
    :source
    collection="eventTypes"
    :eyebrow="$t('shell.workspaces.svetaine.title')"
    :title="$t('Renginių tipai')"
    default-view="table"
    :item-key="eventTypeKey"
    :trash="{ resource: 'eventTypes', count: deletedCount ?? 0, active: isDeleted }"
    :columns
    compact
    :row-muted="(item) => !item.is_active"
    table-fixed
    :search-placeholder="entityText('search', 'eventType')"
    @row-action="(item, key) => selectRowAction(key, item)"
  >
    <template #actions>
      <Button
        v-if="canUpdate && !isDeleted && reorderableEventTypes.length > 1"
        variant="outline"
        voice="sentence"
        data-testid="reorder-event-types"
        @click="reorderOpen = true"
      >
        <ArrowDownUp aria-hidden="true" />
        {{ $t('Keisti tvarką') }}
      </Button>
    </template>

    <template #row="{ item, actions: recordActions }">
      <CollectionRow
        :actions="recordActions"
        class="px-3 py-2.5 sm:px-4"
        @select="(key) => selectRowAction(key, item)"
      >
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2">
            <component
              :is="operatingStatuses.inactive.icon"
              v-if="!item.is_active"
              class="size-4 shrink-0 text-muted-foreground"
              aria-hidden="true"
            />
            <span v-if="!item.is_active" class="sr-only">{{ $t('Neaktyvus') }}:</span>
            <button
              v-if="canUpdate && !isDeleted"
              type="button"
              data-collection-open
              class="truncate text-left font-medium hover:text-brand"
              @click="openSheet(item)"
            >
              {{ title(item) }}
            </button>
            <span v-else class="truncate font-medium">{{ title(item) }}</span>
          </div>
          <p class="mt-0.5 truncate text-xs text-muted-foreground">
            {{ item.slug }}
          </p>
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <div v-if="column.key === 'name'" class="flex min-w-0 items-center gap-2">
        <component
          :is="operatingStatuses.inactive.icon"
          v-if="!item.is_active"
          class="size-4 shrink-0 text-muted-foreground"
          aria-hidden="true"
        />
        <span v-if="!item.is_active" class="sr-only">{{ $t('Neaktyvus') }}:</span>
        <button
          v-if="canUpdate && !isDeleted"
          type="button"
          data-collection-open
          class="block truncate text-left font-medium hover:text-brand"
          @click="openSheet(item)"
        >
          {{ title(item) }}
        </button>
        <span v-else class="block truncate font-medium text-muted-foreground">
          {{ title(item) }}
        </span>
      </div>

      <span v-else-if="column.key === 'slug'" class="font-mono text-sm text-muted-foreground">
        {{ item.slug }}
      </span>
    </template>

    <template #empty>
      <EmptyState
        mode="empty"
        :icon="CalendarIcon"
        :title="
          isDeleted ? entityText('empty_trash', 'eventType') : entityText('empty', 'eventType')
        "
        :description="isDeleted ? undefined : $t('Sukurk renginio tipą renginiams grupuoti.')"
        :action-label="canCreate && !isDeleted ? entityText('new', 'eventType') : undefined"
        @action="openSheet()"
      />
    </template>
  </CollectionPage>

  <EventTypeSheetForm v-model:open="sheetOpen" :event-type="editing" @saved="editing = null" />

  <EventTypeReorderSheet v-model:open="reorderOpen" :event-types="reorderableEventTypes" />
  <CollectionConfirmAction
    :dialog="deleteActions.dialog.value"
    @confirm="deleteActions.confirm"
    @cancel="deleteActions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ArrowDownUp } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, toRef } from 'vue';

import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionColumn } from '@/Components/Collection/types';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import { CalendarIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { isTrashView, useLocalCollectionSource } from '@/Composables/useCollectionSource';
import { useCreateSheetLink } from '@/Composables/useCreateSheetLink';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { operatingStatuses } from '@/Constants/statusIcons';
import EventTypeReorderSheet, {
  type ReorderableEventType,
} from '@/Features/Admin/EventTypes/EventTypeReorderSheet.vue';
import EventTypeSheetForm from '@/Features/Admin/EventTypes/EventTypeSheetForm.vue';
import { entityText } from '@/Utils/entityText';

interface EventTypeRow {
  id: number;
  name: { lt: string; en: string };
  slug: string;
  description?: { lt?: string; en?: string } | null;
  is_active: boolean | number;
  sort_order: number;
  created_at?: string | null;
  updated_at?: string | null;
  force_delete_blocked_reason?: string | null;
}

const props = defineProps<{
  abilities: { update: boolean; delete: boolean; restore: boolean };
  eventTypes: EventTypeRow[];
  deletedCount?: number;
}>();

const isDeleted = isTrashView();
const deletedCount = computed(() => props.deletedCount ?? 0);

const canCreate = computed(() => Boolean(usePage().props.auth?.can?.create?.eventType));
const canUpdate = computed(() => props.abilities.update);
const canDelete = computed(() => props.abilities.delete);
const canRestore = computed(() => props.abilities.restore);
const canForceDelete = computed(() => Boolean(usePage().props.auth?.can?.forceDelete?.eventType));
const rowActions = (item: EventTypeRow): CollectionRowAction[] =>
  deleteActions.rowActions(item, title(item), isDeleted);

function selectRowAction(key: string, item: EventTypeRow): void {
  if (key.startsWith('edit:')) openSheet(item);
  else deleteActions.select(key, item.force_delete_blocked_reason);
}

const sheetOpen = useCreateSheetLink(canCreate.value && !isDeleted);
const reorderOpen = ref(false);
const editing = ref<EventTypeRow | null>(null);
const reorderableEventTypes = computed<ReorderableEventType[]>(() => props.eventTypes);

const eventTypeKey = (item: EventTypeRow) => String(item.id);

const title = (item: EventTypeRow) => {
  if (typeof item.name === 'object' && item.name !== null) {
    return item.name.lt || item.name.en || '—';
  }
  return String(item.name ?? '—');
};

const source = useLocalCollectionSource<EventTypeRow>({
  items: toRef(props, 'eventTypes'),
  searchText: (item) => [
    getTranslatedValue(item.name, 'lt'),
    getTranslatedValue(item.name, 'en'),
    item.slug,
  ],
  defaultSort: 'sort_order:asc',
  sortOptions: () => [
    { value: 'sort_order:asc', label: $t('Pagal rikiavimo tvarką'), by: (item) => item.sort_order },
    {
      value: 'sort_order:desc',
      label: $t('Pagal rikiavimo tvarką (atvirkščiai)'),
      by: (item) => item.sort_order,
    },
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)'), by: title },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)'), by: title },
  ],
  facets: [
    {
      field: 'is_active',
      label: $t('Būsena'),
      get: (item) => (item.is_active ? '1' : '0'),
      valueLabel: (value) => (value === '1' ? $t('Aktyvus') : $t('Neaktyvus')),
    },
  ],
});

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('forms.fields.title'), sortField: 'name' },
  { key: 'slug', label: 'Slug', class: 'w-48' },
]);

function openSheet(item: EventTypeRow | null = null): void {
  editing.value = item;
  sheetOpen.value = true;
}

const deleteActions = useCollectionRecordActions<EventTypeRow>({
  source,
  routePrefix: 'eventTypes',
  editInPlace: true,
  canEdit: () => canUpdate.value,
  canDelete: () => canDelete.value,
  canRestore: () => canRestore.value,
  canForceDelete: () => canForceDelete.value,
});
</script>
