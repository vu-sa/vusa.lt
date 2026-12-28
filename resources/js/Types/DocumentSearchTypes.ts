
export type DocumentSearchSort = 'relevance' | 'date_desc' | 'date_asc';

/**
 * The three states `calculateIsInEffect()` (app/Models/Document.php) can produce:
 * `true`/`false` when the document has effective/expiration dates, `unknown` when it has
 * neither (indexed as an absent optional field, not a literal null).
 */
export type DocumentEffectStatusValue = 'true' | 'false' | 'unknown';

// Core search interfaces
// A type, not an interface: only a type satisfies BaseSearchFilters' index signature without loosening its keys.
export type DocumentSearchFilters = {
  query: string;
  tenants: string[];
  contentTypes: string[];
  languages: string[];
  dateRange: {
    from?: Date;
    to?: Date;
    preset?: 'recent' | '1year' | 'year-range' | 'custom';
  };
  /** Optional so existing partial-filter object literals elsewhere keep type-checking. */
  sort?: DocumentSearchSort;
  /** Defaults to `['true', 'unknown']` — hides "Negalioja" until explicitly selected. */
  effectStatuses?: DocumentEffectStatusValue[];
};

export interface DocumentFacet {
  field: string;
  label: string;
  values: Array<{
    value: string;
    label: string;
    count: number | null;
    highlighted?: string;
    isSelected?: boolean;
    level?: number; // For hierarchical display (e.g., tenant hierarchy)
  }>;
}

// Search error handling
export interface SearchError {
  type: 'network' | 'server' | 'client' | 'timeout' | 'abort';
  message: string;
  userMessage: string; // User-friendly message
  code?: string | number;
  retryable: boolean;
  timestamp: Date;
}

// Search status and state
export type SearchStatus = 'idle' | 'searching' | 'loading-more' | 'loading-facets' | 'error';

// User preferences
export interface DocumentSearchPreferences {
  viewMode: 'list' | 'compact';
  recentSearches: string[];
}
