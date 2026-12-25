export const MEETING_COLLECTION = 'public_meetings';
export const MEETING_FACET_BY = 'year,month,tenant_shortname,institution_type_title';
export const MEETING_BROWSE_SORT = 'start_time:desc';
export const MEETING_RELEVANCE_SORT = '_text_match:desc,start_time:desc';

export const meetingQueryBy = (locale = 'lt'): string =>
  `title,description,institution_name_${locale}`;

export const meetingSearchDefaults = (locale = 'lt') => ({
  query_by: meetingQueryBy(locale),
  query_by_weights: '10,5,3',
});
