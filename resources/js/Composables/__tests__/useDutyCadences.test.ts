import { flushPromises } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, ref, type EffectScope } from 'vue';
import { toast } from 'vue-sonner';

import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

import { useDutyCadences, type DutyCadence } from '../useDutyCadences';

vi.mock('vue-sonner', () => ({
  toast: { success: vi.fn(), error: vi.fn(), info: vi.fn() },
}));

const { stubGlobal, restoreGlobals } = scopedGlobals();

const cadenceA: DutyCadence = {
  id: 'c-2025',
  label: '2025–2026',
  start_date: '2025-07-01',
  end_date: '2026-06-30',
  is_current: false,
};
const cadenceB: DutyCadence = {
  id: 'c-2026',
  label: '2026–2027',
  start_date: '2026-07-01',
  end_date: '2027-06-30',
  is_current: true,
};
const cadenceC: DutyCadence = {
  id: 'c-2027',
  label: '2027–2028',
  start_date: '2027-07-01',
  end_date: '2028-06-30',
  is_current: true,
};

function jsonResponse(body: unknown, status = 200) {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  });
}

interface DeferredFetch {
  signal?: AbortSignal;
  resolve: (response: Response) => void;
  reject: (error: unknown) => void;
}

describe('useDutyCadences', () => {
  const mockFetch = vi.fn();
  let scope: EffectScope;

  beforeEach(() => {
    vi.clearAllMocks();
    stubGlobal('fetch', mockFetch);
    scope = effectScope();
  });

  afterEach(() => {
    scope.stop();
    restoreGlobals();
  });

  function deferFetches(): DeferredFetch[] {
    const pending: DeferredFetch[] = [];
    mockFetch.mockImplementation(
      (_url: string, init?: RequestInit) =>
        new Promise<Response>((resolve, reject) => {
          pending.push({ signal: init?.signal ?? undefined, resolve, reject });
        }),
    );
    return pending;
  }

  it('stays idle when the duty id is null', async () => {
    const dutyId = ref<string | null>(null);
    const { cadences, loading } = scope.run(() => useDutyCadences(dutyId))!;

    await flushPromises();

    expect(mockFetch).not.toHaveBeenCalled();
    expect(cadences.value).toEqual([]);
    expect(loading.value).toBe(false);
  });

  it('loads cadences for a duty and tracks loading', async () => {
    const pending = deferFetches();
    const dutyId = ref<string | null>('duty-1');
    const { cadences, loading } = scope.run(() => useDutyCadences(dutyId))!;

    expect(mockFetch).toHaveBeenCalledTimes(1);
    expect(loading.value).toBe(true);
    expect(cadences.value).toEqual([]);

    pending[0]!.resolve(jsonResponse({ success: true, data: [cadenceA] }));
    await flushPromises();

    expect(cadences.value).toEqual([cadenceA]);
    expect(loading.value).toBe(false);
  });

  it('aborts the old request and never shows the old duty cadences on change', async () => {
    const pending = deferFetches();
    const dutyId = ref<string | null>('duty-1');
    const { cadences, loading } = scope.run(() => useDutyCadences(dutyId))!;

    pending[0]!.resolve(jsonResponse({ success: true, data: [cadenceA] }));
    await flushPromises();
    expect(cadences.value).toEqual([cadenceA]);

    dutyId.value = 'duty-2';
    await nextTick();
    expect(cadences.value).toEqual([]);
    expect(loading.value).toBe(true);

    dutyId.value = 'duty-3';
    await nextTick();
    expect(pending[1]!.signal?.aborted).toBe(true);
    expect(pending[2]!.signal?.aborted).toBe(false);

    // Even if a late response for the aborted duty settles, it must be ignored.
    pending[1]!.resolve(jsonResponse({ success: true, data: [cadenceB] }));
    await flushPromises();
    expect(cadences.value).toEqual([]);
    expect(loading.value).toBe(true);

    pending[2]!.resolve(jsonResponse({ success: true, data: [cadenceC] }));
    await flushPromises();
    expect(cadences.value).toEqual([cadenceC]);
    expect(loading.value).toBe(false);
  });

  it('aborts and clears when duty id becomes null, and reloads when set to the same id again', async () => {
    const pending = deferFetches();
    const dutyId = ref<string | null>('duty-1');
    const { cadences, loading } = scope.run(() => useDutyCadences(dutyId))!;

    dutyId.value = null;
    await nextTick();
    expect(pending[0]!.signal?.aborted).toBe(true);
    expect(loading.value).toBe(false);
    expect(cadences.value).toEqual([]);

    dutyId.value = 'duty-1';
    await nextTick();
    expect(mockFetch).toHaveBeenCalledTimes(2);
    expect(loading.value).toBe(true);

    pending[1]!.resolve(jsonResponse({ success: true, data: [cadenceB] }));
    await flushPromises();
    expect(cadences.value).toEqual([cadenceB]);
    expect(loading.value).toBe(false);
  });

  it('clears cadences without an error toast on HTTP or network failure', async () => {
    mockFetch
      .mockResolvedValueOnce(jsonResponse({ success: false, message: 'Server error' }, 500))
      .mockRejectedValueOnce(new TypeError('Failed to fetch'));

    const dutyId = ref<string | null>('duty-1');
    const { cadences, loading } = scope.run(() => useDutyCadences(dutyId))!;

    await flushPromises();
    expect(cadences.value).toEqual([]);
    expect(loading.value).toBe(false);
    expect(toast.error).not.toHaveBeenCalled();

    dutyId.value = 'duty-2';
    await flushPromises();
    expect(cadences.value).toEqual([]);
    expect(loading.value).toBe(false);
    expect(toast.error).not.toHaveBeenCalled();
  });

  it('aborts an in-flight request when the effect scope stops', () => {
    const pending = deferFetches();
    const dutyId = ref<string | null>('duty-1');
    scope.run(() => useDutyCadences(dutyId));

    expect(pending[0]!.signal?.aborted).toBe(false);
    scope.stop();
    expect(pending[0]!.signal?.aborted).toBe(true);
  });
});
