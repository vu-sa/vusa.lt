<template>
  <CollectionPage
    :row-actions="item => rowActions(item)"
    :source
    collection="problemCategories"
    :eyebrow="$t('shell.workspaces.atstovavimas.title')"
    :title="$t('shell.sections.problemu_kategorijos')"
    :lead="$t('Kategorijos bendros visiems padaliniams: pagal jas filtruojamos problemos.')"
    default-view="table"
    :item-key="categoryKey"
    :columns
    table-fixed
    actions-width="w-40"
    table-min-width="min-w-[52rem]"
    :search-placeholder="$t('Ieškoti kategorijų')"
    @row-action="(item, key) => selectRowAction(key, item)"
  >
    <template #actions>
      <Button variant="brand" @click="openSheet()">
        <Plus aria-hidden="true" />
        {{ $t('Nauja kategorija') }}
      </Button>
    </template>

    <template #row="{ item, actions: recordActions, view }">
      <CollectionRow
        :spotlight="item === source?.items.value[0]"
        :actions="view === 'preview' ? [] : recordActions"
        :class="ROW_PADDING_CLASS"
        @select="key => selectRowAction(key, item)"
      >
        <CollectionPrimaryCell class="flex-1" :title="title(item)" clickable @open="openSheet(item)">
          <template #sub>
            <Link
              v-if="view !== 'preview' && item.visible_problems_count > 0"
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
      <CollectionPrimaryCell v-if="column.key === 'name'" :title="title(item)" clickable @open="openSheet(item)" />
      <span v-else-if="column.key === 'description'" class="text-muted-foreground">{{ description(item) || '—' }}</span>
      <template v-else-if="column.key === 'visible_problems_count'">
        <Link
          v-if="item.visible_problems_count > 0"
          :href="route('problems.index', { category: item.id })"
          class="font-medium tabular-nums text-brand underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
          data-testid="category-problems-link"
        >
          {{ item.visible_problems_count }}
        </Link>
        <span v-else class="tabular-nums text-muted-foreground" data-testid="category-problems-zero">0</span>
      </template>
      <span v-else-if="column.key === 'created_at' || column.key === 'updated_at'" class="tabular-nums">{{ formatRecordDate(item[column.key]) }}</span>
    </template>

    <template #preview="{ item, actions: recordActions }">
      <ProblemCategoryPreview :key="item.id" :category="item">
        <template #actions>
          <CollectionRowActions
            :actions="recordActions"
            layout="preview"
            full-labels
            @select="key => selectRowAction(key, item)"
          />
        </template>
      </ProblemCategoryPreview>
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
    :confirm-label="$t('Ištrinti')"
    destructive
    @update:open="!$event && (toDelete = null)"
    @confirm="remove"
  />
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref, toRef } from 'vue';

import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import type { CollectionColumn } from '@/Components/Collection/types';
import { CategoryIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { ConfirmDialog, EmptyState } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { useLocalCollectionSource } from '@/Composables/useCollectionSource';
import { useCreateSheetLink } from '@/Composables/useCreateSheetLink';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import ProblemCategoryPreview from '@/Features/Admin/ProblemCategories/ProblemCategoryPreview.vue';
import ProblemCategorySheetForm from '@/Features/Admin/ProblemCategories/ProblemCategorySheetForm.vue';
import type { ProblemCategoryInput } from '@/Features/Admin/ProblemCategories/ProblemCategorySheetForm.vue';
import { formatRecordDate } from '@/Utils/dateTime';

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
  searchText: category => [category.name.lt, category.name.en, category.description?.lt, category.description?.en],
  defaultSort: 'name:asc',
  sortOptions: () => [
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)'), by: category => title(category) },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)'), by: category => title(category) },
    { value: 'visible_problems_count:desc', label: $t('Dažniausiai naudojamos'), by: category => category.visible_problems_count },
    { value: 'visible_problems_count:asc', label: $t('Rečiausiai naudojamos'), by: category => category.visible_problems_count },
    { value: 'created_at:desc', label: $t('Naujausios pirmiausia'), by: item => item.created_at ?? '' },
    { value: 'created_at:asc', label: $t('Seniausios pirmiausia'), by: item => item.created_at ?? '' },
    { value: 'updated_at:desc', label: $t('Paskutiniai atnaujinti'), by: item => item.updated_at ?? '' },
    { value: 'updated_at:asc', label: $t('Seniausios atnaujintos'), by: item => item.updated_at ?? '' },
  ],
});

// A category in use (including trashed problems) cannot be deleted (`ProblemCategoryController::destroy`).
const rowActions = (category: Category): CollectionRowAction[] => [
  { key: 'edit', role: 'edit' as const, label: $t('Redaguoti'), icon: Pencil },
  ...(props.abilities.delete && category.problems_count === 0
    ? [{ key: 'delete', label: $t('Ištrinti'), icon: Trash2, destructive: true }]
    : []),
];

function selectRowAction(key: string, category: Category): void {
  if (key === 'edit') openSheet(category);
  if (key === 'delete') toDelete.value = category;
}

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('Kategorija'), sortField: 'name' },
  { key: 'description', label: $t('Aprašymas'), class: 'w-64' },
  { key: 'visible_problems_count', label: $tChoice('entities.problem.model', 2), class: 'w-28', sortField: 'visible_problems_count' },
  { key: 'created_at', label: $t('Sukurta'), class: 'w-36', defaultHidden: true, sortField: 'created_at' },
  { key: 'updated_at', label: $t('Atnaujinta'), class: 'w-36', defaultHidden: true, sortField: 'updated_at' },
]);

const sheetOpen = useCreateSheetLink(true);
const editing = ref<Category | null>(null);
const toDelete = ref<Category | null>(null);

const categoryKey = (category: Category) => String(category.id);
const title = (category: Category) => getTranslatedValue(category.name, undefined, '—');
const description = (category: Category) => getTranslatedValue(category.description);
const usage = (category: Category) => `${category.visible_problems_count} ${$tChoice('entities.problem.model', category.visible_problems_count)}`;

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
