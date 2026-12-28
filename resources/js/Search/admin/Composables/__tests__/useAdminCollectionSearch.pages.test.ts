import { usePage, useRemember } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, ref } from 'vue';

import { createMockPage } from '@/tests/helpers/createMockPage';

import { useAdminCollectionSearch } from '../useAdminCollectionSearch';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const search = vi.hoisted(() => ({ searchWithFacets: vi.fn(), totalPages: 20 }));

vi.mock('@/Composables/useAdminSearch', () => ({
  useAdminSearch: () => ({
    config: ref(null),
    isReady: ref(true),
    initialize: vi.fn().mockResolvedValue(undefined),
    hasCollectionAccess: () => true,
    getCollectionApiKey: () => 'key',
    searchWithFacets: search.searchWithFacets,
  }),
}));

async function mountController(
  options: Partial<Parameters<typeof useAdminCollectionSearch>[0]> = {},
) {
  let controller!: ReturnType<typeof useAdminCollectionSearch>;

  mount(
    defineComponent({
      setup() {
        controller = useAdminCollectionSearch({
          collection: 'meetings',
          syncToUrl: true,
          perPage: 2,
          ...options,
        });

        return () => null;
      },
    }),
  );
  await flushPromises();

  return controller;
}

const pagesCalled = () => search.searchWithFacets.mock.calls.map((call) => call[2].page);

beforeEach(() => {
  vi.mocked(usePage).mockReturnValue(createMockPage({ mainTenantId: 7 }));
  localStorage.clear();
  search.totalPages = 20;
  search.searchWithFacets.mockReset();
  search.searchWithFacets.mockImplementation(
    async (_collection: string, _query: string, options: { page: number }) => ({
      hits: [{ id: `a${options.page}` }, { id: `b${options.page}` }],
      totalHits: search.totalPages * 2,
      totalPages: search.totalPages,
      facets: [],
    }),
  );
  window.history.replaceState({}, '', '/mano/meetings');
});

describe('resource collection filters and sorting', () => {
  it('sends the default boost without putting its expression in the URL', async () => {
    window.history.replaceState({}, '', '/mano/resources');
    const controller = await mountController({ collection: 'resources' });

    expect(search.searchWithFacets.mock.calls.at(-1)?.[2].sortBy).toBe(
      '_eval(tenant_id:=[7]):desc,name_lt:asc',
    );
    expect(
      controller.sortOptions.value.some((option) => option.value === controller.sortBy.value),
    ).toBe(true);
    expect(window.location.search).not.toContain('_eval');
  });

  it('keeps an explicit URL sort when searching and remembers it on return', async () => {
    window.history.replaceState({}, '', '/mano/resources?sort=capacity:asc');
    const first = await mountController({ collection: 'resources' });
    first.search('projektorius', true);
    await flushPromises();

    expect(search.searchWithFacets.mock.calls.at(-1)?.[2].sortBy).toBe('capacity:asc');
    expect(new URLSearchParams(window.location.search).get('sort')).toBe('capacity:asc');

    window.history.replaceState({}, '', '/mano/resources');
    const second = await mountController({ collection: 'resources' });

    expect(second.sortBy.value).toBe('capacity:asc');
  });

  it('lets the dropdown switch between name order and the resource default', async () => {
    window.history.replaceState({}, '', '/mano/resources');
    const controller = await mountController({ collection: 'resources' });
    controller.setSortBy('name_lt:desc');
    await flushPromises();

    expect(search.searchWithFacets.mock.calls.at(-1)?.[2].sortBy).toBe('name_lt:desc');
    expect(new URLSearchParams(window.location.search).get('sort')).toBe('name_lt:desc');

    controller.setSortBy('main_tenant');
    await flushPromises();

    expect(search.searchWithFacets.mock.calls.at(-1)?.[2].sortBy).toBe(
      '_eval(tenant_id:=[7]):desc,name_lt:asc',
    );
    expect(new URLSearchParams(window.location.search).has('sort')).toBe(false);
  });

  it('combines managed tenant ids with other filters and restores them after returning', async () => {
    window.history.replaceState({}, '', '/mano/resources?is_reservable=true');
    const first = await mountController({ collection: 'resources' });
    first.setFilter('tenant_id', ['2', '7']);
    first.search('', true);
    await flushPromises();

    expect(search.searchWithFacets.mock.calls.at(-1)?.[2].filterBy).toBe(
      'tenant_id:=[2,7] && is_reservable:=[true]',
    );
    expect(new URLSearchParams(window.location.search).get('tenant_id')).toBe('2,7');

    const reloaded = await mountController({ collection: 'resources' });
    expect(reloaded.filters.value.tenant_id).toEqual(['2', '7']);

    window.history.replaceState({}, '', '/mano/resources');
    const returned = await mountController({ collection: 'resources' });
    expect(returned.filters.value.tenant_id).toEqual(['2', '7']);
    expect(returned.filters.value.is_reservable).toEqual(['true']);
  });
});

