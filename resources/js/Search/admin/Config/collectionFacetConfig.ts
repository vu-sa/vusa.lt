import { trans } from 'laravel-vue-i18n';

import { institutionActivityStatuses, meetingCompletionStatuses } from '@/Constants/statusIcons';
/**
 * Collection Facet Configuration
 *
 * Defines facet fields, UI types, and search parameters for each admin collection.
 * These configurations drive the facet sidebar rendering and search API calls.
 */
import { ModelEnum } from '@/Types/enums';

import type { CollectionFacetConfig, SortOption } from '../Types/AdminSearchTypes';
import { ADMIN_SEARCH_FALLBACKS } from './collectionSearchConfig';

/**
 * Meeting collection facet configuration
 */
export const MEETING_FACET_CONFIG: CollectionFacetConfig = {
  facetBy: 'year,completion_status,vote_alignment_status,institution_type_title,tenant_shortnames',
  queryBy: ADMIN_SEARCH_FALLBACKS.meetings.queryBy,
  defaultSortBy: ADMIN_SEARCH_FALLBACKS.meetings.defaultSort,
  fields: [
    {
      field: 'year',
      label: 'Metai',
      type: 'year-pills',
      icon: 'Calendar',
      defaultOpen: true,
      sortBy: 'alpha', // Years sorted descending
    },
    {
      field: 'completion_status',
      label: 'Būsena',
      type: 'checkbox',
      icon: 'CheckCircle',
      defaultOpen: true,
      sortBy: 'count',
    },
    {
      field: 'vote_alignment_status',
      label: 'search.facets.vote_alignment',
      type: 'checkbox',
      icon: 'Vote',
      defaultOpen: false,
      sortBy: 'count',
    },
    {
      field: 'institution_type_title',
      label: 'Institucijos tipas',
      type: 'checkbox',
      icon: 'Building2',
      defaultOpen: false,
      maxValues: 10,
      sortBy: 'count',
    },
    {
      field: 'tenant_shortnames',
      label: 'forms.fields.tenant',
      type: 'checkbox',
      icon: 'Users',
      defaultOpen: false,
      maxValues: 15,
      sortBy: 'count',
    },
    {
      // Not in facetBy, so it is never listed as a facet; it only carries the
      // "Mano institucijos" quick filter through the URL and the filter string.
      field: 'institution_ids',
      label: 'Mano institucijos',
      type: 'checkbox',
    },
  ],
};

/**
 * Agenda items collection facet configuration
 */
export const AGENDA_ITEM_FACET_CONFIG: CollectionFacetConfig = {
  facetBy:
    'meeting_year,type,template,institution_type_ids,student_vote,decision,has_student_position,student_benefit,is_complete,brought_by_students,vote_alignment_status,tenant_shortnames',
  queryBy: ADMIN_SEARCH_FALLBACKS.agenda_items.queryBy,
  defaultSortBy: ADMIN_SEARCH_FALLBACKS.agenda_items.defaultSort,
  fields: [
    {
      field: 'meeting_year',
      label: 'search.facets.meeting_year',
      type: 'year-pills',
      icon: 'Calendar',
      defaultOpen: true,
      sortBy: 'alpha',
    },
    {
      field: 'is_complete',
      label: 'search.facets.completion',
      type: 'checkbox',
      icon: 'CheckCircle',
      defaultOpen: true,
      sortBy: 'count',
    },
    {
      field: 'type',
      label: 'Tipas',
      type: 'checkbox',
      icon: 'Tag',
      defaultOpen: true,
      sortBy: 'count',
    },
    {
      field: 'template',
      label: 'search.facets.template',
      type: 'checkbox',
      icon: 'ClipboardList',
      defaultOpen: false,
      sortBy: 'count',
    },
    {
      field: 'institution_type_ids',
      label: 'types.institutionType.singular',
      type: 'checkbox',
      icon: 'Building2',
      defaultOpen: false,
      maxValues: 50,
      sortBy: 'count',
    },
    {
      field: 'student_vote',
      label: 'Studentų balsas',
      type: 'checkbox',
      icon: 'ThumbsUp',
      defaultOpen: false,
      sortBy: 'count',
    },
    {
      field: 'decision',
      label: 'Sprendimas',
      type: 'checkbox',
      icon: 'Gavel',
      defaultOpen: false,
      sortBy: 'count',
    },
    {
      field: 'student_benefit',
      label: 'Nauda studentams',
      type: 'checkbox',
      icon: 'Scale',
      defaultOpen: false,
      sortBy: 'count',
    },
    {
      field: 'has_student_position',
      label: 'meetings.item.student_position',
      type: 'checkbox',
      icon: 'Tag',
      defaultOpen: false,
      sortBy: 'count',
    },
    {
      field: 'brought_by_students',
      label: 'Pateikė studentai',
      type: 'checkbox',
      icon: 'UserCheck',
      defaultOpen: false,
      sortBy: 'count',
    },
    {
      field: 'vote_alignment_status',
      label: 'search.facets.vote_alignment',
      type: 'checkbox',
      icon: 'Vote',
      defaultOpen: false,
      sortBy: 'count',
    },
    {
      field: 'tenant_shortnames',
      label: 'forms.fields.tenant',
      type: 'checkbox',
      icon: 'Users',
      defaultOpen: false,
      maxValues: 15,
      sortBy: 'count',
    },
  ],
};

