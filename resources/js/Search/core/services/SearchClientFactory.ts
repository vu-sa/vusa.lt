import { facetSearches, mergeDisjunctiveFacets, type FacetSearch, type RawFacet } from '../facets';
import { documentWithMatch, type HighlightedHit } from '../matches';
import { buildProfileParams, type SearchProfileConfig } from '../profiles';
/**
 * SearchClientFactory - Unified search client factory
 *
 * Creates Typesense search clients for both public and admin contexts.
 * Uses factory pattern to abstract the differences in authentication:
 * - Public: Uses shared public API key from page props
 * - Admin: Uses scoped API keys fetched from backend per collection
 *
 * Used by both admin and public search implementations.
 */
import type { TypesenseConfig, TypesenseNode } from '../types';
import { quoteFilterValue } from './FilterUtils';

/**
 * Typesense client interface for direct API access
 */
export interface TypesenseClient<TDocument = Record<string, unknown>> {
  apiKey: string;
  nodes: TypesenseNode[];
  searchFacet: FacetSearch;
  search: (
    collection: string,
    searchParams: Record<string, unknown>,
    abortSignal?: AbortSignal,
  ) => Promise<TypesenseSearchResponse<TDocument>>;
}

/**
 * Typesense search response
 */
export interface TypesenseSearchResponse<TDocument = Record<string, unknown>> {
  hits?: Array<{ document: TDocument; highlights?: HighlightedHit['highlights'] }>;
  found?: number;
  page?: number;
  search_time_ms?: number;
  request_params?: { per_page?: number };
  facet_counts?: RawFacet[];
}

/**
 * Options for creating a search client
 */
export interface ClientFactoryOptions extends SearchProfileConfig {
  collections?: Record<string, string | undefined>;
  locale?: string;
  /** API key (for public) or scoped key (for admin) */
  apiKey: string;
  /** Typesense nodes */
  nodes: TypesenseNode[];
  /** Connection timeout in seconds */
  connectionTimeoutSeconds?: number;
}

/**
 * SearchClientFactory - Creates search clients
 */
