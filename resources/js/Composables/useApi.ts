/**
 * API Composable
 *
 * A thin wrapper around VueUse's useFetch that provides:
 * - Consistent typing with ApiResponse<T>
 * - Automatic auth header handling
 * - Error parsing and toast notifications
 * - Route helper integration
 *
 * Usage:
 * ```ts
 * import { useApi } from '@/Composables/useApi';
 *
 * // Simple GET request
 * const { data, error, isFetching } = useApi<TutorialProgressData>(
 *   route('api.v1.admin.tutorials.progress')
 * );
 *
 * // With options
 * const { data } = useApi<FileBrowserData>(
 *   route('api.admin.files.index', { path: 'public/files' }),
 *   { immediate: false }
 * );
 *
 * // Execute manually
 * await execute();
 * ```
 *
 * When to use this vs Inertia:
 * - USE useApi: Dynamic data refresh, polling, on-demand loading, cross-component data
 * - USE Inertia lazy/defer: Page-bound data, browser history state, initial page render
 */

import { useFetch, type UseFetchOptions, type UseFetchReturn } from '@vueuse/core';
import { computed, type Ref, type ComputedRef, unref } from 'vue';

import {
  jsonHeaders,
  notifySessionExpired,
  SESSION_EXPIRED_STATUS,
} from '@/Composables/apiRequest';
import { useToasts } from '@/Composables/useToasts';
import type { ApiResponse } from '@/Types/api.d';

export { apiRequest, type ApiRequestOptions, type ApiResult } from '@/Composables/apiRequest';

/**
 * Options for useApi composable
 */
export interface UseApiOptions<T = unknown> extends Omit<
  UseFetchOptions,
  'beforeFetch' | 'afterFetch' | 'onFetchError'
> {
  /**
   * Show toast notification on error (default: true)
   */
  showErrorToast?: boolean;

  /**
   * Show toast notification on success (default: false)
   */
  showSuccessToast?: boolean;

  /**
   * Custom success message (uses response message if not provided)
   */
  successMessage?: string;

  /**
   * Custom error message (uses response message if not provided)
   */
  errorMessage?: string;

  /**
   * Transform data after successful response
   */
  transform?: (data: T) => T;
}

/**
 * Return type for useApi
 */
export interface UseApiReturn<T> {
  /** Unwrapped data from successful response */
  data: ComputedRef<T | null>;

  /** Raw API response (useful for checking success/error) */
  response: Ref<ApiResponse<T> | null>;

  /** Error message from failed response */
  error: ComputedRef<string | null>;

  /** Whether request is in progress */
  isFetching: Ref<boolean>;

  /** Whether request has completed at least once */
  isFinished: Ref<boolean>;

  /** Whether the response was successful */
  isSuccess: ComputedRef<boolean>;

  /** Execute or re-execute the request */
  execute: () => Promise<void>;

  /** Abort current request */
  abort: () => void;
}

/**
 * Make type-safe API calls with consistent error handling
 *
 * @typeParam T - The type of the inner `data` payload in ApiResponse.
 *   This is NOT the full response wrapper - useApi automatically unwraps
 *   `{success: true, data: T}` to just `T` in the returned `data` computed ref.
 *   Use `isSuccess` to check if the request was successful.
 *
 * @param url - API endpoint URL (use route() helper)
 * @param options - Fetch options
 */
export function useApi<T = unknown>(
  url: string | Ref<string>,
  options: UseApiOptions<T> = {},
): UseApiReturn<T> {
  return useApiFetch(url, options);
}

type MutationMethod = 'POST' | 'PUT' | 'PATCH' | 'DELETE';