/**
 * News collection facet configuration
 */
export const NEWS_FACET_CONFIG: CollectionFacetConfig = {
  facetBy: 'lang,tenant_shortname,draft',
  queryBy: ADMIN_SEARCH_FALLBACKS.news.queryBy,
  defaultSortBy: ADMIN_SEARCH_FALLBACKS.news.defaultSort,
  fields: [
    {
      field: 'lang',
      label: 'Kalba',
      type: 'checkbox',
      icon: 'Globe',
      defaultOpen: true,
      sortBy: 'count',
    },
    {
      field: 'tenant_shortname',
      label: 'forms.fields.tenant',
      type: 'checkbox',
      icon: 'Users',
      defaultOpen: false,
      maxValues: 15,
      sortBy: 'count',
    },
    {
      field: 'draft',
      label: 'Juodraštis',
      type: 'checkbox',
      icon: 'PencilLine',
      defaultOpen: false,
      sortBy: 'count',
    },
  ],
};

/**
 * Page collection facet configuration
 */
export const PAGE_FACET_CONFIG: CollectionFacetConfig = {
  facetBy: 'lang,tenant_shortname,is_active',
  queryBy: ADMIN_SEARCH_FALLBACKS.pages.queryBy,
  defaultSortBy: ADMIN_SEARCH_FALLBACKS.pages.defaultSort,
  fields: [
    {
      field: 'lang',
      label: 'Kalba',
      type: 'checkbox',
      icon: 'Globe',
      defaultOpen: true,
      sortBy: 'count',
    },
    {
      field: 'tenant_shortname',
      label: 'forms.fields.tenant',
      type: 'checkbox',
      icon: 'Users',
      defaultOpen: false,
      maxValues: 15,
      sortBy: 'count',
    },
    {
      field: 'is_active',
      label: 'Aktyvus',
      type: 'checkbox',
      icon: 'CheckCircle',
      defaultOpen: false,
      sortBy: 'count',
    },
  ],
};

/**
 * Calendar collection facet configuration
 */
export const CALENDAR_FACET_CONFIG: CollectionFacetConfig = {
  facetBy: 'tenant_name,lang',
  queryBy: ADMIN_SEARCH_FALLBACKS.calendar.queryBy,
  defaultSortBy: ADMIN_SEARCH_FALLBACKS.calendar.defaultSort,
  fields: [
    {
      field: 'tenant_name',
      label: 'forms.fields.tenant',
      type: 'checkbox',
      icon: 'Users',
      defaultOpen: true,
      maxValues: 15,
      sortBy: 'count',
    },
    {
      field: 'lang',
      label: 'Kalba',
      type: 'checkbox',
      icon: 'Globe',
      defaultOpen: false,
      sortBy: 'count',
    },
  ],
};

/**
 * Institution collection facet configuration (for future use)
 */
