<template>
  <CollectionPage
    :row-actions="(item) => openActions(item)"
    :source
    collection="agenda_items"
    :eyebrow="$t('shell.workspaces.atstovavimas.title')"
    :title="$t('Darbotvarkės klausimai')"
    default-view="rows"
    :item-key="(item) => String(item.id)"
    :columns
    record-dates
    table-fixed
    :search-placeholder="entityText('search', 'agendaItem')"
    @row-action="(_item, key) => collectionActions.select(key)"
  >
    <template #row="{ item, actions: recordActions, view }">
      <CollectionRow
        :actions="view === 'preview' ? [] : recordActions"
        class="px-3 py-3 sm:px-4"
        @select="(key) => collectionActions.select(key)"
      >
        <div class="min-w-0 flex-1">
          <CollectionPrimaryCell
            :match="item._searchMatch"
            :title-matches="item._searchTitleMatches"
            :title="item.title || $t('Be pavadinimo')"
            :href="route('agendaItems.show', item.id)"
            :sub="
              [item.meeting_title, getSearchTranslation(item, 'institution_name')]
                .filter(Boolean)
                .join(' · ')
            "
          />
          <AgendaItemTypeMark class="mt-1 text-xs" :type="item.type" />
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell
        v-if="column.key === 'title'"
        title-lines="wrap"
        :match="item._searchMatch"
        :title-matches="item._searchTitleMatches"
        :title="item.title || $t('Be pavadinimo')"
        :href="route('agendaItems.show', item.id)"
      />
      <AgendaItemTypeMark v-else-if="column.key === 'type'" :type="item.type" />
      <span v-else-if="column.key === 'meeting'">{{ item.meeting_title || '—' }}</span>
      <span v-else-if="column.key === 'institution'">{{
        getSearchTranslation(item, 'institution_name') || '—'
      }}</span>
    </template>

    <template #preview="{ item, actions: recordActions }">
      <AgendaItemPreview :key="item.id" :item>
        <template #actions>
          <CollectionRowActions
            :actions="recordActions"
            layout="preview"
            full-labels
            class="flex-wrap"
            @select="(key) => collectionActions.select(key)"
          />
        </template>
      </AgendaItemPreview>
    </template>

    <template #empty>
      <EmptyState mode="empty" :icon="AgendaItemIcon" :title="$t('Nėra darbotvarkės punktų')" />
    </template>
  </CollectionPage>
  <CollectionConfirmAction
    :dialog="collectionActions.dialog.value"
    @confirm="collectionActions.confirm"
    @cancel="collectionActions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { Trash2, Pencil } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import AgendaItemPreview from '@/Components/AgendaItems/AgendaItemPreview.vue';
import AgendaItemTypeMark from '@/Components/AgendaItems/AgendaItemTypeMark.vue';
import { agendaItemTypeOptions } from '@/Components/AgendaItems/agendaItemTypes';
import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import { collectionCopyLinkAction } from '@/Components/Collection/collectionCopyLinkAction';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionColumn } from '@/Components/Collection/types';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import { AgendaItemIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState } from '@/Components/Patterns';
import { useTypesenseCollectionSource } from '@/Composables/useCollectionSource';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import { getSearchTranslation } from '@/Composables/useTranslatedTitle';
import type { AgendaItemSearchResult } from '@/Search/core/types';
import { entityText } from '@/Utils/entityText';

const props = defineProps<{
  /** The user's own padaliniai: a first visit starts filtered to them. */
  defaultTenantShortnames: string[];
}>();

const source = useTypesenseCollectionSource<AgendaItemSearchResult>({
  collection: 'agenda_items',
  preserveUrlKeys: ['view', 'item'],
  defaultFilters: { tenant_shortnames: props.defaultTenantShortnames },
  valueLabel: (field, value) =>
    field === 'type'
      ? agendaItemTypeOptions().find((option) => option.value === value)?.label
      : undefined,
});

const columns: CollectionColumn[] = [
  { key: 'title', label: $t('Darbotvarkės klausimas'), class: 'w-80', sortField: 'title' },
  { key: 'type', label: $t('Tipas'), class: 'w-36' },
  { key: 'meeting', label: $t('Posėdis') },
  { key: 'institution', label: $t('Institucija'), class: 'w-48' },
];

const openActions = (item: AgendaItemSearchResult) => [
  {
    key: 'open',
    label: $t('common.open'),
    href: route('agendaItems.show', item.id),
    role: 'open' as const,
    primary: true,
  },
  collectionCopyLinkAction(route('agendaItems.show', item.id)),
  ...(rowAbilities.can(item.id, 'update')
    ? [
        {
          key: 'edit',
          label: $t('common.edit'),
          icon: Pencil,
          role: 'edit' as const,
          href: route('agendaItems.edit', { agendaItem: item.id, action: 'edit' }),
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

const rowAbilities = useRowAbilities('agenda_items', () =>
  source.items.value.map((item) => item.id),
);
const collectionActions = useCollectionRecordActions({
  source,
  deletePermanently: true,
  routePrefix: 'agendaItems',
  onMutated: (id) => rowAbilities.invalidate([id]),
});
</script>
