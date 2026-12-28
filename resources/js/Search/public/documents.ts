export const DOCUMENT_COLLECTION = 'documents';
export const DOCUMENT_ACTIVE_FILTER = 'is_active:=true';
export const DOCUMENT_BROWSE_SORT = 'document_date:desc,created_at:desc';
export const DOCUMENT_FACET_BY =
  'content_type,tenant_shortname,language,document_date,is_in_effect';

export const DOCUMENT_QUERY_FIELDS = {
  query_by: 'title,summary,content_type,document_year,document_date_formatted',
  query_by_weights: '10,3,2,6,4',
} as const;

export const DOCUMENT_SEARCH_DEFAULTS = {
  ...DOCUMENT_QUERY_FIELDS,
  prefix: true,
  infix: 'fallback',
  prioritize_exact_match: true,
  prioritize_token_position: true,
  typo_tokens_threshold: 2,
  min_len_1typo: 4,
  min_len_2typo: 7,
  drop_tokens_threshold: 10,
} as const;