export const INSTITUTION_FACET_CONFIG: CollectionFacetConfig = {
  facetBy: 'tenant_shortname,type_titles,activity_status,is_archived',
  queryBy: ADMIN_SEARCH_FALLBACKS.institutions.queryBy,
  defaultSortBy: ADMIN_SEARCH_FALLBACKS.institutions.defaultSort,
  fields: [
    {
      field: 'tenant_shortname',
      label: 'forms.fields.tenant',
      type: 'checkbox',
      icon: 'Users',
      defaultOpen: true,
      maxValues: 15,
      sortBy: 'count',
    },
    {
      field: 'type_titles',
      label: 'Tipas',
      type: 'checkbox',
      icon: 'Building2',
      entityType: ModelEnum.INSTITUTION_TYPE,
      defaultOpen: false,
      maxValues: 15,
      sortBy: 'count',
    },
    // The ViSAK overview numbers link here (`?activity_status=overdue`).
    {
      field: 'activity_status',
      label: 'search.facets.activity',
      type: 'checkbox',
      icon: 'CalendarCheck',
      defaultOpen: false,
      sortBy: 'count',
    },
    {
      field: 'is_archived',
      label: 'Būsena',
      type: 'checkbox',
      icon: 'CheckCircle',
      defaultOpen: false,
      sortBy: 'count',
    },
  ],
};

/**
 * Resource collection facet configuration
 */
export const RESOURCE_FACET_CONFIG: CollectionFacetConfig = {
  facetBy: 'category_name,tenant_shortname,is_reservable,is_archived',
  queryBy: ADMIN_SEARCH_FALLBACKS.resources.queryBy,
  defaultSortBy: 'main_tenant',
  fields: [
    {
      field: 'tenant_id',
      label: 'forms.fields.tenant',
      type: 'checkbox',
    },
    {
      field: 'category_name',
      label: 'Kategorija',
      type: 'checkbox',
      icon: 'Tag',
      defaultOpen: true,
      sortBy: 'count',
    },
    {
      field: 'tenant_shortname',
      label: 'forms.fields.tenant',
      type: 'checkbox',
      icon: 'Users',
      defaultOpen: false,
      maxValues: 15,
      sortBy: 'count',
    },
    {
      field: 'is_reservable',
      label: 'search.facets.lendable',
      type: 'checkbox',
      icon: 'CalendarCheck',
      defaultOpen: false,
      sortBy: 'count',
    },
    {
      field: 'is_archived',
      label: 'Būsena',
      type: 'checkbox',
      icon: 'CheckCircle',
      defaultOpen: false,
      sortBy: 'count',
    },
  ],
};

/**
 * Duty collection facet configuration
 */
export const DUTY_FACET_CONFIG: CollectionFacetConfig = {
  facetBy: 'tenant_shortname,type_titles',
  queryBy: ADMIN_SEARCH_FALLBACKS.duties.queryBy,
  defaultSortBy: ADMIN_SEARCH_FALLBACKS.duties.defaultSort,
  fields: [
    {
      field: 'tenant_shortname',
      label: 'forms.fields.tenant',
      type: 'checkbox',
      icon: 'Users',
      defaultOpen: true,
      maxValues: 15,
      sortBy: 'count',
    },
    {
      field: 'type_titles',
      label: 'Tipas',
      type: 'checkbox',
      icon: 'Tag',
      entityType: ModelEnum.DUTY_TYPE,
      defaultOpen: false,
      maxValues: 15,
      sortBy: 'count',
    },
  ],
};

/**
 * User collection facet configuration
 */
export const USER_FACET_CONFIG: CollectionFacetConfig = {
  facetBy: 'tenant_shortname,current_duty_names,is_active',
  queryBy: ADMIN_SEARCH_FALLBACKS.users.queryBy,
  defaultSortBy: ADMIN_SEARCH_FALLBACKS.users.defaultSort,
  fields: [
    {
      field: 'tenant_shortname',
      label: 'forms.fields.tenant',
      type: 'checkbox',
      icon: 'Users',
      defaultOpen: true,
      maxValues: 15,
      sortBy: 'count',
    },
    {
      field: 'current_duty_names',
      label: 'Pareigos',
      type: 'checkbox',
      icon: 'Briefcase',
      defaultOpen: false,
      maxValues: 20,
      sortBy: 'count',
    },
    {
      field: 'is_active',
      label: 'Aktyvus',
      type: 'checkbox',
      icon: 'CheckCircle',
      defaultOpen: false,
      sortBy: 'count',
    },
  ],
};

