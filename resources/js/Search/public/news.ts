export const NEWS_COLLECTION = 'public_news';
export const NEWS_BROWSE_SORT = 'publish_time:desc';
export const NEWS_RELEVANCE_SORT = '_text_match:desc,publish_time:desc';

export const NEWS_SEARCH_DEFAULTS = {
  query_by: 'title,short',
  query_by_weights: '10,4',
} as const;
