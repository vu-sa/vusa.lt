import { router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import {
  computed,
  getCurrentScope,
  onScopeDispose,
  ref,
  toValue,
  type MaybeRefOrGetter,
} from 'vue';

import { apiRequest } from '@/Composables/apiRequest';
import { useCollectionFilterMemory } from '@/Composables/collectionFilterMemory';
import { onPageRefresh } from '@/Composables/usePullToRefresh';

import { MAX_RESTORED_PAGES, useOptimisticOverlay } from './shared';
import type {
  CollectionFacet,
  CollectionSortOption,
  CollectionChip,
  CollectionSource,
} from './types';

interface DatabaseCollectionSourceOptions<T> {
  endpoint: string;
  initial: {
    items: T[];
    total: number;
    perPage: number;
    currentPage: number;
    lastPage: number;
  };
  /** A getter, so labels built with `$t()` follow translations that load after the page mounts. */
  sortOptions: MaybeRefOrGetter<CollectionSortOption[]>;
  defaultSort: string;
  preserveUrlKeys?: string[];
  /**
   * Filters the endpoint understands, sent as plain query params (`field=a` or `field[]=a`) and
   * as the `filters` JSON (PHP turns a dotted param like `tenant.id[]` into `tenant_id[]`, so
   * dotted keys only survive there), and carried in the page URL. Counts arrive once the filter
   * panel asks for them (CollectionFacetCounts on the endpoint). Like `sortOptions`, a getter keeps
   * `$t()` labels following translations.
   */
  facets?: MaybeRefOrGetter<DatabaseFacetDefinition[]>;
  /** Clearable filters a visit without URL or remembered filters starts with. */
  defaultFilters?: Record<string, unknown>;
  /** No first page came with the page (a trash view): show the skeleton and fetch it now. */
  fetchOnMount?: boolean;
}

export interface DatabaseFacetDefinition {
  field: string;
  label: string;
  values: { value: string; label: string }[];
  /** A single-choice filter (`scope`): choosing a value replaces the previous one. */
  single?: boolean;
  /** Works from the URL but is not restored on the next visit. */
  forget?: boolean;
}

interface DatabaseCollectionResponse<T> {
  items: T[];
  total: number;
  per_page: number;
  current_page: number;
  last_page: number;
  /** `{ field: { value: count } }`, present only when `include_facets` was sent. */
  facets?: Record<string, Record<string, number>> | null;
}

/** `?state=created,reserved` → `{ state: ['created', 'reserved'] }`, for the declared facets only. */
function readFiltersFromUrl(
  facets: DatabaseFacetDefinition[],
  params: URLSearchParams,
): Record<string, unknown> {
  const result: Record<string, unknown> = {};

  for (const facet of facets) {
    const raw = params.get(facet.field);
    const allowed =
      raw
        ?.split(',')
        .filter((value) => facet.values.some((candidate) => candidate.value === value)) ?? [];

    if (allowed.length > 0) {
      result[facet.field] = facet.single ? allowed[0] : allowed;
    }
  }

  return result;
}

/**
 * Database-backed collection source. Unlike the Typesense
 * adapter it starts with the Inertia payload, then refreshes through the admin API for search,
 * sorting and "Rodyti daugiau" without replacing the page's history state.
 */
export function useDatabaseCollectionSource<T>(
  options: DatabaseCollectionSourceOptions<T>,
): CollectionSource<T> {
  const facetDefinitions = computed(() => toValue(options.facets) ?? []);
  const fieldsOf = (forget: boolean) =>
    facetDefinitions.value
      .filter((facet) => Boolean(facet.forget) === forget)
      .map((facet) => facet.field);
  const filterMemory = useCollectionFilterMemory(
    [...fieldsOf(false), 'sort'],
    ['q', 'search', ...fieldsOf(true)],
  );
  const remembered = filterMemory.restore();
  const defaultFilters = remembered.decided ? undefined : options.defaultFilters;
  const initialParams = new URLSearchParams(window.location.search);
  const initialFilters =
    defaultFilters ?? readFiltersFromUrl(facetDefinitions.value, initialParams);
  // Not every index applies these filters to the page it renders.
  const fetchOnMount =
    options.fetchOnMount || remembered.restored || Object.keys(initialFilters).length > 0;
  const items = ref<T[]>([...options.initial.items]);
  const total = ref(options.initial.total);
  const isLoading = ref(false);
  const isLoadingMore = ref(false);
  const hasMore = computed(() => currentPage.value < lastPage.value);
  const hasSearched = ref(!fetchOnMount);
  const error = ref<string | null>(null);
  const query = ref(initialParams.get('search') ?? '');
  const filters = ref<Record<string, unknown>>(initialFilters);
  const currentPage = ref(options.initial.currentPage);
  const lastPage = ref(options.initial.lastPage);
  const sortBy = ref(initialParams.get('sort') ?? options.defaultSort);
  const facetCounts = ref<Record<string, Record<string, number>> | null>(null);
  let facetsWanted = false;

  const selectedValues = (field: string): string[] => {
    const raw = filters.value[field];

    return (Array.isArray(raw) ? raw : raw === undefined || raw === '' ? [] : [raw]).map(String);
  };

  const facets = computed<CollectionFacet[]>(() =>
    facetDefinitions.value.map((facet) => ({
      field: facet.field,
      label: facet.label,
      type: 'checkbox',
      single: facet.single,
      values: facet.values.map((value) => ({
        ...value,
        count: facetCounts.value?.[facet.field]?.[value.value],
        isSelected: selectedValues(facet.field).includes(value.value),
      })),
    })),
  );

  const chips = computed<CollectionChip[]>(() =>
    facetDefinitions.value.flatMap((facet) =>
      selectedValues(facet.field).map((value) => ({
        id: `${facet.field}:${value}`,
        label: `${facet.label}: ${facet.values.find((candidate) => candidate.value === value)?.label ?? value}`,
        facet: {
          field: facet.field,
          label: facet.label,
          value: facet.values.find((candidate) => candidate.value === value)?.label ?? value,
        },
      })),
    ),
  );
  const activeFilterCount = computed(() => chips.value.length);

  function setFilter(field: string, value: unknown): void {
    const next = { ...filters.value };

    if (value === undefined || value === '' || (Array.isArray(value) && value.length === 0)) {
      delete next[field];
    } else {
      next[field] = value;
    }

    filters.value = next;
    void fetchPage(1, false);
  }

  function toggleFilter(field: string, value: string): void {
    const current = selectedValues(field);

    if (facetDefinitions.value.find((facet) => facet.field === field)?.single) {
      setFilter(field, current.includes(value) ? undefined : value);
      return;
    }

    setFilter(
      field,
      current.includes(value)
        ? current.filter((selected) => selected !== value)
        : [...current, value],
    );
  }

  function syncUrl(): void {
    const url = new URL(window.location.href);
    const ownedKeys = [
      'search',
      'sort',
      'pages',
      ...facetDefinitions.value.map((facet) => facet.field),
    ];

    for (const key of ownedKeys) {
      url.searchParams.delete(key);
    }

    if (query.value.trim()) {
      url.searchParams.set('search', query.value.trim());
    }
    if (sortBy.value !== options.defaultSort) {
      url.searchParams.set('sort', sortBy.value);
    }
    if (currentPage.value > 1) {
      url.searchParams.set('pages', String(currentPage.value));
    }
    for (const facet of facetDefinitions.value) {
      const values = selectedValues(facet.field);

      if (values.length > 0) {
        url.searchParams.set(facet.field, values.join(','));
      }
    }

    window.history.replaceState(window.history.state, '', url.toString());
    filterMemory.remember();
  }

  function buildRequestUrl(page: number, perPage: number): URL {
    const [column, direction = 'asc'] = sortBy.value.split(':');
    const requestUrl = new URL(options.endpoint, window.location.origin);
    requestUrl.searchParams.set('page', String(page));
    requestUrl.searchParams.set('per_page', String(perPage));
    requestUrl.searchParams.set(
      'sorting',
      JSON.stringify([{ id: column, desc: direction === 'desc' }]),
    );
    if (query.value.trim()) {
      requestUrl.searchParams.set('search', query.value.trim());
    }
    for (const key of options.preserveUrlKeys ?? []) {
      const value = initialParams.get(key);
      if (value) {
        requestUrl.searchParams.set(key, value);
      }
    }
    for (const facet of facetDefinitions.value) {
      const values = selectedValues(facet.field);

      if (facet.single && values[0]) {
        requestUrl.searchParams.set(facet.field, values[0]);
      } else {
        values.forEach((value) => requestUrl.searchParams.append(`${facet.field}[]`, value));
      }
    }
    if (Object.keys(filters.value).length > 0) {
      requestUrl.searchParams.set('filters', JSON.stringify(filters.value));
    }

    return requestUrl;
  }

  async function request(url: URL): Promise<DatabaseCollectionResponse<T>> {
    const result = await apiRequest<DatabaseCollectionResponse<T>>(url.toString());
    if (result.status === 0) throw new TypeError(result.message ?? 'Network error');
    if (result.body === null) throw new SyntaxError('Unexpected end of JSON input');
    if (!result.ok || !result.data) {
      throw new Error(result.message ?? $t('Nepavyko įkelti sąrašo.'));
    }

    return result.data;
  }

  // Two quick filter toggles start two requests; only the latest one may write its rows.
  let latestRequest = 0;

  /** `pages` loads that many from `page` on and swaps the rows in once, so a longer list never shrinks meanwhile. */
  async function fetchPage(page: number, append: boolean, pages = 1): Promise<void> {
    const current = ++latestRequest;

    if (append) {
      isLoadingMore.value = true;
    } else {
      isLoading.value = true;
    }
    error.value = null;

    try {
      let data = await request(buildRequestUrl(page, options.initial.perPage));
      const rows = [...data.items];

      while (
        current === latestRequest &&
        data.current_page < Math.min(page + pages - 1, data.last_page)
      ) {
        data = await request(buildRequestUrl(data.current_page + 1, options.initial.perPage));
        rows.push(...data.items);
      }

      if (current !== latestRequest) {
        return;
      }

      items.value = append ? [...items.value, ...rows] : rows;
      total.value = data.total;
      currentPage.value = data.current_page;
      lastPage.value = data.last_page;
      syncUrl();

      if (!append && facetsWanted) {
        void fetchFacetCounts();
      }
    } catch (cause) {
      if (current === latestRequest) {
        error.value = cause instanceof Error ? cause.message : $t('Nepavyko įkelti sąrašo.');
      }
    } finally {
      if (current === latestRequest) {
        isLoading.value = false;
        isLoadingMore.value = false;
        hasSearched.value = true;
      }
    }
  }

  let latestFacetRequest = 0;

  // A separate, one-row request, so the list never waits on the counting.
  async function fetchFacetCounts(refresh = false): Promise<void> {
    if (facetDefinitions.value.length === 0) {
      return;
    }

    const current = ++latestFacetRequest;
    const url = buildRequestUrl(1, 1);
    url.searchParams.set('include_facets', '1');
    if (refresh) {
      url.searchParams.set('refresh_facets', '1');
    }
    url.searchParams.set(
      'facet_values',
      JSON.stringify(
        Object.fromEntries(
          facetDefinitions.value.map((facet) => [
            facet.field,
            facet.values.map((value) => value.value),
          ]),
        ),
      ),
    );
    url.searchParams.set(
      'facet_single',
      JSON.stringify(
        facetDefinitions.value.filter((facet) => facet.single).map((facet) => facet.field),
      ),
    );

    try {
      const data = await request(url);

      if (current === latestFacetRequest) {
        facetCounts.value = data.facets ?? null;
      }
    } catch {
      // Counts are a nicety; the filters work without them.
    }
  }

  async function restorePages(refetch = fetchOnMount): Promise<void> {
    const wanted = Math.min(Number(initialParams.get('pages')) || 1, MAX_RESTORED_PAGES);

    if (refetch) {
      await fetchPage(1, false);
    }
    while (currentPage.value < wanted && currentPage.value < lastPage.value && !error.value) {
      await fetchPage(currentPage.value + 1, true);
    }
  }

  const debouncedRefresh = useDebounceFn(() => fetchPage(1, false), 250);

  void restorePages();
  if (getCurrentScope()) {
    onScopeDispose(
      router.on('navigate', (event) => {
        // History restores the original Inertia rows, while API filters only changed the URL.
        if (event.detail.type === 'history') void restorePages(true);
      }),
    );
  }

  const overlay = useOptimisticOverlay<T>();

  const refresh = () => {
    void fetchPage(1, false, Math.min(currentPage.value, MAX_RESTORED_PAGES));
    if (facetsWanted) {
      void fetchFacetCounts(true);
    }
  };
  onPageRefresh(refresh);

  return {
    items: computed(() => overlay.apply(items.value as T[])),
    total: computed(() => total.value - overlay.hiddenCount(items.value as T[])),
    isLoading,
    isLoadingMore,
    hasMore,
    hasSearched,
    error,
    query,
    filters,
    facets,
    chips,
    activeFilterCount,
    sortBy,
    sortOptions: computed(() => toValue(options.sortOptions)),
    search: (next, immediate = false) => {
      query.value = next;
      if (immediate) {
        void fetchPage(1, false);
      } else {
        void debouncedRefresh();
      }
    },
    toggleFilter,
    setFilter,
    clearFilters: () => {
      filters.value = {};
      void fetchPage(1, false);
    },
    clearChip: (id) => {
      const [field, ...rest] = id.split(':');
      toggleFilter(field, rest.join(':'));
    },
    replaceItems: (next) => {
      items.value = next;
    },
    patchItems: overlay.patchItems,
    hideItems: overlay.hideItems,
    setSortBy: (next) => {
      sortBy.value = next;
      void fetchPage(1, false);
    },
    loadMore: () => {
      if (hasMore.value && !isLoading.value && !isLoadingMore.value) {
        void fetchPage(currentPage.value + 1, true);
      }
    },
    refresh,
    loadFacets: () => {
      if (!facetsWanted) {
        facetsWanted = true;
        void fetchFacetCounts();
      }
    },
  };
}
