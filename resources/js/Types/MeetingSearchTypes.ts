// Meeting search interfaces - adapted from DocumentSearchTypes

export type MeetingSearchSort = 'relevance' | 'date_desc' | 'date_asc';

// Core search interfaces
// A type, not an interface: only a type satisfies BaseSearchFilters' index signature without loosening its keys.
export type MeetingSearchFilters = {
  query: string;
  tenants: string[];
  institutionTypes: string[];
  years: number[];
  successRateRanges: string[]; // 'high', 'medium', 'low'
  dateRange: {
    from?: Date;
    to?: Date;
    preset?: 'recent' | '1year' | 'year-range' | 'custom';
  };
  /** Optional so existing partial-filter object literals elsewhere keep type-checking. */
  sort?: MeetingSearchSort;
};

export interface MeetingFacet {
  field: string;
  label: string;
  values: Array<{
    value: string;
    label: string;
    count: number | null;
    highlighted?: string;
    isSelected?: boolean;
    level?: number;
  }>;
}

// Meeting-specific preferences
export interface MeetingSearchPreferences {
  viewMode: 'list' | 'compact';
  recentSearches: string[];
}

// Meeting search result processing
export interface ProcessedMeetingSearchResult {
  hits: MeetingSearchDocument[];
  totalHits: number;
  facets: MeetingFacet[];
  currentPage: number;
  totalPages: number;
}

export interface MeetingSearchDocument {
  id: string | number;
  /** Unix timestamp in seconds. */
  start_time: number;
  institution_id?: string | number;
  institution_name_lt?: string;
  institution_name_en?: string;
  agenda_items_count?: number;
  vote_matches?: number;
  vote_mismatches?: number;
  outcome_mixed?: number;
  vote_alignment_status?: 'all_match' | 'mixed' | 'all_mismatch' | 'neutral';
  [key: string]: unknown;
}
