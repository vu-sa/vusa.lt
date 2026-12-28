import { flushPromises } from '@vue/test-utils';
import { describe, test, expect, vi, beforeEach, afterEach } from 'vite-plus/test';
import { nextTick, ref } from 'vue';
import { toast } from 'vue-sonner';

import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

import { useApi, useApiMutation } from '../useApi';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('vue-sonner', () => ({
  toast: {
    success: vi.fn(),
    error: vi.fn(),
    info: vi.fn(),
  },
}));
const mockFetch = vi.fn();
beforeEach(() => {
  stubGlobal('fetch', mockFetch);
});

describe('useApiMutation', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  test('should correctly parse successful JSON response with success: true', async () => {
    const mockResponse = {
      success: true,
      data: {
        is_followed: true,
        message: 'Institution followed',
      },
    };

    mockFetch.mockResolvedValueOnce({
      ok: true,
      status: 200,
      headers: new Headers({ 'content-type': 'application/json' }),
      json: () => Promise.resolve(mockResponse),
      text: () => Promise.resolve(JSON.stringify(mockResponse)),
      clone() {
        return this;
      },
    });

    const { execute, isSuccess, data } = useApiMutation<{
      is_followed: boolean;
      message: string;
    }>('/api/v1/admin/institutions/test-id/follow', 'POST', undefined, {
      showSuccessToast: false,
      showErrorToast: false,
    });
    await execute();
    await nextTick();
    expect(isSuccess.value).toBe(true);
    expect(data.value).toEqual({
      is_followed: true,
      message: 'Institution followed',
    });
  });

  test('should handle unfollow (DELETE) request correctly', async () => {
    const mockResponse = {
      success: true,
      data: {
        is_followed: false,
        message: 'Institucija nebestebima',
      },
    };

    mockFetch.mockResolvedValueOnce({
      ok: true,
      status: 200,
      headers: new Headers({ 'content-type': 'application/json' }),
      json: () => Promise.resolve(mockResponse),
      text: () => Promise.resolve(JSON.stringify(mockResponse)),
      clone() {
        return this;
      },
    });

    const { execute, isSuccess, data } = useApiMutation<{
      is_followed: boolean;
      message: string;
    }>('/api/v1/admin/institutions/test-id/unfollow', 'DELETE', undefined, {
      showSuccessToast: false,
      showErrorToast: false,
    });

    await execute();
    await nextTick();

    expect(isSuccess.value).toBe(true);
    expect(data.value?.is_followed).toBe(false);
  });

  test('shows only the session-expired toast on 419', async () => {
    const body = { message: 'CSRF token mismatch.' };
    mockFetch.mockResolvedValueOnce({
      ok: false,
      status: 419,
      headers: new Headers({ 'content-type': 'application/json' }),
      json: () => Promise.resolve(body),
      text: () => Promise.resolve(JSON.stringify(body)),
      clone() {
        return this;
      },
    });

    const { execute } = useApiMutation('/api/v1/admin/institutions/test-id/follow', 'POST');
    await execute();

    expect(toast.error).toHaveBeenCalledOnce();
    expect(vi.mocked(toast.error).mock.calls[0]?.[1]).toMatchObject({ id: 'session-expired' });
  });

  test('shows success toast by default and does not double-toast on error', async () => {
    const okBody = { success: true, data: { saved: true }, message: 'Mutation saved' };
    mockFetch.mockResolvedValueOnce({
      ok: true,
      status: 200,
      headers: new Headers({ 'content-type': 'application/json' }),
      json: () => Promise.resolve(okBody),
      text: () => Promise.resolve(JSON.stringify(okBody)),
      clone() {
        return this;
      },
    });

    const okMutation = useApiMutation('/api/v1/admin/items', 'POST');
    await okMutation.execute();
    expect(toast.success).toHaveBeenCalledOnce();
    expect(toast.success).toHaveBeenCalledWith('Mutation saved');

    const failBody = { success: false, message: 'Mutation failed once' };
    mockFetch.mockResolvedValueOnce({
      ok: false,
      status: 422,
      headers: new Headers({ 'content-type': 'application/json' }),
      json: () => Promise.resolve(failBody),
      text: () => Promise.resolve(JSON.stringify(failBody)),
      clone() {
        return this;
      },
    });

    const failMutation = useApiMutation('/api/v1/admin/items', 'POST');
    await failMutation.execute();
    expect(toast.error).toHaveBeenCalledOnce();
    expect(toast.error).toHaveBeenCalledWith('Mutation failed once');
  });
});

