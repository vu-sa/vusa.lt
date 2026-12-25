export const CALENDAR_COLLECTION = 'calendar';
export const CALENDAR_BROWSE_SORT = 'date:desc';
export const CALENDAR_RELEVANCE_SORT = '_text_match:desc,date:desc';

export const CALENDAR_SEARCH_DEFAULTS = {
  query_by: 'title,title_lt,title_en',
  query_by_weights: '10,8,8',
} as const;
