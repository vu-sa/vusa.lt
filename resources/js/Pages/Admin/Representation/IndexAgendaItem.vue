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
    :selectable="source.items.value.some(canApplyTemplate)"
    :can-select="canApplyTemplate"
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

    <template #bulk-actions="{ selected, clear }">
      <Button variant="brand" size="sm" @click="openTemplates(selected, clear)">
        <ClipboardList aria-hidden="true" />{{ $t('agenda_templates.ui.apply') }}
      </Button>
    </template>

    <template #empty>
      <EmptyState mode="empty" :icon="AgendaItemIcon" :title="$t('Nėra darbotvarkės punktų')" />
    </template>
  </CollectionPage>
  <ApplyTemplateSheet
    :open="templateItems.length > 0"
    :items="templateItems"
    :schemas="agendaTemplates"
    @update:open="(open) => !open && closeTemplates()"
    @saved="onTemplateSaved"
  />
  <CollectionConfirmAction
    :dialog="collectionActions.dialog.value"
    @confirm="collectionActions.confirm"
    @cancel="collectionActions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { ClipboardList, Trash2, Pencil } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import AgendaItemPreview from '@/Components/AgendaItems/AgendaItemPreview.vue';
import AgendaItemTypeMark from '@/Components/AgendaItems/AgendaItemTypeMark.vue';
import { agendaItemTypeOptions } from '@/Components/AgendaItems/agendaItemTypes';
import type { AgendaTemplateSchema } from '@/Components/AgendaItems/agendaTemplates';
import ApplyTemplateSheet, {
  type TemplateCandidate,
} from '@/Components/AgendaItems/ApplyTemplateSheet.vue';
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
import { Button } from '@/Components/ui/button';
import { useTypesenseCollectionSource } from '@/Composables/useCollectionSource';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import { getSearchTranslation } from '@/Composables/useTranslatedTitle';
import type { AgendaItemSearchResult } from '@/Search/core/types';
import { entityText } from '@/Utils/entityText';

const props = defineProps<{
  /** The user's own padaliniai: a first visit starts filtered to them. */
  defaultTenantShortnames: string[];
  agendaTemplates: AgendaTemplateSchema[];
  institutionTypes: Array<{ id: number; title: string; templates: string[] }>;
}>();

const source = useTypesenseCollectionSource<AgendaItemSearchResult>({
  collection: 'agenda_items',
  preserveUrlKeys: ['view', 'item'],
  defaultFilters: { tenant_shortnames: props.defaultTenantShortnames },
  localFacetSearch: ['institution_type_ids', 'template'],
  valueLabel: (field, value) => {
    if (field === 'type') {
      return agendaItemTypeOptions().find((option) => option.value === value)?.label;
    }
    if (field === 'template') {
      return value === 'none'
        ? $t('agenda_templates.ui.none')
        : props.agendaTemplates.find((schema) => schema.key === value)?.label;
    }
    if (field === 'institution_type_ids') {
      return props.institutionTypes.find((type) => String(type.id) === value)?.title;
    }
    return undefined;
  },
});

const offeredTemplates = (item: AgendaItemSearchResult) => [
  ...new Set(
    props.institutionTypes
      .filter((type) => item.institution_type_ids?.includes(type.id))
      .flatMap((type) => type.templates),
  ),
];
const canApplyTemplate = (item: AgendaItemSearchResult) =>
  item.template === 'none' &&
  item.type !== 'break' &&
  offeredTemplates(item).length > 0 &&
  rowAbilities.can(item.id, 'update');

const templateItems = ref<TemplateCandidate[]>([]);
let clearSelection = () => {};
let anySaved = false;

const openTemplates = (selected: AgendaItemSearchResult[], clear: () => void) => {
  clearSelection = clear;
  anySaved = false;
  templateItems.value = selected.map((item) => ({
    id: item.id,
    title: item.title,
    meeting_title: item.meeting_title,
    institution: getSearchTranslation(item, 'institution_name') || undefined,
    templates: offeredTemplates(item),
  }));
};

const onTemplateSaved = (id: string, template: string) => {
  anySaved = true;
  const filtered = source.filters.value.template;
  if (Array.isArray(filtered) && filtered.length > 0 && !filtered.includes(template)) {
    source.hideItems([id]);
  } else {
    source.patchItems([id], { template });
  }
};

const closeTemplates = () => {
  templateItems.value = [];
  if (!anySaved) return;
  clearSelection();
  // The new titles are made on the server.
  source.refresh();
};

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