function useApiFetch<T, B>(
  url: string | Ref<string>,
  options: UseApiOptions<T>,
  mutation?: { method: MutationMethod; body?: B | Ref<B> },
): UseApiReturn<T> {
  const {
    showErrorToast = true,
    showSuccessToast = mutation !== undefined,
    successMessage,
    errorMessage,
    transform,
    ...fetchOptions
  } = options;

  const toasts = useToasts();

  // Use VueUse's useFetch
  const fetchReturn: UseFetchReturn<ApiResponse<T>> = useFetch<ApiResponse<T>>(url, {
    ...fetchOptions,
    ...(mutation && { immediate: false }),
    beforeFetch({ options }) {
      options.headers = {
        ...options.headers,
        ...jsonHeaders(mutation !== undefined),
      };
      options.credentials = 'same-origin';
      if (mutation) {
        options.method = mutation.method;
        if (mutation.body) {
          options.body = JSON.stringify(unref(mutation.body));
        }
      }
      return { options };
    },
    afterFetch(ctx) {
      // Parse JSON response
      if (typeof ctx.data === 'string') {
        try {
          ctx.data = JSON.parse(ctx.data);
        } catch {
          // Keep as-is if not JSON
        }
      }

      if (ctx.data === null || ctx.data === undefined) {
        if (showErrorToast) {
          toasts.error(errorMessage || 'No response from server');
        }
        return ctx;
      }

      if (typeof ctx.data === 'object') {
        if (ctx.data.success === true && showSuccessToast) {
          toasts.success(successMessage || ctx.data.message || 'Success');
        } else if (ctx.data.success === false && showErrorToast) {
          toasts.error(errorMessage || ctx.data.message || 'An error occurred');
        }
      }

      return ctx;
    },
    onFetchError(ctx) {
      // VueUse resets statusCode on each execute(), whereas ctx.response keeps the prior attempt's response.
      const isSessionExpired = fetchReturn.statusCode.value === SESSION_EXPIRED_STATUS;
      if (isSessionExpired) {
        notifySessionExpired();
      }
      // Try to parse error response
      if (typeof ctx.data === 'string') {
        try {
          ctx.data = JSON.parse(ctx.data);
        } catch {
          ctx.data = {
            success: false,
            message: ctx.error?.message || 'Network error',
            code: 'SERVER_ERROR',
          };
        }
      } else if (!ctx.data) {
        // Handle case where data is null/undefined on error
        ctx.data = {
          success: false,
          message: ctx.error?.message || 'Network error',
          code: 'SERVER_ERROR',
        };
      }

      const isAbort = (ctx.error as { name?: string } | null | undefined)?.name === 'AbortError';
      if (!isSessionExpired && !isAbort && showErrorToast) {
        const dataMessage =
          typeof ctx.data === 'object' &&
          ctx.data !== null &&
          'message' in ctx.data &&
          typeof ctx.data.message === 'string'
            ? ctx.data.message
            : undefined;
        toasts.error(errorMessage || dataMessage || ctx.error?.message || 'An error occurred');
      }

      return ctx;
    },
  }).json<ApiResponse<T>>();

  // Computed: unwrap data from successful response
  const data = computed<T | null>(() => {
    const rawData = unref(fetchReturn.data);
    if (
      rawData &&
      typeof rawData === 'object' &&
      'success' in rawData &&
      rawData.success === true &&
      'data' in rawData
    ) {
      const responseData = rawData.data as T;
      return transform ? transform(responseData) : responseData;
    }
    return null;
  });

  // Computed: extract error message
  const error = computed<string | null>(() => {
    const rawData = unref(fetchReturn.data);
    if (rawData && rawData.success === false) {
      return rawData.message || 'An error occurred';
    }
    if (fetchReturn.error.value) {
      return fetchReturn.error.value.message || 'Network error';
    }
    return null;
  });

  // Computed: check if successful
  const isSuccess = computed<boolean>(() => {
    const rawData = unref(fetchReturn.data);
    return rawData !== null && rawData !== undefined && rawData?.success === true;
  });

  const execute = async (): Promise<void> => {
    await fetchReturn.execute();
  };

  return {
    data,
    response: fetchReturn.data as Ref<ApiResponse<T> | null>,
    error,
    isFetching: fetchReturn.isFetching,
    isFinished: fetchReturn.isFinished,
    isSuccess,
    execute,
    abort: fetchReturn.abort,
  };
}

/**
 * Make a POST/PUT/PATCH/DELETE API call
 *
 * @typeParam T - The type of the inner `data` payload in ApiResponse.
 *   This is NOT the full response wrapper - useApiMutation automatically unwraps
 *   `{success: true, data: T}` to just `T` in the returned `data` computed ref.
 *   Use `isSuccess` to check if the request was successful.
 * @typeParam B - The type of the request body
 *
 * @param url - API endpoint URL
 * @param method - HTTP method
 * @param body - Request body
 * @param options - Fetch options
 */
export function useApiMutation<T = unknown, B = unknown>(
  url: string | Ref<string>,
  method: 'POST' | 'PUT' | 'PATCH' | 'DELETE' = 'POST',
  body?: B | Ref<B>,
  options: UseApiOptions<T> = {},
): UseApiReturn<T> {
  return useApiFetch(url, options, { method, body });
}
