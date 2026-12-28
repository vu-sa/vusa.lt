import { apiRequest } from '@/Composables/apiRequest';
import type { DocumentDisplayItem } from '@/Composables/useDocumentDisplay';
import type { RawFacet } from '@/Search/core/facets';
import { quoteFilterValue } from '@/Search/core/services/FilterUtils';
import type { TypesenseClient } from '@/Search/core/services/SearchClientFactory';
import type { DocumentSearchFilters, DocumentFacet } from '@/Types/DocumentSearchTypes';

import {
  DOCUMENT_ACTIVE_FILTER,
  DOCUMENT_BROWSE_SORT,
  DOCUMENT_COLLECTION,
  DOCUMENT_FACET_BY,
  DOCUMENT_QUERY_FIELDS,
  DOCUMENT_SEARCH_DEFAULTS,
} from './documents';

interface SearchParams extends Record<string, unknown> {
  pinned_hits?: string;
  filter_curated_hits?: boolean;
  enable_overrides?: boolean;
  facetFilters?: Record<string, string>;
  q: string;
  query_by: string;
  query_by_weights?: string;
  facet_by: string;
  max_facet_values: number;
  per_page: number;
  page: number;
  sort_by: string;
  filter_by?: string;
  prefix?: boolean;
  infix?: string;
  prioritize_exact_match?: boolean;
  prioritize_token_position?: boolean;
  typo_tokens_threshold?: number;
  min_len_1typo?: number;
  min_len_2typo?: number;
  drop_tokens_threshold?: number;
}

type SearchClient = Pick<TypesenseClient<DocumentDisplayItem>, 'search'>;

export interface DocumentSearchCuration {
  importantContentTypes?: string[];
  recommendationsUrl?: string;
}

export class DocumentSearchService {
  private typesenseClient: SearchClient | null = null;
  private abortController: AbortController | null = null;
  private collectionName: string;
  private recommendedIds: string[] = [];

  constructor(
    typesenseClient: SearchClient | null,
    collectionName: string = DOCUMENT_COLLECTION,
    private curation: DocumentSearchCuration = {},
  ) {
    this.typesenseClient = typesenseClient;
    this.collectionName = collectionName;
  }

  setClient(client: SearchClient | null) {
    this.typesenseClient = client;
  }

  cancelCurrentSearch() {
    if (this.abortController) {
      this.abortController.abort();
    }
  }

  async performSearch(
    filters: DocumentSearchFilters,
    perPage: number,
    isLoadMore = false,
    currentPage = 0,
  ): Promise<{
    hits: DocumentDisplayItem[];
    totalHits: number;
    facets: DocumentFacet[];
    currentPage: number;
    totalPages: number;
  }> {
    if (!this.typesenseClient) {
      throw new Error('Typesense client not initialized');
    }

    // Cancel previous request
    this.cancelCurrentSearch();
    this.abortController = new AbortController();
    const controller = this.abortController;

    // Build search parameters
    const searchParams = this.buildSearchParams(filters, perPage, isLoadMore, currentPage);

    try {
      // Later pages must pin the same ids as the first, or Typesense's page offsets shift.
      let recommendedIds = isLoadMore ? this.recommendedIds : [];
      if (!isLoadMore && this.curation.recommendationsUrl && filters.sort !== 'date_asc') {
        try {
          const url = new URL(this.curation.recommendationsUrl, window.location.origin);
          url.searchParams.set('q', filters.query.trim());
          const result = await apiRequest<{ ids: string[] }>(url.toString(), {
            signal: controller.signal,
          });
          if (result.ok && result.data) {
            recommendedIds = result.data.ids;
          }
        } catch (error) {
          if (controller.signal.aborted) throw error;
          console.warn('Document recommendations unavailable', error);
        }
      }
      if (!isLoadMore) this.recommendedIds = recommendedIds;
      searchParams.enable_overrides = false;
      searchParams.filter_curated_hits = true;
      if (recommendedIds.length)
        searchParams.pinned_hits = recommendedIds
          .map((id, index) => `${id}:${index + 1}`)
          .join(',');
      const response = await this.typesenseClient.search(
        this.collectionName,
        searchParams,
        controller.signal,
      );
      if (controller.signal.aborted) throw new DOMException('Search was cancelled', 'AbortError');

      // Process results
      const hits =
        response.hits?.map((hit) =>
          recommendedIds.includes(String(hit.document.id))
            ? { ...hit.document, _searchRecommended: true }
            : hit.document,
        ) || [];
      const totalHits = response.found || 0;
      const totalPages = Math.ceil(totalHits / perPage);
      const newCurrentPage = isLoadMore ? currentPage + 1 : 1;

      // Process facets
      const facets = this.processFacets(response.facet_counts || []);

      return {
        hits,
        totalHits,
        facets,
        currentPage: newCurrentPage,
        totalPages,
      };
    } catch (error) {
      if (error instanceof Error && error.name === 'AbortError') {
        throw error;
      }
      throw new Error(
        `Search failed: ${error instanceof Error ? error.message : 'Unknown error'}`,
        { cause: error },
      );
    }
  }