export class SearchClientFactory {
  /**
   * Create a Typesense direct client (no InstantSearch adapter)
   *
   * This is the preferred client for custom search implementations.
   */
  static createTypesenseClient<TDocument = Record<string, unknown>>(
    options: ClientFactoryOptions,
  ): TypesenseClient<TDocument> {
    const { apiKey, nodes, connectionTimeoutSeconds = 10 } = options;

    const node = nodes?.[0];
    if (!node) {
      throw new Error('No Typesense nodes configured');
    }

    let lastSearch: { collection: string; params: Record<string, unknown> } | undefined;
    const profileFor = (collection: string) => {
      const base =
        Object.entries(options.collections ?? {}).find(([, name]) => name === collection)?.[0] ??
        collection;
      return options.searchProfiles?.[base];
    };
    const client: TypesenseClient<TDocument> = {
      searchFacet: async (field, query, signal) => {
        if (!lastSearch) return [];
        const { collection, params } = lastSearch;
        const filters = params.facetFilters as Record<string, string> | undefined;
        const result = await client.search(
          collection,
          {
            ...params,
            filter_by: filters?.[field] ?? params.filter_by,
            facetFilters: undefined,
            facet_by: field,
            facet_query: `${field}:${query}`,
            per_page: 0,
            page: 1,
          },
          signal,
        );
        return result.facet_counts?.find((facet) => facet.field_name === field)?.counts ?? [];
      },
      apiKey,
      nodes,
      search: async (
        collection: string,
        searchParams: Record<string, unknown>,
        abortSignal?: AbortSignal,
      ): Promise<TypesenseSearchResponse<TDocument>> => {
        const inputParams = searchParams;
        searchParams = buildProfileParams(profileFor(collection), searchParams, options.locale);
        if (!inputParams.facet_query && Number(inputParams.per_page) > 0)
          lastSearch = { collection, params: searchParams };
        const allFacetFilters = (inputParams.facetFilters ?? {}) as Record<string, string>;
        const facetFilters = Object.fromEntries(
          Object.entries(allFacetFilters).filter(
            ([, filter]) => filter !== String(inputParams.filter_by ?? ''),
          ),
        );
        const searches = facetSearches(searchParams, facetFilters);
        const query = String(searchParams.q ?? '').trim();
        const pinnedIds =
          query && query !== '*' && Number(searchParams.per_page) > 0
            ? String(searchParams.pinned_hits ?? '')
                .split(',')
                .filter(Boolean)
                .map((pin) => pin.split(':', 1)[0] ?? '')
            : [];
        // Curated hits omit highlights, so match those records normally in the same request.
        if (pinnedIds.length) {
          const idFilter = `id:=[${pinnedIds.map(quoteFilterValue).join(',')}]`;
          searches.push({
            ...searchParams,
            pinned_hits: undefined,
            facet_by: undefined,
            facetFilters: undefined,
            enable_overrides: false,
            page: 1,
            per_page: pinnedIds.length,
            filter_by: searchParams.filter_by
              ? `(${searchParams.filter_by}) && ${idFilter}`
              : idFilter,
          });
        }
        const baseUrl = `${node.protocol}://${node.host}:${node.port}`;
        const url = new URL(`${baseUrl}/collections/${collection}/documents/search`);

        // Build query parameters
        for (const [key, value] of Object.entries(searchParams)) {
          if (key !== 'facetFilters' && value !== undefined && value !== null && value !== '') {
            url.searchParams.append(key, String(value));
          }
        }

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), connectionTimeoutSeconds * 1000);

        try {
          const disjunctive = Object.keys(facetFilters).length > 0 || pinnedIds.length > 0;
          const response = await fetch(disjunctive ? `${baseUrl}/multi_search` : url.toString(), {
            method: disjunctive ? 'POST' : 'GET',
            body: disjunctive
              ? JSON.stringify({ searches: searches.map((params) => ({ collection, ...params })) })
              : undefined,
            headers: {
              'X-TYPESENSE-API-KEY': apiKey,
              'Content-Type': 'application/json',
            },
            signal: abortSignal
              ? AbortSignal.any([abortSignal, controller.signal])
              : controller.signal,
          });

          if (!response.ok) {
            const errorText = await response.text();
            throw new Error(`Typesense API error: ${response.status} - ${errorText}`);
          }

          const data = await response.json();
          const result = disjunctive ? data.results?.[0] : data;
          if (!result || result.error) throw new Error(result?.error ?? 'Empty search response');
          if (Object.keys(facetFilters).length) {
            result.facet_counts = mergeDisjunctiveFacets(
              result.facet_counts ?? [],
              Object.keys(facetFilters),
              data.results.slice(1, 1 + Object.keys(facetFilters).length),
            );
          }
          if (pinnedIds.length) {
            const matches: HighlightedHit[] = data.results.at(-1)?.hits ?? [];
            result.hits = result.hits?.map((hit: HighlightedHit) => {
              const match = matches.find((candidate) => candidate.document.id === hit.document.id);
              return match ? { ...hit, highlights: match.highlights } : hit;
            });
          }
          if (result.hits)
            result.hits = result.hits.map((hit: HighlightedHit) => ({
              ...hit,
              document: documentWithMatch(hit),
            }));
          return result;
        } finally {
          clearTimeout(timeoutId);
        }
      },
    };
    return client;
  }

  /**
   * Create a public search client from page props config
   */
  static createPublicClient<TDocument = Record<string, unknown>>(
    config: TypesenseConfig,
    locale = 'lt',
  ): TypesenseClient<TDocument> {
    return this.createTypesenseClient<TDocument>({
      apiKey: config.apiKey,
      searchProfiles: config.searchProfiles,
      collections: config.collections,
      locale,
      nodes: config.nodes,
    });
  }

  static resolvePublicSearch<TDocument = Record<string, unknown>>(
    config: unknown,
    collection: string,
    locale?: string,
  ) {
    if (!this.isValidConfig(config)) return null;

    return {
      client: this.createPublicClient<TDocument>(config, locale),
      collection: config.collections?.[collection] || collection,
    };
  }

  /**
   * Create an admin search client with a scoped API key
   *
   * @param apiKey - Scoped API key for the collection
   * @param nodes - Typesense nodes
   */
  static createAdminClient(apiKey: string, nodes: TypesenseNode[]): TypesenseClient {
    return this.createTypesenseClient({
      apiKey,
      nodes,
    });
  }

  /**
   * Validate a Typesense configuration
   */
  static isValidConfig(config: unknown): config is TypesenseConfig {
    if (!config || typeof config !== 'object') return false;
    const c = config as Record<string, unknown>;
    return (
      typeof c.apiKey === 'string' &&
      c.apiKey.length > 0 &&
      Array.isArray(c.nodes) &&
      c.nodes.length > 0
    );
  }
}