describe('useAdminCollectionSearch — restoring loaded pages', () => {
  it('loads one page when the URL says nothing', async () => {
    const controller = await mountController();

    expect(pagesCalled()).toEqual([1]);
    expect(controller.results.value).toHaveLength(2);
  });

  it('replays the pages that were loaded before leaving, so back lands on the same rows', async () => {
    window.history.replaceState({}, '', '/mano/meetings?pages=3');
    const controller = await mountController();

    expect(pagesCalled()).toEqual([1, 2, 3]);
    expect((controller.results.value as { id: string }[]).map((hit) => hit.id)).toEqual([
      'a1',
      'b1',
      'a2',
      'b2',
      'a3',
      'b3',
    ]);
    expect(new URLSearchParams(window.location.search).get('pages')).toBe('3');
  });

  it('records the pages as the person loads more', async () => {
    const controller = await mountController();
    expect(new URLSearchParams(window.location.search).has('pages')).toBe(false);

    await controller.loadMore();
    await controller.loadMore();

    expect(new URLSearchParams(window.location.search).get('pages')).toBe('3');
  });

  it('refreshes as many pages as are loaded', async () => {
    window.history.replaceState({}, '', '/mano/meetings?pages=3');
    const controller = await mountController();
    search.searchWithFacets.mockClear();

    await controller.refresh();

    expect(pagesCalled()).toEqual([1, 2, 3]);
    expect(controller.results.value).toHaveLength(6);
    expect(new URLSearchParams(window.location.search).get('pages')).toBe('3');
  });

  it('never replays more pages than exist', async () => {
    search.totalPages = 2;
    window.history.replaceState({}, '', '/mano/meetings?pages=5');
    await mountController();

    expect(pagesCalled()).toEqual([1, 2]);
  });

  it('caps the replay, so a hand-edited URL cannot fan out into hundreds of requests', async () => {
    window.history.replaceState({}, '', '/mano/meetings?pages=500');
    await mountController();

    expect(search.searchWithFacets).toHaveBeenCalledTimes(10);
  });

  it('ignores a pages value that is not a sensible number', async () => {
    window.history.replaceState({}, '', '/mano/meetings?pages=abc');
    await mountController();

    expect(pagesCalled()).toEqual([1]);
  });

  it('forgets the loaded pages once a new search starts', async () => {
    window.history.replaceState({}, '', '/mano/meetings?pages=3');
    const controller = await mountController();

    controller.search('senatas', true);
    await flushPromises();

    expect(new URLSearchParams(window.location.search).has('pages')).toBe(false);
    expect(new URLSearchParams(window.location.search).get('q')).toBe('senatas');
  });

  it('keeps the query-string keys the page owns when it syncs state to the URL', async () => {
    window.history.replaceState({}, '', '/mano/meetings?view=table&item=abc');
    const controller = await mountController({ preserveUrlKeys: ['view', 'item'] });
    controller.search('x', true);
    await flushPromises();

    const params = new URLSearchParams(window.location.search);
    expect(params.get('view')).toBe('table');
    expect(params.get('item')).toBe('abc');
  });
});

describe('useAdminCollectionSearch — reactive base filter', () => {
  it('searches again, with the new clause, when the base filter changes', async () => {
    const baseFilterBy = ref<string | undefined>(undefined);
    await mountController({ baseFilterBy });

    baseFilterBy.value = 'id:=[a,b]';
    await flushPromises();

    const filters = search.searchWithFacets.mock.calls.map((call) => call[2].filterBy);
    expect(filters).toEqual([undefined, 'id:=[a,b]']);
  });
});

describe('useAdminCollectionSearch — default filters', () => {
  it('starts a visit without URL filters on the defaults', async () => {
    const controller = await mountController({
      defaultFilters: { tenant_shortnames: ['VU SA MIF'] },
    });

    expect(controller.filters.value.tenant_shortnames).toEqual(['VU SA MIF']);
  });

  it('lets the URL win over the defaults', async () => {
    window.history.replaceState({}, '', '/mano/meetings?year=2025');
    const controller = await mountController({
      defaultFilters: { tenant_shortnames: ['VU SA MIF'] },
    });

    expect(controller.filters.value.tenant_shortnames).toBeUndefined();
    expect(controller.filters.value.year).toEqual([2025]);
  });

  it('skips an empty default, e.g. a user with no current duties', async () => {
    const controller = await mountController({ defaultFilters: { tenant_shortnames: [] } });

    expect(controller.filters.value.tenant_shortnames).toBeUndefined();
  });
});