  private buildSearchParams(
    filters: DocumentSearchFilters,
    perPage: number,
    isLoadMore: boolean,
    currentPage: number,
  ): SearchParams {
    const query = filters.query.trim();
    const searchParams: SearchParams = {
      ...DOCUMENT_SEARCH_DEFAULTS,
      q: query || '*',
      facet_by: DOCUMENT_FACET_BY,
      max_facet_values: 50,
      per_page: perPage,
      page: isLoadMore ? currentPage + 1 : 1,
      sort_by: this.buildSortExpression(filters, query),
    };

    // Build filter conditions
    searchParams.facetFilters = Object.fromEntries([
      ['tenant_shortname', this.buildFilterConditions({ ...filters, tenants: [] }).join(' && ')],
      ['content_type', this.buildFilterConditions({ ...filters, contentTypes: [] }).join(' && ')],
      ['language', this.buildFilterConditions({ ...filters, languages: [] }).join(' && ')],
      ['is_in_effect', this.buildFilterConditions({ ...filters, effectStatuses: [] }).join(' && ')],
    ]);
    const filterConditions = this.buildFilterConditions(filters);
    if (filterConditions.length > 0) {
      searchParams.filter_by = filterConditions.join(' && ');
    }

    return searchParams;
  }

  /**
   * `explicit` sort choices win outright; otherwise fall back to the smart default
   * (relevance for a real query, newest-first for browsing).
   */
  private buildSortExpression(filters: DocumentSearchFilters, query: string): string {
    switch (filters.sort) {
      case 'date_asc':
        return 'document_date:asc,created_at:asc';
      case 'date_desc':
        return DOCUMENT_BROWSE_SORT;
      default: {
        const types = this.curation.importantContentTypes ?? [];
        const promotion = types.length
          ? `_eval(content_type:=[${types.map(quoteFilterValue).join(',')}]):desc,`
          : '';
        return query && query !== '*'
          ? `_text_match:desc,${promotion}document_date:desc`
          : DOCUMENT_BROWSE_SORT;
      }
    }
  }

  /**
   * `is_in_effect` is optional (absent for documents with no effective/expiration dates —
   * see calculateIsInEffect() in app/Models/Document.php), so "unknown" has to be expressed
   * as "neither true nor false" rather than a literal value. Empty or all-three selected
   * both mean "no restriction".
   */
  private buildEffectStatusFilter(
    statuses: NonNullable<DocumentSearchFilters['effectStatuses']>,
  ): string | null {
    const hasTrue = statuses.includes('true');
    const hasFalse = statuses.includes('false');
    const hasUnknown = statuses.includes('unknown');

    if (statuses.length === 0 || (hasTrue && hasFalse && hasUnknown)) return null;
    if (hasTrue && hasUnknown) return 'is_in_effect:!=false';
    if (hasFalse && hasUnknown) return 'is_in_effect:!=true';
    if (hasTrue && hasFalse) return '(is_in_effect:=true || is_in_effect:=false)';
    if (hasTrue) return 'is_in_effect:=true';
    if (hasFalse) return 'is_in_effect:=false';
    if (hasUnknown) return 'is_in_effect:!=true && is_in_effect:!=false';
    return null;
  }