function jsonResponse(body: unknown, status = 200) {
  return {
    ok: status >= 200 && status < 300,
    status,
    headers: new Headers({ 'content-type': 'application/json' }),
    json: () => Promise.resolve(body),
    text: () => Promise.resolve(JSON.stringify(body)),
    clone() {
      return this;
    },
  };
}

describe('useApi', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  test('shows an error toast when an immediate request fails', async () => {
    mockFetch.mockResolvedValueOnce(
      jsonResponse({ success: false, message: 'Immediate request failed' }, 500),
    );

    useApi('/api/v1/admin/auto-error');
    await flushPromises();

    expect(toast.error).toHaveBeenCalledOnce();
    expect(toast.error).toHaveBeenCalledWith('Immediate request failed');
  });

  test('shows an error toast when a reactive refetch fails', async () => {
    mockFetch
      .mockResolvedValueOnce(jsonResponse({ success: true, data: { count: 1 } }, 200))
      .mockResolvedValueOnce(jsonResponse({ success: false, message: 'Refetch failed' }, 500));

    const url = ref('/api/v1/admin/items?page=1');
    useApi(url, { refetch: true });
    await flushPromises();
    expect(toast.error).not.toHaveBeenCalled();

    url.value = '/api/v1/admin/items?page=2';
    await flushPromises();

    expect(toast.error).toHaveBeenCalledOnce();
    expect(toast.error).toHaveBeenCalledWith('Refetch failed');
  });

  test('respects showErrorToast: false and custom errorMessage on automatic requests', async () => {
    mockFetch.mockResolvedValueOnce(
      jsonResponse({ success: false, message: 'Suppressed failure' }, 500),
    );
    useApi('/api/v1/admin/silent', { showErrorToast: false });
    await flushPromises();
    expect(toast.error).not.toHaveBeenCalled();

    mockFetch.mockResolvedValueOnce(
      jsonResponse({ success: false, message: 'Backend detail' }, 500),
    );
    useApi('/api/v1/admin/custom', { errorMessage: 'Custom automatic failure' });
    await flushPromises();
    expect(toast.error).toHaveBeenCalledOnce();
    expect(toast.error).toHaveBeenCalledWith('Custom automatic failure');
  });

  test('does not double-toast when execute() is called manually', async () => {
    mockFetch.mockResolvedValueOnce(
      jsonResponse({ success: false, message: 'Manual execute failure' }, 500),
    );

    const { execute } = useApi('/api/v1/admin/manual', { immediate: false });
    await execute();

    expect(toast.error).toHaveBeenCalledOnce();
    expect(toast.error).toHaveBeenCalledWith('Manual execute failure');
  });

  test('shows only the session-expired toast on 419 for automatic requests', async () => {
    mockFetch.mockResolvedValueOnce(jsonResponse({ message: 'CSRF token mismatch.' }, 419));

    useApi('/api/v1/admin/expired');
    await flushPromises();

    expect(toast.error).toHaveBeenCalledOnce();
    expect(vi.mocked(toast.error).mock.calls[0]?.[1]).toMatchObject({ id: 'session-expired' });
  });

  test('shows a generic error toast when an offline retry follows a 419', async () => {
    mockFetch
      .mockResolvedValueOnce(jsonResponse({ message: 'CSRF token mismatch.' }, 419))
      .mockRejectedValueOnce(new TypeError('Failed to fetch'));

    const { execute } = useApi('/api/v1/admin/retry-after-419', { immediate: false });

    await execute();
    expect(toast.error).toHaveBeenCalledOnce();
    expect(vi.mocked(toast.error).mock.calls[0]?.[1]).toMatchObject({ id: 'session-expired' });

    await execute();
    expect(toast.error).toHaveBeenCalledTimes(2);
    expect(toast.error).toHaveBeenLastCalledWith('Failed to fetch');
  });
});
