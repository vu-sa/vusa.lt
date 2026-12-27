import type { ImageData } from '@/Types/media';

/**
 * API Response Types
 *
 * Standardized response shapes for all API endpoints.
 * Use these types with useApi() composable for type-safe API calls.
 *
 * Response format follows the ApiResponses trait pattern:
 * - Success: { success: true, data: T, message?: string, meta?: object }
 * - Error: { success: false, message: string, errors?: object, code?: string }
 * - Paginated: { success: true, data: T[], meta: { pagination: {...} } }
 */

/**
 * Base API response structure (success case)
 */
export interface ApiSuccessResponse<T = unknown> {
  success: true;
  data: T;
  message?: string;
  meta?: Record<string, unknown>;
}

/**
 * API error response structure
 */
export interface ApiErrorResponse {
  success: false;
  message: string;
  errors?: Record<string, string[]>;
  code?: ApiErrorCode;
}

/**
 * Combined API response type
 */
export type ApiResponse<T = unknown> = ApiSuccessResponse<T> | ApiErrorResponse;

/**
 * Pagination metadata structure
 */
export interface PaginationMeta {
  pagination: {
    total: number;
    per_page: number;
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
  };
}

/**
 * Paginated API response
 */
export interface ApiPaginatedResponse<T = unknown> extends ApiSuccessResponse<T[]> {
  meta: PaginationMeta & Record<string, unknown>;
}

/**
 * Standard API error codes
 */
export type ApiErrorCode =
  | 'NOT_FOUND'
  | 'FORBIDDEN'
  | 'UNAUTHORIZED'
  | 'VALIDATION_ERROR'
  | 'INVALID_PATH'
  | 'INVALID_TYPE'
  | 'SERVER_ERROR';

/*
|--------------------------------------------------------------------------
| Admin API Response Types
|--------------------------------------------------------------------------
*/

/**
 * File browser response
 * Route: GET /api/v1/admin/files
 */
export interface FileBrowserData {
  files: FileItem[];
  directories: DirectoryItem[];
  path: string;
  redirected?: boolean;
}

export interface FileItem {
  path: string;
  name: string;
  type: 'file';
  size: number;
  modified: number;
  mimeType: string;
  url: string;
}

export interface DirectoryItem {
  path: string;
  name: string;
  type: 'directory';
}

/**
 * Tutorial progress response
 * Route: GET /api/v1/admin/tutorials/progress
 */
export interface TutorialProgressData {
  completedTutorials: string[];
}

/*
|--------------------------------------------------------------------------
| Public API Response Types
|--------------------------------------------------------------------------
*/

/**
 * Documents list response
 * Route: GET /api/v1/documents
 */
export interface DocumentData {
  id: number;
  title: string;
  anonymous_url: string;
}

/**
 * Tenant news response
 * Route: GET /api/v1/{lang}/news/{tenant}
 */
export interface TenantNewsData {
  id: number;
  title: string;
  lang: string;
  short: string;
  publish_time: string;
  permalink: string;
  image: string | null;
}

/**
 * Calendar event response
 * Route: GET /api/v1/{lang}/calendar/{tenant}
 */
export interface CalendarEventData {
  id: number;
  title: string;
  date: string;
  end_date?: string | null;
  description?: string | null;
  location?: string | null;
  organizer?: string | null;
  cto_url?: string | null;
  facebook_url?: string | null;
  is_international?: boolean;
  is_all_day?: boolean;
  is_remote?: boolean;
  hero_style?: App.Entities.Calendar['hero_style'];
  main_image_url?: string | null;
  main_image_media?: ImageData | null;
  main_image_focal_point?: string | null;
  event_type?: { id: number; name: string; slug?: string } | null;
  images?: ImageData[];
  tenant?: { id: number; alias?: string; shortname: string; fullname?: string } | null;
  public_url?: string | null;
  googleLink?: string;
}

/**
 * Typesense config response
 * Route: GET /api/v1/typesense/config
 */
export interface TypesenseConfigData {
  host: string;
  port: number;
  protocol: string;
  apiKey: string;
  connectionTimeoutSeconds?: number;
}

export interface AnalyticsTotals {
  pageviews: number;
  visitors: number;
  visits: number;
  bounces: number;
  /** Seconds spent across all visits. */
  totaltime: number;
}

export interface AnalyticsSeriesPoint {
  /** Umami's 'YYYY-MM-DD HH:mm:ss', one per day (or per month over long ranges). */
  date: string;
  pageviews: number;
  visitors: number;
}

/** Umami's channel names: direct, organicSearch, organicSocial, referral, email, llm, paid… */
export interface AnalyticsSources {
  channels: Array<{ channel: string; visitors: number }>;
  referrers: Array<{ domain: string; visitors: number }>;
}

/**
 * Tenant-scoped page-view statistics from the self-hosted Umami instance.
 * Route: GET /api/v1/admin/analytics/overview
 *
 * `available: false` means Umami is unconfigured or unreachable — render an empty state
 * rather than treating it as a failed request.
 */
export interface AnalyticsOverviewData {
  available: boolean;
  period: '7d' | '30d' | '12m';
  hostname: string;
  totals: AnalyticsTotals | null;
  series: AnalyticsSeriesPoint[];
  topPages: Array<{
    path: string;
    views: number;
    kind: 'home' | 'news' | 'page' | 'event' | 'other';
    title: string | null;
    editUrl: string | null;
  }>;
  sources: AnalyticsSources;
}

/**
 * Traffic for a single piece of content since it was published, shown on its edit page.
 */
export interface ContentAnalyticsData {
  available: boolean;
  paths: string[];
  totals: AnalyticsTotals | null;
  series: AnalyticsSeriesPoint[];
  sources: AnalyticsSources;
  since: string;
  dataSince: string;
  /** Published before tracking began, so the totals are a floor. */
  partial: boolean;
}

/** 30-day views per record id for a content list; null means unknown, not zero. */
export interface ContentViewsData {
  available: boolean;
  days: number;
  views: Record<string, number | null>;
}
