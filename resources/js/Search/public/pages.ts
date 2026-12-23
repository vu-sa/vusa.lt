export const PAGE_COLLECTION = 'public_pages';
export const PAGE_BROWSE_SORT = 'created_at:desc';
export const PAGE_RELEVANCE_SORT = '_text_match:desc,created_at:desc';

export const PAGE_SEARCH_DEFAULTS = {
  query_by: 'title',
} as const;
