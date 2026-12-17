import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises } from '@vue/test-utils';
import { nextTick, ref } from 'vue';

import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

import { useContentViews } from '../useContentViews';

const apiRequest = vi.fn();

vi.mock('@/Composables/useApi', () => ({
  apiRequest: (...args: unknown[]) => apiRequest(...args),
}));

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

beforeEach(() => {
  apiRequest.mockReset();
  stubGlobal('route', () => '/api/views');
});

const answer = (views: Record<string, number | null>, available = true) => ({ ok: true, data: { available, days: 30, views } });

describe('useContentViews', () => {
  it('asks only for rows it has not loaded yet', async () => {
    apiRequest.mockResolvedValueOnce(answer({ 1: 12, 2: null })).mockResolvedValueOnce(answer({ 3: 4 }));
    const ids = ref([1, 2]);

    const { stateOf } = useContentViews('news', ids);
    await flushPromises();

    expect(stateOf(1)).toEqual({ status: 'ready', views: 12 });
    // null from the server is "unknown", which the cell shows as a dash rather than 0.
    expect(stateOf(2)).toEqual({ status: 'ready', views: null });

    ids.value = [1, 2, 3];
    await nextTick();
    await flushPromises();

    expect(apiRequest).toHaveBeenCalledTimes(2);
    expect(apiRequest.mock.calls[1]?.[0]).toContain('ids%5B%5D=3');
    expect(apiRequest.mock.calls[1]?.[0]).not.toContain('ids%5B%5D=1');
  });

  it('splits a long list into batches the endpoint accepts', async () => {
    apiRequest.mockResolvedValue(answer({}));

    useContentViews('page', Array.from({ length: 150 }, (_, index) => index + 1));
    await flushPromises();

    expect(apiRequest).toHaveBeenCalledTimes(2);
  });

  it('stops asking once analytics turned out to be unavailable', async () => {
    apiRequest.mockResolvedValue(answer({}, false));
    const ids = ref([1]);

    const { stateOf } = useContentViews('calendar', ids);
    await flushPromises();

    ids.value = [1, 2];
    await nextTick();
    await flushPromises();

    expect(apiRequest).toHaveBeenCalledTimes(1);
    expect(stateOf(2)).toEqual({ status: 'unavailable' });
  });

  it('does not ask at all while disabled, e.g. in trash', async () => {
    useContentViews('news', [1, 2], false);
    await flushPromises();

    expect(apiRequest).not.toHaveBeenCalled();
  });
});
