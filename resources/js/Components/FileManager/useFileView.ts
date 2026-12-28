import { useFuse } from '@vueuse/integrations/useFuse';
import { computed, ref, watch } from 'vue';

import { getFileKind } from '@/Utils/fileIcons';

import type {
  DirectoryEntry,
  FileEntry,
  FileManagerViewState,
  SortDir,
  SortKey,
  TypeFilter,
} from './types';
import { matchesTypeFilter, TYPE_FILTER_KINDS } from './utils';

export const FILE_PAGE_SIZE = 50;

/**
 * What the file manager shows of a folder: fuzzy search, the type filter, sort,
 * recursive search results and "show more" paging.
 */
export function useFileView(options: {
  files: () => FileEntry[];
  directories: () => DirectoryEntry[];
  searchResults: () => FileEntry[] | null | undefined;
  initialState: Partial<FileManagerViewState>;
}) {
  const [initialSortKey, initialSortDir] = (options.initialState.sort ?? 'name:asc').split(':') as [
    SortKey,
    SortDir,
  ];

  const search = ref(options.initialState.q ?? '');
  const searchEverywhere = ref(false);
  const typeFilter = ref<TypeFilter>(options.initialState.type ?? 'all');
  const sortKey = ref<SortKey>(initialSortKey);
  const sortDir = ref<SortDir>(initialSortDir);
  const visibleCount = ref(FILE_PAGE_SIZE);

  // A stale `?type=` from an old link falls back to all; the caller syncs the URL.
  const initialTypeWasReset =
    typeFilter.value !== 'all' &&
    !(TYPE_FILTER_KINDS as readonly string[]).includes(typeFilter.value);
  if (initialTypeWasReset) {
    typeFilter.value = 'all';
  }

  const fuseOptions = {
    fuseOptions: { keys: ['name'], threshold: 0.4 },
    matchAllWhenSearchEmpty: true,
  };
  const { results: fileSearchResults } = useFuse(search, options.files, fuseOptions);
  const { results: directorySearchResults } = useFuse(search, options.directories, fuseOptions);

  const isRecursiveSearch = computed(
    () => searchEverywhere.value && search.value.trim().length >= 2,
  );

  /** The sidebar tree: a type filter or a search across folders says nothing about it, so it stays. */
  const treeDirectories = computed<DirectoryEntry[]>(() =>
    search.value === '' || isRecursiveSearch.value
      ? options.directories()
      : directorySearchResults.value.map((result) => result.item),
  );

  /** Folders listed above the files, where there is no tree. */
  const displayedDirectories = computed(() =>
    typeFilter.value === 'all' && !isRecursiveSearch.value ? treeDirectories.value : [],
  );

  /** Files before the type filter, which the filter menu counts. */
  const baseFiles = computed<FileEntry[]>(() => {
    if (isRecursiveSearch.value) return options.searchResults() ?? [];
    return search.value === ''
      ? options.files()
      : fileSearchResults.value.map((result) => result.item);
  });

  const typeCounts = computed(() => {
    const counts: Partial<Record<TypeFilter, number>> = {};
    for (const file of baseFiles.value) {
      const kind = getFileKind(file.name) as TypeFilter;
      counts[kind] = (counts[kind] ?? 0) + 1;
    }
    return counts;
  });

  const displayedFiles = computed<FileEntry[]>(() => {
    const list = baseFiles.value.filter((file) => matchesTypeFilter(file, typeFilter.value));
    const key = sortKey.value;
    const dir = sortDir.value === 'asc' ? 1 : -1;

    return [...list].sort((a, b) => {
      if (key === 'name') return a.name.localeCompare(b.name, 'lt', { numeric: true }) * dir;
      if (key === 'size') return ((a.size || 0) - (b.size || 0)) * dir;
      return ((a.modified || 0) - (b.modified || 0)) * dir;
    });
  });

  const visibleFiles = computed(() => displayedFiles.value.slice(0, visibleCount.value));
  const isFiltered = computed(() => search.value.trim() !== '' || typeFilter.value !== 'all');

  watch([search, searchEverywhere, typeFilter, sortKey, sortDir], () => {
    visibleCount.value = FILE_PAGE_SIZE;
  });

  // Its toggle shows only while something is typed, so it must not outlive the search.
  watch(search, (value) => {
    if (value.trim() === '') searchEverywhere.value = false;
  });

  function setSort(key: SortKey, dir: SortDir): void {
    sortKey.value = key;
    sortDir.value = dir;
  }

  function clearFilters(): void {
    search.value = '';
    typeFilter.value = 'all';
  }

  return {
    initialTypeWasReset,
    search,
    searchEverywhere,
    typeFilter,
    sortKey,
    sortDir,
    visibleCount,
    isRecursiveSearch,
    treeDirectories,
    displayedDirectories,
    baseFiles,
    typeCounts,
    displayedFiles,
    visibleFiles,
    isFiltered,
    setSort,
    clearFilters,
  };
}
