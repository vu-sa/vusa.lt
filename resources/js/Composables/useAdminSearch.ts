import { computed, watch } from 'vue';

import { buildAdminSearchParams } from '@/Search/admin/Config/collectionSearchConfig';
import { useAdminSearchSession } from '@/Search/admin/searchSession';
import { facetSearches, mergeDisjunctiveFacets } from '@/Search/core/facets';
import { documentWithMatch, type HighlightedHit } from '@/Search/core/matches';
import { buildProfileParams } from '@/Search/core/profiles';
import { ErrorUtils } from '@/Search/core/services/SearchErrorUtils';
import type { AdminSearchConfig, MultiSearchResults } from '@/Search/core/types';

/** The part of a Typesense search result the admin search reads. */
interface CollectionSearchResult {
  hits?: HighlightedHit[];
  found?: number;
  page?: number;
  facet_counts?: Array<{ field_name: string; counts: Array<{ value: string; count: number }> }>;
}

interface MultiSearchResponse {
  status: number;
  results: Array<CollectionSearchResult & { error?: string; code?: number }>;
  errorText?: string;
}

const RATE_LIMITED = 'Too many requests. Please wait a moment.';

export const useAdminSearch = () => {
  const session = useAdminSearchSession();
  const {
    config,
    isConfigLoading,
    configError,
    rateLimitedUntil,
    isRateLimited,
    hasExpired,
    fetchConfig,
    refreshConfig,
  } = session;
  let searchAbortController: AbortController | null = null;

  watch(session.generation, () => searchAbortController?.abort(), { flush: 'sync' });

  // Computed
  const isReady = computed(() => config.value !== null && !configError.value);
  /**
   * Get the list of collections the user has access to
   */
  const accessibleCollections = computed((): string[] => {
    if (!config.value?.collections) return [];
    return Object.entries(config.value.collections)
      .filter(([, collectionConfig]) => collectionConfig.hasAccess)
      .map(([key]) => key);
  });

  /**
   * Check if user has any search access at all
   */
  const hasAnyAccess = computed(() => accessibleCollections.value.length > 0);

  /**
   * Get the API key for a specific collection
   */
  const getCollectionApiKey = (collection: string): string | null => {
    if (!config.value?.collections) return null;

    // Try exact match first (e.g., 'meetings')
    if (config.value.collections[collection]) {
      const { key } = config.value.collections[collection];

      return key && key.trim().length > 0 ? key : null;
    }

    // Try without prefix (collection name might include prefix from Typesense)
    for (const collectionConfig of Object.values(config.value.collections)) {
      if (collectionConfig.name === collection) {
        const apiKey = collectionConfig.key;

        return apiKey && apiKey.trim().length > 0 ? apiKey : null;
      }
    }

    return null;
  };

  /**
   * Check if user has access to a specific collection
   */
  const hasCollectionAccess = (collection: string): boolean => {
    if (!config.value?.collections) return false;

    const collectionConfig = config.value.collections[collection];
    return collectionConfig?.hasAccess ?? false;
  };

  /**
   * Tenant ids the current user can access for a collection. Empty for
   * super-admins (unrestricted) or when config has not loaded yet.
   */
  const getCollectionTenantIds = (collection: string): number[] => {
    return config.value?.collections?.[collection]?.tenantIds ?? [];
  };

  /** Own and authorized related institutions the scoped key grants for a collection. */
  const getCollectionInstitutionIds = (collection: string): string[] => {
    return config.value?.collections?.[collection]?.institutionIds ?? [];
  };

  const isSuperAdmin = computed(() => config.value?.isSuperAdmin ?? false);

  /** The config to build a request from, loaded or renewed first when needed. */
  const currentConfig = async (): Promise<AdminSearchConfig> => {
    if (isRateLimited.value) throw new Error(RATE_LIMITED);
    if (!config.value) await fetchConfig();
    if (hasExpired.value) await refreshConfig();
    if (!config.value) throw new Error(configError.value || 'No search configuration available');

    return config.value;
  };

  /** Sends a request, and once more when its keys were refused; `send` builds the body so the retry carries the new keys. */
  const sendWithCurrentKeys = async <R extends { status: number }>(
    send: (requestConfig: AdminSearchConfig) => Promise<R>,
  ): Promise<R> => {
    const response = await send(await currentConfig());
    if (response.status !== 401) return response;

    console.warn('Search authentication failed, refreshing keys...');
    await refreshConfig();

    return config.value ? send(config.value) : response;
  };

  /** Aborts the previous search; a retry keeps its turn only while no newer search has taken it. */
  const claimSearch = (request: { controller?: AbortController }): AbortSignal => {
    if (request.controller && searchAbortController !== request.controller)
      throw new DOMException('Search was cancelled', 'AbortError');
    searchAbortController?.abort();
    request.controller = searchAbortController = new AbortController();

    return request.controller.signal;
  };

  const limitRate = (retryAfter?: string | null) => {
    rateLimitedUntil.value = Date.now() + parseInt(retryAfter || '5', 10) * 1000;
  };

  /**
   * POST, because a GET query string is capped at 4000 characters and a long `filter_by` (a
   * "Sekamos" list of ~150+ ids) exceeds it. Each search carries its collection's scoped key;
   * the header key only opens the endpoint.
   */
  const postMultiSearch = async (
    requestConfig: AdminSearchConfig,
    headerKey: string,
    searches: Array<Record<string, unknown>>,
    signal?: AbortSignal,
  ): Promise<MultiSearchResponse> => {
    const node = requestConfig.nodes?.[0];
    if (!node) throw new Error('No Typesense nodes configured');

    const generation = session.generation.value;
    const response = await fetch(`${node.protocol}://${node.host}:${node.port}/multi_search`, {
      method: 'POST',
      headers: { 'X-TYPESENSE-API-KEY': headerKey, 'Content-Type': 'application/json' },
      body: JSON.stringify({ searches }),
      signal,
    });
    session.assertCurrent(generation);

    if (!response.ok) {
      if (response.status === 429) limitRate(response.headers.get('retry-after'));
      return { status: response.status, results: [], errorText: await response.text() };
    }

    const results = (await response.json())?.results ?? [];
    session.assertCurrent(generation);

    return { status: 200, results };
  };

  /** One collection search, with the extra searches its facet counts need. */
  const postCollectionSearch = async (
    requestConfig: AdminSearchConfig,
    collection: string,
    params: Record<string, string>,
    {
      signal,
      facetFilters = {},
      initialFacetFilterBy,
    }: {
      signal?: AbortSignal;
      facetFilters?: Record<string, string>;
      initialFacetFilterBy?: string;
    } = {},
  ): Promise<{
    status: number;
    data?: CollectionSearchResult;
    initialFacets?: CollectionSearchResult['facet_counts'];
    errorText?: string;
  }> => {
    const entry = requestConfig.collections[collection];
    if (!entry?.key?.trim()) throw new Error(`No API key available for collection: ${collection}`);

    const profiled = buildAdminSearchParams(collection, requestConfig, params);
    const searches: Array<Record<string, unknown>> = facetSearches(profiled, facetFilters).map(
      (search) => ({
        collection: entry.name || collection,
        'x-typesense-api-key': entry.key,
        ...search,
      }),
    );
    const needsFacetUniverse =
      initialFacetFilterBy !== undefined &&
      (String(profiled.q).trim() !== '*' ||
        String(profiled.filter_by ?? '') !== initialFacetFilterBy);
    if (needsFacetUniverse) {
      searches.push({
        ...searches[0],
        q: '*',
        filter_by: initialFacetFilterBy,
        per_page: 0,
        page: 1,
        max_facet_values: 100,
      });
    }

    const { status, results, errorText } = await postMultiSearch(
      requestConfig,
      requestConfig.headerKey || entry.key,
      searches,
      signal,
    );
    if (status !== 200) return { status, errorText };

    // multi_search answers 200 and reports each search's failure inside its result.
    const [result] = results;
    const failed = results.find(({ error }) => error);
    if (!result || failed) {
      if (failed?.code === 429) limitRate();
      return { status: failed?.code ?? 500, errorText: failed?.error ?? 'Empty search response' };
    }

    const universe = needsFacetUniverse ? results.at(-1) : result;
    const initialFacets =
      initialFacetFilterBy !== undefined ? (universe?.facet_counts ?? []) : undefined;
    if (Object.keys(facetFilters).length)
      result.facet_counts = mergeDisjunctiveFacets(
        result.facet_counts ?? [],
        Object.keys(facetFilters),
        results.slice(1),
      );

    return { status: 200, data: result, initialFacets };
  };

  /**
   * Initialize the search - fetch config on mount
   */
  const initialize = async (): Promise<void> => {
    await fetchConfig();
  };

  /**
   * Perform a multi-search across all admin collections
   * Uses Typesense's multi_search endpoint with per-search embedded API keys
   * for proper per-collection authorization in a single request.
   *
   * Only searches collections the user has access to. Returns empty results
   * for inaccessible collections without throwing errors.
   */
  const multiSearch = async <Collection extends string>(
    query: string,
    collections: readonly { id: Collection; limit: number; filterBy?: string }[],
  ): Promise<MultiSearchResults<Collection>> => {
    const request: { controller?: AbortController } = {};
    let searchOrder: Collection[] = [];

    try {
      const response = await sendWithCurrentKeys(async (requestConfig) => {
        const signal = claimSearch(request);

        const searches: Array<Record<string, unknown>> = [];
        searchOrder = [];
        for (const { id, limit, filterBy } of collections) {
          const entry = requestConfig.collections[id];
          const profile = requestConfig.searchProfiles?.[id];
          if (!entry?.hasAccess || !entry.key || !profile) continue;

          searches.push({
            ...buildProfileParams(profile, { q: query || '*' }, requestConfig.searchLocale),
            collection: entry.name,
            per_page: limit,
            ...(filterBy && { filter_by: filterBy }),
            'x-typesense-api-key': entry.key,
          });
          searchOrder.push(id);
        }

        if (searches.length === 0) return { status: 200, results: [] };
        if (!requestConfig.headerKey) throw new Error('No header API key available for search');

        return postMultiSearch(requestConfig, requestConfig.headerKey, searches, signal);
      });

      if (response.status === 401) {
        console.error('Search authentication error after retry:', response.errorText);
        throw new Error('Paieškos autentifikacija nepavyko. Pabandyk perkrauti puslapį.');
      }
      // The scoped key does not allow this operation.
      if (response.status === 403) {
        console.error('Search forbidden:', response.errorText);
        throw new Error('Neturi prieigos prie paieškos. Pabandyk perkrauti puslapį.');
      }
      if (response.status === 429) throw new Error(RATE_LIMITED);
      if (response.status !== 200)
        throw new Error(`Search request failed: ${response.status} - ${response.errorText}`);
      if (searchOrder.length === 0) return {};

      // Initialize empty results
      const results: MultiSearchResults<Collection> = {};

      // Map results back to their collections based on search order
      searchOrder.forEach((collectionKey, index) => {
        const searchResult = response.results[index];
        if (searchResult?.error) {
          console.warn(`${collectionKey} search error:`, searchResult.error);
          return;
        }

        // The int64 score exceeds JS's safe-integer range; keep it as a string for BigInt comparison.
        const hits =
          searchResult?.hits?.map(
            (hit: {
              document: Record<string, unknown>;
              highlights?: HighlightedHit['highlights'];
              text_match?: number;
              text_match_info?: { score?: string; tokens_matched?: number };
            }) => ({
              ...documentWithMatch(hit),
              _text_match:
                hit.text_match_info?.score ??
                (hit.text_match != null ? String(hit.text_match) : '0'),
              _tokens_matched: hit.text_match_info?.tokens_matched ?? 0,
            }),
          ) || [];
        results[collectionKey] = {
          hits,
          found: typeof searchResult?.found === 'number' ? searchResult.found : hits.length,
        };
      });

      return results;
    } catch (error: unknown) {
      // Don't throw for aborted requests (user typed new query)
      if (ErrorUtils.isAbortError(error)) {
        return {};
      }
      // Use ErrorUtils for consistent error handling
      const searchError = ErrorUtils.fromError(error, 'multi-search');
      throw new Error(searchError.userMessage, { cause: error });
    } finally {
      if (searchAbortController === request.controller) searchAbortController = null;
    }
  };

  /**
   * Search a single collection with facets.
   * Returns search results along with facet counts for filtering.
   */
  const searchWithFacets = async <T>(
    collection: string,
    query: string,
    options: {
      filterBy?: string; // Additional filters from facet selection
      facetFilters?: Record<string, string>;
      includeInitialFacets?: boolean;
      initialFacetFilterBy?: string;
      sortBy?: string; // Sort order
      facetBy: string; // Comma-separated facet fields
      queryBy?: string; // Fields to search (defaults by collection)
      perPage?: number;
      page?: number;
    },
  ): Promise<{
    hits: T[];
    initialFacets?: NonNullable<CollectionSearchResult['facet_counts']>;
    totalHits: number;
    facets: Array<{
      field_name: string;
      counts: Array<{ value: string; count: number }>;
    }>;
    page: number;
    totalPages: number;
  }> => {
    const { filterBy, sortBy, facetBy, queryBy, perPage = 24, page = 1 } = options;

    const request: { controller?: AbortController } = {};

    try {
      const response = await sendWithCurrentKeys(async (requestConfig) => {
        const signal = claimSearch(request);

        return postCollectionSearch(
          requestConfig,
          collection,
          {
            q: query || '*',
            ...(queryBy ? { query_by: queryBy } : {}),
            per_page: String(perPage),
            page: String(page),
            facet_by: facetBy,
            max_facet_values: options.includeInitialFacets ? '100' : '50',
            ...(filterBy ? { filter_by: filterBy } : {}),
            ...(sortBy ? { sort_by: sortBy } : {}),
          },
          {
            signal,
            facetFilters: options.facetFilters,
            initialFacetFilterBy: options.includeInitialFacets
              ? (options.initialFacetFilterBy ?? '')
              : undefined,
          },
        );
      });

      if (response.status === 401)
        throw new Error('Search authentication failed. Please reload the page.');
      if (response.status === 429) throw new Error(RATE_LIMITED);
      if (response.status !== 200)
        throw new Error(`Search failed: ${response.status} - ${response.errorText}`);

      if (request.controller?.signal.aborted)
        throw new DOMException('Search was cancelled', 'AbortError');
      const data = response.data ?? {};

      return {
        hits: (data.hits?.map((hit) => documentWithMatch(hit)) || []) as T[],
        initialFacets: response.initialFacets,
        totalHits: data.found || 0,
        facets: data.facet_counts || [],
        page: data.page || page,
        totalPages: Math.ceil((data.found || 0) / perPage),
      };
    } catch (error: unknown) {
      // Don't throw for aborted requests
      if (ErrorUtils.isAbortError(error)) {
        throw error;
      }
      // Re-throw with consistent error handling
      const searchError = ErrorUtils.fromError(error, 'faceted-search');
      throw new Error(searchError.userMessage, { cause: error });
    } finally {
      if (searchAbortController === request.controller) searchAbortController = null;
    }
  };

  /**
   * Check if a result is from a related institution (not a direct duty institution).
   *
   * This helps the UI show visual indicators for results that come from institutions
   * the user can access via relationships or coordinator access, rather than direct duties.
   *
   * @param collection The collection the result is from
   * @param institutionIds The institution_ids array from the search result document
   * @returns true if the result is from a related (non-direct) institution
   */
  const isFromRelatedInstitution = (collection: string, institutionIds?: string[]): boolean => {
    if (!config.value?.collections?.[collection]) return false;
    if (!institutionIds || institutionIds.length === 0) return false;

    const collectionConfig = config.value.collections[collection];

    // For 'own' and 'combined' scopes, we filter by institutions and can detect "related"
    if (collectionConfig.scope !== 'own' && collectionConfig.scope !== 'combined') return false;

    const directIds = collectionConfig.directInstitutionIds || [];

    // If no direct IDs are available, we can't determine relatedness
    if (directIds.length === 0) return false;

    // If any of the result's institutions are in the direct list, it's not "related"
    const hasDirectMatch = institutionIds.some((id) => directIds.includes(id));

    return !hasDirectMatch;
  };

  /**
   * Get the direct institution IDs for a collection.
   * These are institutions where the user has direct duties.
   */
  const getDirectInstitutionIds = (collection: string): string[] => {
    return config.value?.collections?.[collection]?.directInstitutionIds || [];
  };

  const searchFacetValues = async (
    collection: string,
    field: string,
    text: string,
    options: { query: string; filterBy?: string; queryBy?: string; signal?: AbortSignal },
  ) => {
    const response = await sendWithCurrentKeys((requestConfig) =>
      postCollectionSearch(
        requestConfig,
        collection,
        {
          q: options.query,
          ...(options.queryBy ? { query_by: options.queryBy } : {}),
          facet_by: field,
          facet_query: `${field}:${text}`,
          per_page: '0',
          max_facet_values: '100',
          filter_by: options.filterBy || '',
        },
        { signal: options.signal },
      ),
    );
    if (response.status !== 200) throw new Error(response.errorText || 'Facet search failed');
    return response.data?.facet_counts?.find((facet) => facet.field_name === field)?.counts ?? [];
  };

  return {
    // State
    config,
    isConfigLoading,
    configError,
    isRateLimited,

    // Computed
    isReady,
    hasExpired,
    accessibleCollections,
    hasAnyAccess,

    // Methods
    fetchConfig,
    refreshConfig,
    multiSearch,
    initialize,

    // Faceted search methods
    searchWithFacets,
    searchFacetValues,

    // Per-collection helpers
    getCollectionApiKey,
    hasCollectionAccess,
    getCollectionTenantIds,
    getCollectionInstitutionIds,
    isSuperAdmin,

    // Related institution helpers
    isFromRelatedInstitution,
    getDirectInstitutionIds,
  };
};
