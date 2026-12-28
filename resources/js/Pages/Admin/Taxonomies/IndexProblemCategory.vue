<template>
  <CollectionPage
    :create-action="{ label: $t('Nauja kategorija'), onClick: () => openSheet() }"
    :row-actions="(item) => rowActions(item)"
    :source
    collection="problemCategories"
    :eyebrow="$t('shell.workspaces.atstovavimas.title')"
    :title="$t('shell.sections.problemu_kategorijos')"
    :lead="$t('Kategorijos bendros visiems padaliniams: pagal jas filtruojamos problemos.')"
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
        :class="ROW_PADDING_CLASS"
        @select="(key) => selectRowAction(key, item)"
      >
        <CollectionPrimaryCell
          class="flex-1"
          :title="title(item)"
          clickable
          @open="openSheet(item)"
        >
          <template #sub>
            <Link
              v-if="item.visible_problems_count > 0"
              :href="route('problems.index', { category: item.id })"
              class="tabular-nums underline-offset-4 hover:text-brand hover:underline"
              data-testid="category-row-problems-link"
            >
              {{ usage(item) }}
            </Link>
            <span v-else class="tabular-nums">{{ usage(item) }}</span>
            <template v-if="description(item)">
              <span aria-hidden="true"> · </span>{{ description(item) }}
            </template>
          </template>
        </CollectionPrimaryCell>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell
        v-if="column.key === 'name'"
        :title="title(item)"
        clickable
        @open="openSheet(item)"
      />
      <span v-else-if="column.key === 'description'" class="text-muted-foreground">{{
        description(item) || '—'
      }}</span>
      <template v-else-if="column.key === 'visible_problems_count'">
        <Link
          v-if="item.visible_problems_count > 0"
          :href="route('problems.index', { category: item.id })"
          class="font-medium text-brand tabular-nums underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
          data-testid="category-problems-link"
        >
          {{ item.visible_problems_count }}
        </Link>
        <span v-else class="text-muted-foreground tabular-nums" data-testid="category-problems-zero"
          >0</span
        >
      </template>
    </template>

    <template #empty>
      <EmptyState
        mode="empty"
        :icon="CategoryIcon"
        :title="$t('Kategorijų dar nėra')"
        :description="$t('Sukurk kategoriją, kad panašias problemas būtų lengva rasti.')"
        :action-label="$t('Nauja kategorija')"
        @action="openSheet()"
      />
    </template>
  </CollectionPage>

  <ProblemCategorySheetForm v-model:open="sheetOpen" :category="editing" @saved="editing = null" />

  <ConfirmDialog
    :open="toDelete !== null"
    :title="$t('Ištrinti kategoriją?')"
    :description="$t('Kategorija nepriskirta nė vienai problemai.')"
    :confirm-label="$t('common.delete')"
    destructive
    @update:open="!$event && (toDelete = null)"
    @confirm="remove"
  />
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, toRef } from 'vue';

import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import type { CollectionColumn } from '@/Components/Collection/types';
import { CategoryIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { ConfirmDialog, EmptyState } from '@/Components/Patterns';
import { useLocalCollectionSource } from '@/Composables/useCollectionSource';
import { useCreateSheetLink } from '@/Composables/useCreateSheetLink';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import ProblemCategorySheetForm from '@/Features/Admin/ProblemCategories/ProblemCategorySheetForm.vue';
import type { ProblemCategoryInput } from '@/Features/Admin/ProblemCategories/ProblemCategorySheetForm.vue';

interface Category extends ProblemCategoryInput {
  id: number;
  slug: string;
  /** Includes trashed problems: guards deletion (`ProblemCategoryController::destroy`). */
  problems_count: number;
  /** Non-trashed problems shown in the UI, sort and filter link. */
  visible_problems_count: number;
  created_at: string | null;
  updated_at: string | null;
}

const props = defineProps<{
  problemCategories: Category[];
  abilities: { delete: boolean };
}>();

const source = useLocalCollectionSource<Category>({
  items: toRef(props, 'problemCategories'),
  searchText: (category) => [
    category.name.lt,
    category.name.en,
    category.description?.lt,
    category.description?.en,
  ],
  defaultSort: 'name:asc',
  sortOptions: () => [
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)'), by: (category) => title(category) },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)'), by: (category) => title(category) },
    {
      value: 'visible_problems_count:desc',
      label: $t('Dažniausiai naudojamos'),
      by: (category) => category.visible_problems_count,
    },
    {
      value: 'visible_problems_count:asc',
      label: $t('Rečiausiai naudojamos'),
      by: (category) => category.visible_problems_count,
    },
  ],
});

// A category in use (including trashed problems) cannot be deleted (`ProblemCategoryController::destroy`).
const rowActions = (category: Category): CollectionRowAction[] => [
  { key: 'edit', role: 'edit' as const, label: $t('common.edit'), icon: Pencil },
  ...(props.abilities.delete && category.problems_count === 0
    ? [{ key: 'delete', label: $t('common.delete'), icon: Trash2, destructive: true }]
    : []),
];

function selectRowAction(key: string, category: Category): void {
  if (key === 'edit') openSheet(category);
  if (key === 'delete') toDelete.value = category;
}

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('Kategorija'), sortField: 'name' },
  { key: 'description', label: $t('Aprašymas'), class: 'w-64' },
  {
    key: 'visible_problems_count',
    label: $tChoice('entities.problem.model', 2),
    class: 'w-28',
    sortField: 'visible_problems_count',
  },
]);

const sheetOpen = useCreateSheetLink(true);
const editing = ref<Category | null>(null);
const toDelete = ref<Category | null>(null);

const categoryKey = (category: Category) => String(category.id);
const title = (category: Category) => getTranslatedValue(category.name, undefined, '—');
const description = (category: Category) => getTranslatedValue(category.description);
const usage = (category: Category) =>
  `${category.visible_problems_count} ${$tChoice('entities.problem.model', category.visible_problems_count)}`;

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

  router.delete(route('problemCategories.destroy', id), { preserveScroll: true });
}
</script>
