import { http, router } from '@inertiajs/vue3';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { apiRequest } from '@/Composables/apiRequest';
import {
  initAdminClientCache,
  markAdminDataMutated,
  resetAdminClientCacheState,
} from '@/Plugins/adminClientCache';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

const liveListeners = new Set<(update: unknown) => void>();

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Plugins/inertiaLive', () => ({
  onLiveUpdate: (listener: (update: unknown) => void) => {
    liveListeners.add(listener);
    return () => liveListeners.delete(listener);
  },
}));

const mockRouter = router as unknown as typeof router & {
  __trigger: (eventName: string, event?: unknown) => void;
};
const mockHttp = http as unknown as typeof http & {
  __triggerRequest: (config: unknown) => unknown;
  __triggerResponse: (response: unknown) => unknown;
  __triggerError: (error: unknown) => void;
};

const { stubGlobal, restoreGlobals } = scopedGlobals();
const mockFetch = vi.fn();
let teardown: (() => void) | null = null;

beforeEach(() => {
  vi.clearAllMocks();
  resetAdminClientCacheState();
  liveListeners.clear();
  stubGlobal('fetch', mockFetch);
  teardown = initAdminClientCache();
});

afterEach(() => {
  teardown?.();
  teardown = null;
  restoreGlobals();
});

function navigate(url: string, type: 'initial' | 'visit' | 'history' = 'visit'): void {
  mockRouter.__trigger('navigate', {
    detail: { page: { url }, type },
  });
}

describe('adminClientCache', () => {
  it('flushes prefetches on successful mutating Inertia visits, not on GET visits', () => {
    mockRouter.__trigger('start', { detail: { visit: { id: 'get-1', method: 'get' } } });
    mockRouter.__trigger('success', {
      detail: { page: { url: '/mano/duties' }, visitId: 'get-1' },
    });
    expect(router.flushAll).not.toHaveBeenCalled();

    mockRouter.__trigger('start', { detail: { visit: { id: 'patch-1', method: 'patch' } } });
    mockRouter.__trigger('success', {
      detail: { page: { url: '/mano/duties' }, visitId: 'patch-1' },
    });
    expect(router.flushAll).toHaveBeenCalledTimes(1);
  });

  it('does not flush on cancelled or validation-errored mutating visits', () => {
    mockRouter.__trigger('start', { detail: { visit: { id: 'patch-cancel', method: 'patch' } } });
    mockRouter.__trigger('finish', {
      detail: { visit: { id: 'patch-cancel', method: 'patch', cancelled: true } },
    });
    expect(router.flushAll).not.toHaveBeenCalled();
  });

  it('flushes prefetches when a non-GET apiRequest succeeds', async () => {
    mockFetch.mockResolvedValueOnce(
      new Response(JSON.stringify({ success: true, data: {} }), { status: 200 }),
    );
    await apiRequest('/api/v1/admin/duties', { method: 'GET' });
    expect(router.flushAll).not.toHaveBeenCalled();

    mockFetch.mockResolvedValueOnce(
      new Response(JSON.stringify({ success: false }), { status: 422 }),
    );
    await apiRequest('/api/v1/admin/duties/1', { method: 'PATCH', body: {} });
    expect(router.flushAll).not.toHaveBeenCalled();

    mockFetch.mockResolvedValueOnce(
      new Response(JSON.stringify({ success: true, data: {} }), { status: 200 }),
    );
    await apiRequest('/api/v1/admin/duties/1', { method: 'PATCH', body: {} });
    expect(router.flushAll).toHaveBeenCalledTimes(1);
  });

  it('flushes prefetches on standalone non-GET http requests and ignores Inertia visits', () => {
    mockHttp.__triggerRequest({ method: 'post', headers: { 'X-Inertia': 'true' } });
    mockHttp.__triggerResponse({ status: 200 });
    expect(router.flushAll).not.toHaveBeenCalled();

    mockHttp.__triggerRequest({ method: 'post', headers: {} });
    mockHttp.__triggerError(new Error('422'));
    expect(router.flushAll).not.toHaveBeenCalled();

    mockHttp.__triggerRequest({ method: 'post', headers: {} });
    mockHttp.__triggerResponse({ status: 201 });
    expect(router.flushAll).toHaveBeenCalledTimes(1);
  });

  it('flushes prefetches when a live update arrives from another session', () => {
    liveListeners.forEach((listener) => listener({ channel: 'records.meeting.1', at: 'now' }));

    expect(router.flushAll).toHaveBeenCalledTimes(1);
  });

  it('reloads stale history entries after a mutation, and leaves unmutated history alone', () => {
    navigate('/mano/duties/1', 'initial');
    navigate('/mano/duties', 'visit');

    // Without any mutation, going back to the duty uses history directly with no reload.
    navigate('/mano/duties/1', 'history');
    expect(router.reload).not.toHaveBeenCalled();

    // Unarchive the duty from the list: Inertia redirects back to `/mano/duties`.
    mockRouter.__trigger('start', { detail: { visit: { id: 'unarchive-1', method: 'patch' } } });
    navigate('/mano/duties', 'visit');
    mockRouter.__trigger('success', {
      detail: { page: { url: '/mano/duties' }, visitId: 'unarchive-1' },
    });

    // Returning to `/mano/duties` (which already rendered post-mutation) does not reload.
    navigate('/mano/duties', 'history');
    expect(router.reload).not.toHaveBeenCalled();

    // Returning via history to `/mano/duties/1` (loaded before unarchive) reloads once.
    navigate('/mano/duties/1', 'history');
    expect(router.reload).toHaveBeenCalledTimes(1);
    expect(router.reload).toHaveBeenCalledWith();

    // A second history visit to `/mano/duties/1` without further mutations does not loop.
    navigate('/mano/duties/1', 'history');
    expect(router.reload).toHaveBeenCalledTimes(1);
  });

  it('marks earlier pages stale when markAdminDataMutated is called directly', () => {
    navigate('/mano/institutions/1', 'initial');
    markAdminDataMutated();

    navigate('/mano/institutions/1', 'history');
    expect(router.reload).toHaveBeenCalledTimes(1);
  });

  it('does not reload replaceState query URLs on history navigation unless a mutation happened after load', () => {
    // Load `/mano/users`, client filters rewrite URL via `history.replaceState` to `?duplicates=possible`.
    navigate('/mano/users', 'initial');
    navigate('/mano/users/1', 'visit');

    // No mutation occurred at all -> history back to the replaceState URL must not reload.
    navigate('/mano/users?duplicates=possible', 'history');
    expect(router.reload).not.toHaveBeenCalled();

    // After a prior mutation, a fresh visit to `/mano/users` followed by replaceState must not reload either.
    markAdminDataMutated();
    navigate('/mano/users', 'visit');
    navigate('/mano/users/1', 'visit');
    navigate('/mano/users?duplicates=possible', 'history');
    expect(router.reload).not.toHaveBeenCalled();

    // If a mutation occurs after visiting `/mano/users`, returning to the replaceState URL reloads.
    markAdminDataMutated();
    navigate('/mano/users?duplicates=possible', 'history');
    expect(router.reload).toHaveBeenCalledTimes(1);
  });
});