/**
 * Document collection facet configuration
 */
export const DOCUMENT_FACET_CONFIG: CollectionFacetConfig = {
  facetBy: 'document_year,content_type,language_code,tenant_shortname,is_active',
  queryBy: ADMIN_SEARCH_FALLBACKS.documents.queryBy,
  defaultSortBy: ADMIN_SEARCH_FALLBACKS.documents.defaultSort,
  fields: [
    {
      field: 'document_year',
      label: 'Metai',
      type: 'year-pills',
      icon: 'Calendar',
      defaultOpen: true,
      sortBy: 'alpha',
    },
    {
      field: 'content_type',
      label: 'Rūšis',
      type: 'checkbox',
      icon: 'FileText',
      defaultOpen: true,
      maxValues: 30,
      sortBy: 'count',
    },
    {
      field: 'language_code',
      label: 'Kalba',
      type: 'checkbox',
      icon: 'Globe',
      defaultOpen: false,
      sortBy: 'count',
    },
    {
      field: 'tenant_shortname',
      label: 'forms.fields.tenant',
      type: 'checkbox',
      icon: 'Users',
      defaultOpen: false,
      maxValues: 15,
      sortBy: 'count',
    },
    {
      field: 'is_active',
      label: 'Aktyvus',
      type: 'checkbox',
      icon: 'CheckCircle',
      defaultOpen: false,
      sortBy: 'count',
    },
  ],
};

/**
 * Get facet config for a collection
 */
export function getCollectionFacetConfig(collection: string): CollectionFacetConfig | null {
  switch (collection) {
    case 'meetings':
      return MEETING_FACET_CONFIG;
    case 'agenda_items':
      return AGENDA_ITEM_FACET_CONFIG;
    case 'news':
      return NEWS_FACET_CONFIG;
    case 'pages':
      return PAGE_FACET_CONFIG;
    case 'calendar':
      return CALENDAR_FACET_CONFIG;
    case 'institutions':
      return INSTITUTION_FACET_CONFIG;
    case 'resources':
      return RESOURCE_FACET_CONFIG;
    case 'duties':
      return DUTY_FACET_CONFIG;
    case 'documents':
      return DOCUMENT_FACET_CONFIG;
    case 'users':
      return USER_FACET_CONFIG;
    default:
      console.warn(`No facet config for collection: ${collection}`);
      return null;
  }
}

/**
 * Sentinel sort value meaning "rank by Typesense relevance". Resolved to a
 * concrete `_text_match(...)` expression (with the collection's date tiebreak)
 * at search time, so it only makes sense while a query is active.
 */
export const RELEVANCE_SORT_VALUE = 'relevance';

/** The relevance sort option, prepended to every collection's sort list. */
const RELEVANCE_SORT_OPTION: SortOption = {
  value: RELEVANCE_SORT_VALUE,
  label: 'Pagal aktualumą',
  icon: 'Sparkles',
};

/** Resolve display-name sorts in the current locale, including relevance tiebreaks. */
export function resolveSortValue(
  collection: string,
  sortBy: string,
  locale = 'lt',
  mainTenantId?: number | null,
): string {
  const defaultSort =
    collection === 'resources'
      ? 'name_lt:asc'
      : (getCollectionFacetConfig(collection)?.defaultSortBy ?? 'created_at:desc');
  const resolved =
    sortBy === RELEVANCE_SORT_VALUE
      ? `_text_match:desc,${defaultSort}`
      : collection === 'resources' && sortBy === 'main_tenant'
        ? `${mainTenantId ? `_eval(tenant_id:=[${mainTenantId}]):desc,` : ''}name_lt:asc`
        : sortBy;

  return locale === 'en' && (collection === 'duties' || collection === 'resources')
    ? resolved.replace(/\bname_lt:/g, 'name_en:')
    : resolved;
}

