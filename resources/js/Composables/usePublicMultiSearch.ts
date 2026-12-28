import { usePage } from '@inertiajs/vue3';
import { useLocalStorage, useDebounceFn } from '@vueuse/core';
/**
 * Public Multi-Search Composable
 *
 * Powers the unified public search page (`/paieska`, route `search`). Performs a single
 * Typesense `/multi_search` request across all public collections using the public
 * `search_only_key` shared via `page.props.typesenseConfig`, then keeps per-collection
 * "section" state (results, totals, pagination) so each section can render its existing
 * `*Results.vue` wrapper with its own button-based "load more".
 *
 * Modeled on `useAdminSearch.multiSearch()` but much simpler: a single public key, no
 * scoped-key generation, expiry, or refresh logic. Per-collection query parameters are
 * lifted from the dedicated search services (DocumentSearchService, InstitutionSearchService,
 * MeetingSearchService) so behavior stays consistent with the dedicated pages.
 */
import { reactive, ref, computed } from 'vue';

import { documentWithMatch, type HighlightedHit } from '@/Search/core/matches';
import { buildProfileParams } from '@/Search/core/profiles';
import { createSearchReporter } from '@/Search/core/searchReporter';
import { ErrorUtils } from '@/Search/core/services/SearchErrorUtils';
import {
  CALENDAR_BROWSE_SORT,
  CALENDAR_COLLECTION,
  CALENDAR_RELEVANCE_SORT,
  CALENDAR_SEARCH_DEFAULTS,
} from '@/Search/public/calendar';
import {
  DOCUMENT_ACTIVE_FILTER,
  DOCUMENT_BROWSE_SORT,
  DOCUMENT_COLLECTION,
  DOCUMENT_SEARCH_DEFAULTS,
} from '@/Search/public/documents';
import {
  INSTITUTION_COLLECTION,
  INSTITUTION_RELEVANCE_SORT,
  institutionBrowseSort,
  institutionSearchDefaults,
} from '@/Search/public/institutions';
import {
  MEETING_BROWSE_SORT,
  MEETING_COLLECTION,
  MEETING_RELEVANCE_SORT,
  meetingSearchDefaults,
} from '@/Search/public/meetings';
import {
  NEWS_BROWSE_SORT,
  NEWS_COLLECTION,
  NEWS_RELEVANCE_SORT,
  NEWS_SEARCH_DEFAULTS,
} from '@/Search/public/news';
import {
  PAGE_BROWSE_SORT,
  PAGE_COLLECTION,
  PAGE_RELEVANCE_SORT,
  PAGE_SEARCH_DEFAULTS,
} from '@/Search/public/pages';
import type { PageProps } from '@/Types/index';

export type SearchCollectionId =
  | 'institutions'
  | 'meetings'
  | 'documents'
  | 'news'
  | 'pages'
  | 'calendar';

export interface SectionState {
  /** Raw Typesense documents (consumed directly by the `*Results.vue` wrappers). */
  hits: Array<Record<string, unknown>>;
  totalHits: number;
  /** 1-based page currently loaded. */
  page: number;
  hasMore: boolean;
  isLoadingMore: boolean;
  /** Best `text_match` score in this section — kept as bigint so 64-bit Typesense scores don't lose precision. */
  topScore: bigint;
}

type MultiSearchHit = HighlightedHit & {
  text_match?: number;
  text_match_info?: { score?: string };
};

function parseMatchScore(hit: MultiSearchHit | undefined): bigint {
  const rawScore = hit?.text_match_info?.score;
  if (typeof rawScore === 'string' && /^\d+$/.test(rawScore)) {
    return BigInt(rawScore);
  }
  if (typeof hit?.text_match === 'number' && Number.isFinite(hit.text_match)) {
    return BigInt(Math.trunc(hit.text_match));
  }
  return 0n;
}

interface CollectionDef {
  id: SearchCollectionId;
  /** Key into `typesenseConfig.collections` (logical collection name). */
  configKey: string;
  /** Fallback collection name if config mapping is missing. */
  fallbackName: string;
  /** Build the per-collection search parameters (query_by, sort_by, filters, …). */
  buildParams: (query: string, locale: string) => Record<string, unknown>;
}

const MIN_QUERY_LENGTH = 2;
const MAX_RECENT = 8;

/** Typesense wildcard — powers the "browse everything" state on page load and after clearing. */
const BROWSE_QUERY = '*';

