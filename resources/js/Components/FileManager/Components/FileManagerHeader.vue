<template>
  <div
    :class="[
      '@container/toolbar z-20 border-b border-border u-panel-ground',
      besideSidebar ? 'lg:rounded-tr-lg' : 'rounded-t-lg',
      sticky && 'sticky top-[var(--shell-chrome-height,0px)]',
    ]"
    data-slot="file-manager-toolbar"
  >
    <!-- Laid out by the toolbar's own width: the file selector is a dialog, far narrower than its window. -->
    <div class="flex flex-wrap items-center gap-2 p-3">
      <SearchField
        ref="searchInput"
        size="sm"
        :model-value="search"
        :placeholder="entityText('search', 'file')"
        :clear-label="$t('common.clear_search')"
        :loading="searching"
        class="flex-1 basis-32 @3xl/toolbar:max-w-md"
        @update:model-value="$emit('update:search', $event)"
        @keydown.escape.stop="$emit('update:search', '')"
      />

      <Button
        v-if="showUploadToggle"
        :variant="isUploadMode ? 'outline' : 'brand'"
        voice="sentence"
        size="sm"
        class="text-sm @3xl/toolbar:order-last"
        @click="$emit('update:isUploadMode', !isUploadMode)"
      >
        <component :is="isUploadMode ? LayoutGrid : Upload" class="size-4" aria-hidden="true" />
        {{ isUploadMode ? $t('files.ui.browse') : $t('files.ui.upload') }}
      </Button>

      <div class="flex w-full items-center gap-2 @3xl/toolbar:ml-auto @3xl/toolbar:w-auto">
        <TypeFilterMenu
          :model-value="typeFilter"
          :counts="typeCounts"
          :total-count
          @update:model-value="$emit('update:typeFilter', $event)"
        />

        <DropdownMenu>
          <DropdownMenuTrigger as-child>
            <button
              type="button"
              :class="controlVariants({ size: 'md', voice: 'sentence', active: false })"
              :title="activeSortLabel"
            >
              <ArrowUpDown class="size-4" aria-hidden="true" />
              <span class="sr-only @md/toolbar:not-sr-only">{{ activeSortLabel }}</span>
            </button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" class="w-56">
            <DropdownMenuItem
              v-for="option in sortOptions"
              :key="`${option.key}:${option.dir}`"
              class="justify-between"
              @select="$emit('update:sort', option.key, option.dir)"
            >
              {{ option.label }}
              <Check
                v-if="option.key === sortKey && option.dir === sortDir"
                class="size-4 text-brand"
                aria-hidden="true"
              />
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>

        <CollectionViewToggle
          :model-value="viewMode"
          :views="['cards', 'table']"
          size="md"
          class="ml-auto"
          @update:model-value="$emit('update:viewMode', $event as FileViewMode)"
        />
      </div>
    </div>

    <div class="flex min-h-11 items-center gap-2 border-t border-border bg-(--inset) px-3">
      <nav
        :aria-label="$t('files.ui.path')"
        class="flex min-w-0 flex-1 flex-wrap items-center gap-0.5 text-sm"
      >
        <PathBreadcrumb
          v-if="!title"
          :crumbs="breadcrumbParts"
          :root-label="$t('files.ui.root')"
          :root-path="ROOT_PATH"
          @navigate="$emit('navigateToPath', $event)"
        />
        <span v-else class="truncate px-1.5 font-semibold text-foreground">{{ title }}</span>
      </nav>
      <button
        v-if="search.trim() !== ''"
        type="button"
        :aria-pressed="searchEverywhere"
        :class="controlVariants({ size: 'sm', voice: 'sentence', active: searchEverywhere })"
        :title="$t('files.ui.search_everywhere_hint')"
        @click="$emit('update:searchEverywhere', !searchEverywhere)"
      >
        <FolderTree class="size-4" aria-hidden="true" />
        {{ $t('files.ui.search_everywhere') }}
      </button>
      <span
        v-if="search.trim() !== '' || typeFilter !== 'all'"
        class="shrink-0 text-xs text-muted-foreground tabular-nums"
      >
        {{ $t('files.ui.found_count', { count: String(resultCount) }) }}
      </span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ArrowUpDown, Check, FolderTree, LayoutGrid, Upload } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import CollectionViewToggle from '@/Components/Collection/CollectionViewToggle.vue';
import SearchField from '@/Components/Shared/SearchField.vue';
import { Button } from '@/Components/ui/button';
import { controlVariants } from '@/Components/ui/control';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { entityText } from '@/Utils/entityText';

import type { FileViewMode, SortDir, SortKey, TypeFilter } from '../types';
import { relativeToRoot, ROOT_PATH } from '../utils';
import PathBreadcrumb from './PathBreadcrumb.vue';
import TypeFilterMenu from './TypeFilterMenu.vue';

const props = withDefaults(
  defineProps<{
    path: string;
    /** Which corners of the panel the toolbar meets. */
    besideSidebar?: boolean;
    search: string;
    searchEverywhere?: boolean;
    searching?: boolean;
    isUploadMode?: boolean;
    showUploadToggle?: boolean;
    typeFilter?: TypeFilter;
    typeCounts?: Partial<Record<TypeFilter, number>>;
    totalCount?: number;
    sortKey?: SortKey;
    sortDir?: SortDir;
    viewMode?: FileViewMode;
    resultCount?: number;
    /** Replaces the breadcrumb (a search across folders). */
    title?: string;
    sticky?: boolean;
  }>(),
  {
    typeFilter: 'all',
    typeCounts: () => ({}),
    totalCount: 0,
    sortKey: 'name',
    sortDir: 'asc',
    viewMode: 'cards',
    resultCount: 0,
    title: undefined,
  },
);

defineEmits<{
  'update:search': [value: string];
  'update:searchEverywhere': [value: boolean];
  'update:typeFilter': [value: TypeFilter];
  'update:sort': [key: SortKey, dir: SortDir];
  'update:viewMode': [value: FileViewMode];
  'update:isUploadMode': [value: boolean];
  navigateToPath: [path: string];
}>();

const searchInput = ref<InstanceType<typeof SearchField> | null>(null);

defineExpose({
  focusSearch: () => searchInput.value?.focus(),
});

const sortOptions = computed<{ key: SortKey; dir: SortDir; label: string }[]>(() => [
  { key: 'name', dir: 'asc', label: $t('files.sort.name_asc') },
  { key: 'name', dir: 'desc', label: $t('files.sort.name_desc') },
  { key: 'modified', dir: 'desc', label: $t('files.sort.modified_desc') },
  { key: 'modified', dir: 'asc', label: $t('files.sort.modified_asc') },
  { key: 'size', dir: 'desc', label: $t('files.sort.size_desc') },
  { key: 'size', dir: 'asc', label: $t('files.sort.size_asc') },
]);

const activeSortLabel = computed(
  () =>
    sortOptions.value.find((option) => option.key === props.sortKey && option.dir === props.sortDir)
      ?.label ?? $t('files.sort.name_asc'),
);

const breadcrumbParts = computed(() => {
  const parts = relativeToRoot(props.path).split('/').filter(Boolean);

  return parts.map((part, index) => ({
    name: part,
    path: `${ROOT_PATH}/${parts.slice(0, index + 1).join('/')}`,
  }));
});
</script>