  private buildFilterConditions(filters: DocumentSearchFilters): string[] {
    const filterConditions: string[] = [DOCUMENT_ACTIVE_FILTER];

    const effectStatusFilter = this.buildEffectStatusFilter(filters.effectStatuses ?? []);
    if (effectStatusFilter) {
      filterConditions.push(effectStatusFilter);
    }

    // Tenant filters - use exact match for each tenant
    if (filters.tenants.length > 0) {
      const tenantConditions = filters.tenants.map((t) => `tenant_shortname:="${t}"`);
      filterConditions.push(`(${tenantConditions.join(' || ')})`);
    }

    // Content type filters - use exact match for each type
    if (filters.contentTypes.length > 0) {
      const typeConditions = filters.contentTypes.map((t) => `content_type:="${t}"`);
      filterConditions.push(`(${typeConditions.join(' || ')})`);
    }

    // Language filters - use exact match for each language
    if (filters.languages.length > 0) {
      const langConditions = filters.languages.map((l) => `language:="${l}"`);
      filterConditions.push(`(${langConditions.join(' || ')})`);
    }

    // Date range filtering
    const dateFilter = this.buildDateFilter(filters.dateRange);
    if (dateFilter) {
      filterConditions.push(dateFilter);
    }

    return filterConditions;
  }

  private buildDateFilter(dateRange: DocumentSearchFilters['dateRange']): string | null {
    if (dateRange.preset === 'custom' && (dateRange.from || dateRange.to)) {
      const fromTimestamp = this.formatDateToTimestamp(dateRange.from) || 0;
      const toTimestamp = this.formatDateToTimestamp(dateRange.to) || Math.floor(Date.now() / 1000);

      if (fromTimestamp > 0 && toTimestamp > 0) {
        return `document_date:[${fromTimestamp}..${toTimestamp}]`;
      }
    } else if (dateRange.preset === 'year-range' && (dateRange.from || dateRange.to)) {
      const fromTimestamp = this.formatDateToTimestamp(dateRange.from) || 0;
      const toTimestamp = this.formatDateToTimestamp(dateRange.to) || Math.floor(Date.now() / 1000);

      if (fromTimestamp > 0 && toTimestamp > 0) {
        return `document_date:[${fromTimestamp}..${toTimestamp}]`;
      }
    } else if (
      dateRange.preset &&
      dateRange.preset !== 'custom' &&
      dateRange.preset !== 'year-range'
    ) {
      const now = Date.now();
      let fromTime: number;

      switch (dateRange.preset) {
        case '1year':
          fromTime = now - 365 * 24 * 60 * 60 * 1000;
          break;
        default:
          fromTime = now - 3 * 30 * 24 * 60 * 60 * 1000;
      }

      const fromTimestamp = Math.floor(fromTime / 1000);
      const toTimestamp = Math.floor(now / 1000);

      return `document_date:[${fromTimestamp}..${toTimestamp}]`;
    }

    return null;
  }

  private formatDateToTimestamp(date: Date | string | undefined | null): number {
    if (!date) return 0;

    let dateObj: Date;
    if (date instanceof Date) {
      dateObj = date;
    } else {
      dateObj = new Date(date);
    }

    if (isNaN(dateObj.getTime())) {
      console.warn('Invalid date provided:', date);
      return 0;
    }

    return Math.floor(dateObj.getTime() / 1000);
  }

  private processFacets(facetCounts: RawFacet[]): DocumentFacet[] {
    return facetCounts.map((facetData) => ({
      field: facetData.field_name,
      label: this.getFacetLabel(facetData.field_name),
      values: (facetData.counts || [])
        .map((countData) => ({
          value: countData.value,
          label: countData.value,
          count: countData.count,
        }))
        .sort((a, b) => b.count - a.count),
    }));
  }

  private getFacetLabel(field: string): string {
    const labels: Record<string, string> = {
      content_type: 'Document Type',
      tenant_shortname: 'Organization',
      language: 'Language',
      document_date: 'Date',
      is_in_effect: 'Status',
    };
    return labels[field] || field;
  }

  async loadInitialFacets(): Promise<DocumentFacet[]> {
    if (!this.typesenseClient) {
      return [];
    }

    try {
      const searchRequest: SearchParams = {
        ...DOCUMENT_QUERY_FIELDS,
        q: '*',
        facet_by: DOCUMENT_FACET_BY,
        max_facet_values: 50,
        per_page: 1,
        page: 1,
        sort_by: DOCUMENT_BROWSE_SORT,
        filter_by: DOCUMENT_ACTIVE_FILTER,
      };

      const response = await this.typesenseClient.search(this.collectionName, searchRequest);

      return this.processFacets(response.facet_counts || []);
    } catch (error) {
      console.error('Failed to load initial facets:', error);
      return [];
    }
  }
}