/**
 * Helper to build search parameters for common queries
 */
export class SearchParamsBuilder {
  private params: Record<string, string | number> = {};

  constructor(query = '*') {
    this.params.q = query;
  }

  queryBy(fields: string | string[]): this {
    this.params.query_by = Array.isArray(fields) ? fields.join(',') : fields;
    return this;
  }

  facetBy(fields: string | string[]): this {
    this.params.facet_by = Array.isArray(fields) ? fields.join(',') : fields;
    return this;
  }

  filterBy(filter: string): this {
    if (filter) {
      this.params.filter_by = filter;
    }
    return this;
  }

  sortBy(field: string, direction: 'asc' | 'desc' = 'desc'): this {
    this.params.sort_by = `${field}:${direction}`;
    return this;
  }

  perPage(count: number): this {
    this.params.per_page = count;
    return this;
  }

  page(page: number): this {
    this.params.page = page;
    return this;
  }

  maxFacetValues(count: number): this {
    this.params.max_facet_values = count;
    return this;
  }

  numTypos(count: number): this {
    this.params.num_typos = count;
    return this;
  }

  typoTokensThreshold(count: number): this {
    this.params.typo_tokens_threshold = count;
    return this;
  }

  dropTokensThreshold(count: number): this {
    this.params.drop_tokens_threshold = count;
    return this;
  }

  build(): Record<string, string | number> {
    return { ...this.params };
  }
}

/**
 * Helper to build filter strings for Typesense
 */
export class FilterBuilder {
  private parts: string[] = [];

  /**
   * Add an exact match filter
   */
  equals(field: string, value: string | number | boolean): this {
    if (value !== undefined && value !== null) {
      if (typeof value === 'string') {
        this.parts.push(`${field}:=${this.escapeValue(value)}`);
      } else {
        this.parts.push(`${field}:${value}`);
      }
    }
    return this;
  }

  /**
   * Add an array filter (any of values)
   */
  anyOf(field: string, values: (string | number)[]): this {
    if (values.length === 0) return this;

    if (typeof values[0] === 'string') {
      const escaped = values.map((v) => this.escapeValue(v as string));
      this.parts.push(`${field}:[${escaped.join(',')}]`);
    } else {
      this.parts.push(`${field}:[${values.join(',')}]`);
    }
    return this;
  }

  /**
   * Add a range filter
   */
  range(field: string, min?: number, max?: number): this {
    if (min !== undefined && max !== undefined) {
      this.parts.push(`${field}:[${min}..${max}]`);
    } else if (min !== undefined) {
      this.parts.push(`${field}:>=${min}`);
    } else if (max !== undefined) {
      this.parts.push(`${field}:<=${max}`);
    }
    return this;
  }

  /**
   * Add a timestamp range filter
   */
  timestampRange(field: string, from?: Date, to?: Date): this {
    if (from && to) {
      const fromTs = Math.floor(from.getTime() / 1000);
      const toTs = Math.floor(to.getTime() / 1000);
      this.parts.push(`${field}:[${fromTs}..${toTs}]`);
    } else if (from) {
      const fromTs = Math.floor(from.getTime() / 1000);
      this.parts.push(`${field}:>=${fromTs}`);
    } else if (to) {
      const toTs = Math.floor(to.getTime() / 1000);
      this.parts.push(`${field}:<=${toTs}`);
    }
    return this;
  }

  /**
   * Escape special characters in filter values
   * Must escape backslashes first, then backticks, to prevent injection attacks
   */
  private escapeValue(value: string): string {
    if (value.includes(',') || value.includes(':') || value.includes('`') || value.includes('\\')) {
      // Escape backslashes first, then backticks
      return quoteFilterValue(value);
    }
    return value;
  }

  /**
   * Build the filter string
   */
  build(): string {
    return this.parts.join(' && ');
  }

  /**
   * Check if any filters have been added
   */
  isEmpty(): boolean {
    return this.parts.length === 0;
  }
}