/** Fixed tiebreaker order when relevance scores are equal. */
const PRIORITY: SearchCollectionId[] = [
  'institutions',
  'meetings',
  'documents',
  'news',
  'pages',
  'calendar',
];

const hasRealQuery = (query: string): boolean =>
  Boolean(query) && query.trim() !== '' && query.trim() !== '*';

const COLLECTIONS: CollectionDef[] = [
  {
    id: 'institutions',
    configKey: INSTITUTION_COLLECTION,
    fallbackName: INSTITUTION_COLLECTION,
    buildParams: (query, locale) => ({
      ...institutionSearchDefaults(locale),
      sort_by: hasRealQuery(query) ? INSTITUTION_RELEVANCE_SORT : institutionBrowseSort(locale),
    }),
  },
  {
    id: 'meetings',
    configKey: MEETING_COLLECTION,
    fallbackName: MEETING_COLLECTION,
    buildParams: (query, locale) => ({
      ...meetingSearchDefaults(locale),
      sort_by: hasRealQuery(query) ? MEETING_RELEVANCE_SORT : MEETING_BROWSE_SORT,
    }),
  },
  {
    id: 'documents',
    configKey: DOCUMENT_COLLECTION,
    fallbackName: DOCUMENT_COLLECTION,
    buildParams: (query) => ({
      ...DOCUMENT_SEARCH_DEFAULTS,
      sort_by: hasRealQuery(query) ? '_text_match:desc,document_date:desc' : DOCUMENT_BROWSE_SORT,
      filter_by: DOCUMENT_ACTIVE_FILTER,
    }),
  },
  {
    id: 'news',
    configKey: NEWS_COLLECTION,
    fallbackName: NEWS_COLLECTION,
    buildParams: (query) => ({
      ...NEWS_SEARCH_DEFAULTS,
      sort_by: hasRealQuery(query) ? NEWS_RELEVANCE_SORT : NEWS_BROWSE_SORT,
    }),
  },
  {
    id: 'pages',
    configKey: PAGE_COLLECTION,
    fallbackName: PAGE_COLLECTION,
    buildParams: (query) => ({
      ...PAGE_SEARCH_DEFAULTS,
      sort_by: hasRealQuery(query) ? PAGE_RELEVANCE_SORT : PAGE_BROWSE_SORT,
    }),
  },
  {
    id: 'calendar',
    configKey: CALENDAR_COLLECTION,
    fallbackName: CALENDAR_COLLECTION,
    buildParams: (query) => ({
      ...CALENDAR_SEARCH_DEFAULTS,
      sort_by: hasRealQuery(query) ? CALENDAR_RELEVANCE_SORT : CALENDAR_BROWSE_SORT,
    }),
  },
];

const ALL_IDS = COLLECTIONS.map((c) => c.id);

const createEmptySection = (): SectionState => ({
  hits: [],
  totalHits: 0,
  page: 1,
  hasMore: false,
  isLoadingMore: false,
  topScore: 0n,
});