/**
 * Sort options for meetings
 */
export const MEETING_SORT_OPTIONS: SortOption[] = [
  { value: 'start_time:desc', label: 'Naujausi pirmi', icon: 'ArrowDown' },
  { value: 'start_time:asc', label: 'Seniausi pirmi', icon: 'ArrowUp' },
  { value: 'title:asc', label: 'Pagal pavadinimą (A–Z)', icon: 'ArrowDownAZ' },
  { value: 'title:desc', label: 'Pagal pavadinimą (Z–A)', icon: 'ArrowUpAZ' },
  { value: 'agenda_items_count:desc', label: 'Daugiausiai klausimų', icon: 'ListOrdered' },
  { value: 'agenda_items_count:asc', label: 'Mažiausiai klausimų', icon: 'ListOrdered' },
  { value: 'created_at:desc', label: 'Naujausiai sukurti', icon: 'ArrowDown' },
  { value: 'created_at:asc', label: 'Seniausiai sukurti', icon: 'ArrowUp' },
  { value: 'updated_at:desc', label: 'Paskutiniai atnaujinti', icon: 'RefreshCw' },
  { value: 'updated_at:asc', label: 'Seniausiai atnaujinti', icon: 'RefreshCw' },
];

/**
 * Sort options for agenda items
 */
export const AGENDA_ITEM_SORT_OPTIONS: SortOption[] = [
  { value: 'meeting_start_time:desc', label: 'Naujausi pirmi', icon: 'ArrowDown' },
  { value: 'meeting_start_time:asc', label: 'Seniausi pirmi', icon: 'ArrowUp' },
  { value: 'title:asc', label: 'Pagal pavadinimą (A–Z)', icon: 'ArrowDownAZ' },
  { value: 'title:desc', label: 'Pagal pavadinimą (Z–A)', icon: 'ArrowUpAZ' },
  { value: 'updated_at:desc', label: 'Paskutiniai atnaujinti', icon: 'RefreshCw' },
  { value: 'created_at:desc', label: 'Naujausiai sukurti', icon: 'ArrowDown' },
  { value: 'created_at:asc', label: 'Seniausiai sukurti', icon: 'ArrowDown' },
  { value: 'updated_at:asc', label: 'Seniausiai atnaujinti', icon: 'RefreshCw' },
];

/**
 * Sort options for news
 */
export const NEWS_SORT_OPTIONS: SortOption[] = [
  { value: 'publish_time:desc', label: 'Naujausi pirmi', icon: 'ArrowDown' },
  { value: 'publish_time:asc', label: 'Seniausi pirmi', icon: 'ArrowUp' },
  { value: 'title:asc', label: 'Pagal pavadinimą (A–Z)', icon: 'ArrowDownAZ' },
  { value: 'title:desc', label: 'Pagal pavadinimą (Z–A)', icon: 'ArrowUpAZ' },
  { value: 'created_at:desc', label: 'Naujausiai sukurti', icon: 'RefreshCw' },
  { value: 'created_at:asc', label: 'Seniausiai sukurti', icon: 'RefreshCw' },
  { value: 'updated_at:desc', label: 'Paskutiniai atnaujinti', icon: 'RefreshCw' },
  { value: 'updated_at:asc', label: 'Seniausiai atnaujinti', icon: 'RefreshCw' },
];

/**
 * Sort options for pages
 */
export const PAGE_SORT_OPTIONS: SortOption[] = [
  { value: 'created_at:desc', label: 'Naujausi pirmi', icon: 'ArrowDown' },
  { value: 'created_at:asc', label: 'Seniausi pirmi', icon: 'ArrowUp' },
  { value: 'title:asc', label: 'Pagal pavadinimą (A–Z)', icon: 'ArrowDownAZ' },
  { value: 'title:desc', label: 'Pagal pavadinimą (Z–A)', icon: 'ArrowUpAZ' },
  { value: 'updated_at:desc', label: 'Paskutiniai atnaujinti', icon: 'RefreshCw' },
  { value: 'updated_at:asc', label: 'Seniausiai atnaujinti', icon: 'RefreshCw' },
];

