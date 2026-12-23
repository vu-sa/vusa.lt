export const INSTITUTION_COLLECTION = 'public_institutions';
export const INSTITUTION_FACET_BY = 'tenant_shortname,type_slugs,has_contacts';
export const INSTITUTION_RELEVANCE_SORT = '_text_match(buckets: 10):desc,display_priority:desc,name_lt:asc';

export const institutionQueryBy = (locale = 'lt'): string => (
  locale === 'en'
    ? 'name_en,name_lt,short_name_en,short_name_lt,alias,current_user_names'
    : 'name_lt,name_en,short_name_lt,short_name_en,alias,current_user_names'
);

export const institutionBrowseSort = (locale = 'lt'): string =>
  `display_priority:desc,has_logo:desc,${locale === 'en' ? 'name_en' : 'name_lt'}:asc`;

export const institutionSearchDefaults = (locale = 'lt') => ({
  query_by: institutionQueryBy(locale),
  query_by_weights: '10,8,6,4,3,5',
  prefix: true,
  infix: 'fallback',
  prioritize_exact_match: true,
  prioritize_token_position: true,
  typo_tokens_threshold: 2,
  min_len_1typo: 3,
  min_len_2typo: 6,
  drop_tokens_threshold: 5,
});
