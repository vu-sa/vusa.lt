<template>
  <CollectionPage
    :create-action="
      canCreate ? { label: $t('Nauja kategorija'), onClick: () => openSheet() } : undefined
    "
    :row-actions="() => rowActions"
    :source
    collection="resourceCategories"
    :title="$t('Išteklių kategorijos')"
    default-view="table"
    :item-key="categoryKey"
    :columns
    compact
    table-fixed
    :search-placeholder="$t('Ieškoti kategorijų')"
    @row-action="(item, key) => selectRowAction(key, item)"
  >
    <template #row="{ item, actions: recordActions }">
      <CollectionRow
        :actions="recordActions"
        class="px-3 py-3 sm:px-4"
        @select="(key) => selectRowAction(key, item)"
      >
        <template v-if="item.icon" #lead>
          <Icon
            :icon="`fluent:${item.icon}`"
            class="size-5 text-muted-foreground"
            aria-hidden="true"
          />
        </template>
        <div class="min-w-0 flex-1">
          <button
            v-if="canUpdate"
            type="button"
            class="block max-w-full text-left font-medium hover:text-brand"
            @click="openSheet(item)"
          >
            {{ title(item) }}
          </button>
          <span v-else class="block font-medium">{{ title(item) }}</span>
          <p v-if="description(item)" class="mt-0.5 truncate text-sm text-muted-foreground">
            {{ description(item) }}
          </p>
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <button
        v-if="column.key === 'name' && canUpdate"
        type="button"
        class="inline-flex items-center gap-2 font-medium hover:text-brand"
        @click="openSheet(item)"
      >
        <Icon
          v-if="item.icon"
          :icon="`fluent:${item.icon}`"
          class="size-4 text-muted-foreground"
          aria-hidden="true"
        />
        {{ title(item) }}
      </button>
      <span v-else-if="column.key === 'name'" class="font-medium">{{ title(item) }}</span>
      <span v-else-if="column.key === 'description'" class="text-muted-foreground">{{
        description(item) || '—'
      }}</span>
    </template>

    <template #empty>
      <EmptyState
        mode="empty"
        :icon="CategoryIcon"
        :title="$t('Kategorijų dar nėra')"
        :description="$t('Sukurk kategoriją, kad panašūs ištekliai atsidurtų vienoje vietoje.')"
        :action-label="canCreate ? $t('Nauja kategorija') : undefined"
        @action="openSheet()"
      />
    </template>
  </CollectionPage>

  <ResourceCategorySheetForm v-model:open="sheetOpen" :category="editing" @saved="editing = null" />

  <ConfirmDialog
    :open="toDelete !== null"
    :title="$t('Ištrinti kategoriją?')"
    :description="$t('Ištekliai šioje kategorijoje liks be kategorijos.')"
    :confirm-label="$t('common.delete')"
    destructive
    @update:open="!$event && (toDelete = null)"
    @confirm="remove"
  />
</template>

<script setup lang="ts">
import { Icon } from '@iconify/vue';
import { router, usePage } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, toRef } from 'vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionColumn } from '@/Components/Collection/types';
import { CategoryIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { ConfirmDialog, EmptyState } from '@/Components/Patterns';
import { useLocalCollectionSource } from '@/Composables/useCollectionSource';
import { useCreateSheetLink } from '@/Composables/useCreateSheetLink';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import ResourceCategorySheetForm from '@/Features/Admin/ResourceCategories/ResourceCategorySheetForm.vue';

interface Translation {
  lt?: string;
  en?: string;
}
interface Category {
  id: number;
  name: Translation;
  description?: Translation | null;
  icon: string | null;
  created_at?: string | null;
  updated_at?: string | null;
}

const props = defineProps<{
  abilities: { update: boolean; delete: boolean };
  resourceCategories: Category[];
}>();

const canCreate = computed(() => Boolean(usePage().props.auth?.can?.create?.resource));
const canUpdate = computed(() => props.abilities.update);
const canDelete = computed(() => props.abilities.delete);
const rowActions = computed<CollectionRowAction[]>(() => [
  ...(canUpdate.value
    ? [{ key: 'edit', role: 'edit' as const, label: $t('common.edit'), icon: Pencil }]
    : []),
  ...(canDelete.value
    ? [{ key: 'delete', label: $t('common.delete'), icon: Trash2, destructive: true }]
    : []),
]);

function selectRowAction(key: string, item: Category): void {
  if (key === 'edit') openSheet(item);
  if (key === 'delete') toDelete.value = item;
}

const sheetOpen = useCreateSheetLink(canCreate.value);
const editing = ref<Category | null>(null);
const toDelete = ref<Category | null>(null);

const categoryKey = (category: Category) => String(category.id);
const title = (category: Category) => category.name.lt || category.name.en || '—';
const description = (category: Category) =>
  category.description?.lt || category.description?.en || '';

const source = useLocalCollectionSource<Category>({
  items: toRef(props, 'resourceCategories'),
  searchText: (category) => [
    getTranslatedValue(category.name, 'lt'),
    getTranslatedValue(category.name, 'en'),
  ],
  defaultSort: 'name:asc',
  sortOptions: () => [
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)'), by: title },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)'), by: title },
  ],
});

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('Kategorija'), sortField: 'name' },
  { key: 'description', label: $t('Aprašymas'), class: 'w-64' },
]);

function openSheet(category: Category | null = null): void {
  editing.value = category;
  sheetOpen.value = true;
}

function remove(): void {
  if (!toDelete.value) {
    return;
  }

  const { id } = toDelete.value;
  toDelete.value = null;

  router.delete(route('resourceCategories.destroy', id), { preserveScroll: true });
}
</script>