/**
 * Sort options for calendar
 */
export const CALENDAR_SORT_OPTIONS: SortOption[] = [
  { value: 'date:desc', label: 'Naujausi pirmi', icon: 'ArrowDown' },
  { value: 'date:asc', label: 'Seniausi pirmi', icon: 'ArrowUp' },
  { value: 'title:asc', label: 'Pagal pavadinimą (A–Z)', icon: 'ArrowDownAZ' },
  { value: 'title:desc', label: 'Pagal pavadinimą (Z–A)', icon: 'ArrowUpAZ' },
];

/**
 * Sort options for institutions
 */
export const INSTITUTION_SORT_OPTIONS: SortOption[] = [
  { value: 'created_at:desc', label: 'Naujausi pirmi', icon: 'ArrowDown' },
  { value: 'created_at:asc', label: 'Seniausi pirmi', icon: 'ArrowUp' },
  { value: 'name_lt:asc', label: 'Pagal pavadinimą (A–Z)', icon: 'ArrowDownAZ' },
  { value: 'name_lt:desc', label: 'Pagal pavadinimą (Z–A)', icon: 'ArrowUpAZ' },
  { value: 'updated_at:desc', label: 'Paskutiniai atnaujinti', icon: 'RefreshCw' },
  { value: 'updated_at:asc', label: 'Seniausiai atnaujinti', icon: 'RefreshCw' },
];

/**
 * Sort options for duties
 */
export const DUTY_SORT_OPTIONS: SortOption[] = [
  { value: 'name_lt:asc', label: 'Pagal pavadinimą (A–Z)', icon: 'ArrowDownAZ' },
  { value: 'name_lt:desc', label: 'Pagal pavadinimą (Z–A)', icon: 'ArrowUpAZ' },
  { value: 'created_at:desc', label: 'Naujausi pirmi', icon: 'ArrowDown' },
  { value: 'created_at:asc', label: 'Seniausi pirmi', icon: 'ArrowUp' },
];

/**
 * Sort options for users
 */
export const USER_SORT_OPTIONS: SortOption[] = [
  { value: 'created_at:desc', label: 'Naujausi pirmi', icon: 'ArrowDown' },
  { value: 'created_at:asc', label: 'Seniausi pirmi', icon: 'ArrowUp' },
  { value: 'name:asc', label: 'Pagal vardą (A–Z)', icon: 'ArrowDownAZ' },
  { value: 'name:desc', label: 'Pagal vardą (Z–A)', icon: 'ArrowUpAZ' },
];

/**
 * Sort options for documents
 */
export const DOCUMENT_SORT_OPTIONS: SortOption[] = [
  { value: 'document_date:desc', label: 'Naujausi pirmi', icon: 'ArrowDown' },
  { value: 'document_date:asc', label: 'Seniausi pirmi', icon: 'ArrowUp' },
  { value: 'title:asc', label: 'Pagal pavadinimą (A–Z)', icon: 'ArrowDownAZ' },
  { value: 'title:desc', label: 'Pagal pavadinimą (Z–A)', icon: 'ArrowUpAZ' },
  { value: 'created_at:desc', label: 'Naujausiai sukurti', icon: 'ArrowDown' },
  { value: 'created_at:asc', label: 'Seniausiai sukurti', icon: 'ArrowDown' },
  { value: 'updated_at:desc', label: 'Paskutiniai atnaujinti', icon: 'RefreshCw' },
  { value: 'updated_at:asc', label: 'Seniausiai atnaujinti', icon: 'RefreshCw' },
];

/**
 * Sort options for resources
 */