export const usePublicMultiSearch = ({
  perPage,
  filteredPerPage,
}: {
  perPage: number;
  filteredPerPage: number;
}) => {
  const page = usePage<PageProps>();

  const query = ref('');
  /** What the search box should show — `''` while browsing, since `query` holds `'*'` then. */
  const displayQuery = ref('');
  const isSearching = ref(false);
  const searchError = ref<string | null>(null);
  const hasSearched = ref(false);

  /**
   * Collection type filter — an additive OR filter, same model as `DocumentSearchFilters.contentTypes`.
   * Empty means "no filter, show everything"; checking one or more narrows the results down to just
   * those types. Persisted so the user's choice sticks.
   */
  const enabledCollections = useLocalStorage<SearchCollectionId[]>('public-search-collections', []);

  const recentSearches = useLocalStorage<string[]>('public-search-recent', []);

  const sections = reactive(
    Object.fromEntries(COLLECTIONS.map((c) => [c.id, createEmptySection()])) as Record<
      SearchCollectionId,
      SectionState
    >,
  );

  let abortController: AbortController | null = null;

  const config = () => {
    const shared = page.props.typesenseConfig;
    return Array.isArray(shared) ? undefined : shared;
  };
  const locale = (): string => page.props.app?.locale || 'lt';

  /** Whether the collection's checkbox is checked (not the same as whether it's currently shown). */
  const isEnabled = (id: SearchCollectionId): boolean => enabledCollections.value.includes(id);

  const hasCollectionFilter = (): boolean => enabledCollections.value.length > 0;

  /** Whether a collection's results should currently be displayed — everything, unless filtered. */
  const isVisible = (id: SearchCollectionId): boolean => !hasCollectionFilter() || isEnabled(id);

  const collectionName = (def: CollectionDef): string =>
    config()?.collections?.[def.configKey] || def.fallbackName;

  /**
   * Hidden collections (filtered out) only need enough hits to keep their `found` count for the
   * sidebar badge accurate — visible ones get the real page size, larger once filtered down to
   * fewer types so picking a type returns an actual result list instead of the browse preview.
   */
  const collectionPerPage = (id: SearchCollectionId): number => {
    if (!isVisible(id)) {
      return 1;
    }
    return hasCollectionFilter() ? filteredPerPage : perPage;
  };

  const buildSearch = (
    def: CollectionDef,
    q: string,
    pageNum: number,
  ): Record<string, unknown> => ({
    collection: collectionName(def),
    q: q || '*',
    per_page: collectionPerPage(def.id),
    page: pageNum,
    ...def.buildParams(q, locale()),
  });

  const runMultiSearch = async (
    searches: Array<Record<string, unknown>>,
    signal?: AbortSignal,
  ): Promise<{ results?: Array<{ hits?: MultiSearchHit[]; found?: number; error?: string }> }> => {
    const cfg = config();
    const node = cfg?.nodes?.[0];
    if (!cfg?.apiKey || !node) {
      throw new Error('Typesense not configured');
    }

    const baseUrl = `${node.protocol}://${node.host}:${node.port}`;
    const response = await fetch(`${baseUrl}/multi_search`, {
      method: 'POST',
      headers: {
        'X-TYPESENSE-API-KEY': cfg.apiKey,
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        searches: searches.map((search) => {
          const base =
            Object.entries(cfg.collections ?? {}).find(
              ([, name]) => name === search.collection,
            )?.[0] ?? String(search.collection);
          return buildProfileParams(cfg.searchProfiles?.[base], search, locale());
        }),
      }),
      signal,
    });

    if (!response.ok) {
      const text = await response.text();
      throw new Error(`Search request failed: ${response.status} - ${text}`);
    }

    return response.json();
  };

  const applyResult = (
    id: SearchCollectionId,
    result: { hits?: MultiSearchHit[]; found?: number; error?: string } | undefined,
    append: boolean,
  ): void => {
    const section = sections[id];

    if (!result || result.error) {
      if (result?.error) {
        console.warn(`[publicSearch] ${id} search error:`, result.error);
      }
      if (!append) {
        Object.assign(section, createEmptySection());
      }
      return;
    }

    const hits = (result.hits ?? []).map((hit) => documentWithMatch(hit));
    section.totalHits = result.found ?? 0;

    if (append) {
      section.hits = [...section.hits, ...hits];
    } else {
      section.hits = hits;
      section.page = 1;
      section.topScore = parseMatchScore(result.hits?.[0]);
    }

    section.hasMore = section.hits.length < section.totalHits;
  };

  const addRecentSearch = (q: string): void => {
    const trimmed = q.trim();
    if (!trimmed || trimmed === '*') {
      return;
    }
    recentSearches.value = [trimmed, ...recentSearches.value.filter((s) => s !== trimmed)].slice(
      0,
      MAX_RECENT,
    );
  };

  const searchReporter = createSearchReporter('global');

  const performSearch = async (q: string): Promise<void> => {
    const trimmed = q.trim();

    // Below the minimum length (but not the browse wildcard itself), fall back to browsing
    // everything rather than blanking the page — e.g. clearing the search box.
    if (trimmed !== BROWSE_QUERY && trimmed.length < MIN_QUERY_LENGTH) {
      searchReporter.reset();
      await performSearch(BROWSE_QUERY);
      return;
    }

    if (abortController) {
      abortController.abort();
    }

    abortController = new AbortController();
    const { signal } = abortController;

    isSearching.value = true;
    searchError.value = null;

    try {
      // Every collection is always queried (regardless of which are enabled) so the sidebar
      // can keep showing accurate counts for collections the user has toggled off.
      const searches = COLLECTIONS.map((def) => buildSearch(def, trimmed, 1));
      const data = await runMultiSearch(searches, signal);
      if (signal.aborted) return;

      COLLECTIONS.forEach((def, index) => {
        applyResult(def.id, data.results?.[index], false);
      });

      hasSearched.value = true;

      if (hasRealQuery(trimmed)) {
        searchReporter.report(trimmed, totalResultCount.value);
      }
    } catch (error) {
      if (ErrorUtils.isAbortError(error)) {
        return;
      }
      searchError.value = ErrorUtils.fromError(error, 'multi-search').userMessage;
    } finally {
      if (abortController?.signal === signal) {
        isSearching.value = false;
        abortController = null;
      }
    }
  };

  const debouncedSearch = useDebounceFn(performSearch, 300);

  const search = (q: string, immediate = false): void => {
    query.value = q;
    displayQuery.value = q === BROWSE_QUERY ? '' : q;

    if (immediate) {
      addRecentSearch(q);
      debouncedSearch.cancel();
      // Submitting is an explicit signal, so the term is reported without waiting to settle.
      void performSearch(q).then(() => searchReporter.flush());
    } else {
      void debouncedSearch(q);
    }
  };

  const loadMore = async (id: SearchCollectionId): Promise<void> => {
    const section = sections[id];
    const def = COLLECTIONS.find((c) => c.id === id);
    if (!def || section.isLoadingMore || !section.hasMore) {
      return;
    }

    section.isLoadingMore = true;
    try {
      const data = await runMultiSearch([buildSearch(def, query.value, section.page + 1)]);
      section.page += 1;
      applyResult(id, data.results?.[0], true);
    } catch (error) {
      if (!ErrorUtils.isAbortError(error)) {
        searchError.value = ErrorUtils.fromError(error, 'load-more').userMessage;
      }
    } finally {
      section.isLoadingMore = false;
    }
  };

  // Selecting/deselecting changes each collection's page size (see `collectionPerPage`), so a
  // refetch is needed — the previously-fetched hits aren't enough once a type becomes visible.
  const toggleCollection = (id: SearchCollectionId): void => {
    enabledCollections.value = isEnabled(id)
      ? enabledCollections.value.filter((c) => c !== id)
      : [...enabledCollections.value, id];

    void performSearch(query.value);
  };

  /** Clears the collection filter back to "no filter, show everything". */
  const resetCollections = (): void => {
    enabledCollections.value = [];
    void performSearch(query.value);
  };

  const cancelPendingSearch = (): void => {
    debouncedSearch.cancel();
    if (abortController) {
      abortController.abort();
      abortController = null;
    }
  };

  const removeRecentSearch = (s: string): void => {
    recentSearches.value = recentSearches.value.filter((item) => item !== s);
  };

  const clearRecentSearches = (): void => {
    recentSearches.value = [];
  };

  /** Section ids that currently have results, ordered by relevance (top score), then priority. */
  const orderedSections = computed<SearchCollectionId[]>(() =>
    COLLECTIONS.filter((def) => isVisible(def.id) && sections[def.id].totalHits > 0)
      .map((def) => def.id)
      .sort((a, b) => {
        const scoreA = sections[a].topScore;
        const scoreB = sections[b].topScore;
        if (scoreB !== scoreA) {
          return scoreB > scoreA ? 1 : -1;
        }
        return PRIORITY.indexOf(a) - PRIORITY.indexOf(b);
      }),
  );

  const totalResultCount = computed(() =>
    ALL_IDS.reduce((sum, id) => (isVisible(id) ? sum + sections[id].totalHits : sum), 0),
  );

  const hasAnyResults = computed(() => orderedSections.value.length > 0);

  const filters = computed(() => ({ query: query.value }));
  const searchState = computed(() => ({ query: query.value }));
  // Clearing the search box returns to browsing everything rather than an empty page.
  const clearFilters = (): void => {
    searchReporter.reset();
    search(BROWSE_QUERY, true);
  };

  return {
    // State
    query,
    displayQuery,
    isSearching,
    searchError,
    sections,
    enabledCollections,
    recentSearches,
    hasSearched,

    // Computed
    orderedSections,
    totalResultCount,
    hasAnyResults,

    // Actions
    search,
    loadMore,
    toggleCollection,
    resetCollections,
    isEnabled,
    isVisible,

    // SearchInterfaceController compatibility
    filters,
    searchState,
    clearFilters,
    cancelPendingSearch,
    removeRecentSearch,
    clearRecentSearches,

    // Constants
    allCollectionIds: ALL_IDS,
    minQueryLength: MIN_QUERY_LENGTH,
    browseQuery: BROWSE_QUERY,
  };
};
