import { flushPromises } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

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

const answer = (views: Record<string, number | null>, available = true) => ({
  ok: true,
  data: { available, days: 30, views },
});

describe('useContentViews', () => {
  it('asks only for rendered rows it has not loaded yet, in one batch per tick', async () => {
    apiRequest
      .mockResolvedValueOnce(answer({ 1: 12, 2: null }))
      .mockResolvedValueOnce(answer({ 3: 4 }));

    const { stateOf } = useContentViews('news');
    expect(stateOf(1)).toEqual({ status: 'loading' });
    stateOf(2);
    await flushPromises();

    expect(stateOf(1)).toEqual({ status: 'ready', views: 12 });
    // null from the server is "unknown", which the cell shows as a dash rather than 0.
    expect(stateOf(2)).toEqual({ status: 'ready', views: null });

    stateOf(3);
    await flushPromises();

    expect(apiRequest).toHaveBeenCalledTimes(2);
    expect(apiRequest.mock.calls[0]?.[0]).toContain('ids%5B%5D=2');
    expect(apiRequest.mock.calls[1]?.[0]).toContain('ids%5B%5D=3');
    expect(apiRequest.mock.calls[1]?.[0]).not.toContain('ids%5B%5D=1');
  });

  it('asks nothing while no cell renders, as with the column hidden', async () => {
    useContentViews('news');
    await flushPromises();

    expect(apiRequest).not.toHaveBeenCalled();
  });

  it('splits a long list into batches the endpoint accepts', async () => {
    apiRequest.mockResolvedValue(answer({}));

    const { stateOf } = useContentViews('page');
    Array.from({ length: 150 }, (_, index) => stateOf(index + 1));
    await flushPromises();

    expect(apiRequest).toHaveBeenCalledTimes(2);
  });

  it('stops asking once analytics turned out to be unavailable', async () => {
    apiRequest.mockResolvedValue(answer({}, false));

    const { stateOf } = useContentViews('calendar');
    stateOf(1);
    await flushPromises();

    stateOf(2);
    await flushPromises();

    expect(apiRequest).toHaveBeenCalledTimes(1);
    expect(stateOf(2)).toEqual({ status: 'unavailable' });
  });

  it('does not ask at all while disabled, e.g. in trash', async () => {
    const { stateOf } = useContentViews('news', false);
    stateOf(1);
    await flushPromises();

    expect(apiRequest).not.toHaveBeenCalled();
  });
});