export const RESOURCE_SORT_OPTIONS: SortOption[] = [
  { value: 'main_tenant', label: 'VU SA ištekliai pirmiausia', icon: 'ArrowDownAZ' },
  { value: 'name_lt:asc', label: 'Pagal pavadinimą (A–Z)', icon: 'ArrowDownAZ' },
  { value: 'name_lt:desc', label: 'Pagal pavadinimą (Z–A)', icon: 'ArrowUpAZ' },
  { value: 'capacity:desc', label: 'search.facets.capacity_max', icon: 'ArrowDown' },
  { value: 'capacity:asc', label: 'search.facets.capacity_min', icon: 'ArrowUp' },
  { value: 'created_at:desc', label: 'Naujausi pirmi', icon: 'ArrowDown' },
  { value: 'created_at:asc', label: 'Seniausi pirmi', icon: 'ArrowUp' },
  { value: 'updated_at:desc', label: 'Paskutiniai atnaujinti', icon: 'RefreshCw' },
  { value: 'updated_at:asc', label: 'Seniausiai atnaujinti', icon: 'RefreshCw' },
];

/**
 * Get sort options for a collection
 */
export function getCollectionSortOptions(collection: string): SortOption[] {
  const baseOptions = ((): SortOption[] => {
    switch (collection) {
      case 'meetings':
        return MEETING_SORT_OPTIONS;
      case 'agenda_items':
        return AGENDA_ITEM_SORT_OPTIONS;
      case 'news':
        return NEWS_SORT_OPTIONS;
      case 'pages':
        return PAGE_SORT_OPTIONS;
      case 'calendar':
        return CALENDAR_SORT_OPTIONS;
      case 'institutions':
        return INSTITUTION_SORT_OPTIONS;
      case 'duties':
        return DUTY_SORT_OPTIONS;
      case 'documents':
        return DOCUMENT_SORT_OPTIONS;
      case 'resources':
        return RESOURCE_SORT_OPTIONS;
      case 'users':
        return USER_SORT_OPTIONS;
      default:
        return [
          { value: 'created_at:desc', label: 'Naujausi pirmi', icon: 'ArrowDown' },
          { value: 'created_at:asc', label: 'Seniausi pirmi', icon: 'ArrowUp' },
        ];
    }
  })();

  return [RELEVANCE_SORT_OPTION, ...baseOptions];
}

/**
 * Human-readable labels for facet values
 */
export const FACET_VALUE_LABELS: Record<string, Record<string, string>> = {
  // One name per state everywhere (U10): the meeting map in Constants/statuses.ts is the source.
  completion_status: {
    complete: meetingCompletionStatuses.complete.label,
    incomplete: meetingCompletionStatuses.incomplete.label,
    no_items: meetingCompletionStatuses.no_items.label,
    partial: 'Iš dalies užpildyta',
  },
  // Meeting values: all_match, mixed, all_mismatch, neutral.
  // Agenda item values: match, mismatch, mixed, incomplete, neutral.
  activity_status: Object.fromEntries(
    Object.entries(institutionActivityStatuses).map(([status, presentation]) => [
      status,
      presentation.label,
    ]),
  ),
  vote_alignment_status: {
    all_match: 'Visi sutampa',
    match: 'search.facets.match',
    mixed: 'Iš dalies sutampa',
    all_mismatch: 'Visi nesutampa',
    mismatch: 'search.facets.mismatch',
    incomplete: 'search.facets.incomplete_information',
    neutral: 'Neutralu',
  },
  student_vote: {
    positive: 'Pritarė',
    negative: 'Nepritarė',
    neutral: 'Susilaikė',
  },
  decision: {
    positive: 'Priimtas',
    negative: 'Nepriimtas',
    neutral: 'Susilaikyta',
  },
  student_benefit: {
    positive: 'Palanku',
    negative: 'Nepalanku',
    neutral: 'Neutralu',
  },
  is_complete: {
    true: 'search.facets.complete',
    false: 'search.facets.partly_complete',
  },
  has_student_position: {
    true: 'Įrašyta',
    false: 'search.facets.not_recorded',
  },
  brought_by_students: {
    true: 'common.yes',
    false: 'common.no',
  },
  is_reservable: {
    true: 'common.yes',
    false: 'common.no',
  },
};

/**
 * Get human-readable label for a facet value
 */
export function getFacetValueLabel(field: string, value: string): string {
  const label = FACET_VALUE_LABELS[field]?.[value];

  // Some labels are keys borrowed from a status map, so they translate here rather than at each caller.
  return label ? trans(label) : value;
}