describe('useAdminCollectionSearch — remembered filters', () => {
  it('comes back to the filters the list was left with, over the defaults', async () => {
    const first = await mountController({ defaultFilters: { tenant_shortnames: ['VU SA MIF'] } });
    first.setFilter('year', [2024]);
    // Skip the debounce: an immediate search syncs (and remembers) the same state.
    first.search('', true);
    await flushPromises();

    window.history.replaceState({}, '', '/mano/meetings');
    const second = await mountController({ defaultFilters: { tenant_shortnames: ['VU SA MIF'] } });

    expect(second.filters.value.year).toEqual([2024]);
  });

  it('keeps a list the user cleared cleared, instead of reapplying the defaults', async () => {
    const first = await mountController({ defaultFilters: { tenant_shortnames: ['VU SA MIF'] } });
    first.clearFilters();
    first.search('', true);
    await flushPromises();

    window.history.replaceState({}, '', '/mano/meetings');
    const second = await mountController({ defaultFilters: { tenant_shortnames: ['VU SA MIF'] } });

    expect(second.filters.value.tenant_shortnames).toBeUndefined();
  });
});

describe('overlapping collection searches', () => {
  const response = (id: string) => ({ hits: [{ id }], totalHits: 4, totalPages: 2, facets: [] });

  it('runs a query typed during a request and keeps its results when the old response arrives', async () => {
    const controller = await mountController({ debounceMs: 10 });
    let resolveOld!: (value: ReturnType<typeof response>) => void;
    let resolveNew!: (value: ReturnType<typeof response>) => void;
    search.searchWithFacets
      .mockImplementationOnce(
        () =>
          new Promise((resolve) => {
            resolveOld = resolve;
          }),
      )
      .mockImplementationOnce(
        () =>
          new Promise((resolve) => {
            resolveNew = resolve;
          }),
      );
    controller.search('old', true);

    vi.useFakeTimers();
    try {
      controller.search('new');
      await vi.advanceTimersByTimeAsync(10);
      expect(search.searchWithFacets.mock.calls.at(-1)?.[1]).toBe('new');

      resolveNew(response('new'));
      await flushPromises();
      resolveOld(response('old'));
      await flushPromises();

      expect(controller.results.value).toEqual([{ id: 'new' }]);
    } finally {
      vi.useRealTimers();
    }
  });

  it('blocks load more during a reset and discards a previous load-more response', async () => {
    const controller = await mountController();
    let resolveMore!: (value: ReturnType<typeof response>) => void;
    let resolveReset!: (value: ReturnType<typeof response>) => void;
    search.searchWithFacets
      .mockImplementationOnce(
        () =>
          new Promise((resolve) => {
            resolveMore = resolve;
          }),
      )
      .mockImplementationOnce(
        () =>
          new Promise((resolve) => {
            resolveReset = resolve;
          }),
      );

    const more = controller.loadMore();
    controller.search('reset', true);
    const calls = search.searchWithFacets.mock.calls.length;
    await controller.loadMore();
    expect(search.searchWithFacets).toHaveBeenCalledTimes(calls);

    resolveMore(response('stale-more'));
    await more;
    expect(controller.status.value).toBe('searching');
    resolveReset(response('reset'));
    await flushPromises();

    expect(controller.results.value).toEqual([{ id: 'reset' }]);
  });
});

it('restores embedded search and loaded pages without changing the record URL', async () => {
  window.history.replaceState({}, '', '/mano/institutions/1?tab=meetings');
  vi.mocked(useRemember).mockReturnValueOnce(
    ref({
      query: 'senatas',
      filters: { query: 'senatas', year: ['2026'] },
      sortBy: 'start_time:desc',
      pages: 3,
    }),
  );
  const controller = await mountController({
    syncToUrl: false,
    rememberKey: 'institution-meetings:1',
  });
  expect(controller.query.value).toBe('senatas');
  expect(controller.filters.value.year).toEqual(['2026']);
  expect(pagesCalled()).toEqual([1, 2, 3]);
  expect(window.location.search).toBe('?tab=meetings');
});
