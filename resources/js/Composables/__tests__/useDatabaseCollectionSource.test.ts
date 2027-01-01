import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, ref, watch, type MaybeRefOrGetter } from 'vue';

import { router as mockRouter } from '@/mocks/inertia.mock';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

import { useDatabaseCollectionSource, type DatabaseFacetDefinition } from '../useCollectionSource';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const facets: DatabaseFacetDefinition[] = [
  {
    field: 'scope',
    label: 'Rodyti',
    single: true,
    values: [
      { value: 'mine', label: 'Mano' },
      { value: 'administered', label: 'Administruoju' },
    ],
  },
  {
    field: 'state',
    label: 'Būsena',
    values: [
      { value: 'created', label: 'Sukurta' },
      { value: 'lent', label: 'Išduota' },
    ],
  },
];

const respond = (items: unknown[] = []) =>
  vi.fn().mockResolvedValue({
    ok: true,
    json: async () => ({
      success: true,
      data: { items, total: items.length, per_page: 20, current_page: 1, last_page: 1 },
    }),
  });

function makeSource(
  sourceFacets: MaybeRefOrGetter<DatabaseFacetDefinition[]> = facets,
  defaultFilters?: Record<string, unknown>,
) {
  return useDatabaseCollectionSource({
    endpoint: '/api/v1/admin/reservations',
    initial: { items: [], total: 0, perPage: 20, currentPage: 1, lastPage: 1 },
    sortOptions: [],
    defaultSort: 'start_time:desc',
    facets: sourceFacets,
    defaultFilters,
  });
}

const lastUrl = (fetchMock: ReturnType<typeof vi.fn>) =>
  new URL(String(fetchMock.mock.calls.at(-1)?.[0]));

describe('useDatabaseCollectionSource filters', () => {
  beforeEach(() => {
    localStorage.clear();
    window.history.replaceState({}, '', '/mano/reservations');
  });

  it('reads its filters from the page URL and ignores unknown values', () => {
    window.history.replaceState(
      {},
      '',
      '/mano/reservations?scope=administered&state=created,nonsense',
    );

    const source = makeSource();

    expect(source.filters.value).toEqual({ scope: 'administered', state: ['created'] });
    expect(source.activeFilterCount.value).toBe(2);
  });

  it('sends a multi-value filter as field[] and a single one as a plain param', async () => {
    const fetchMock = respond();
    stubGlobal('fetch', fetchMock);
    const source = makeSource();

    source.toggleFilter('scope', 'mine');
    source.toggleFilter('state', 'created');
    source.toggleFilter('state', 'lent');
    await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(3));

    const url = lastUrl(fetchMock);
    expect(url.searchParams.get('scope')).toBe('mine');
    expect(url.searchParams.getAll('state[]')).toEqual(['created', 'lent']);
  });

  it('toggling the same value again clears it', () => {
    stubGlobal('fetch', respond());
    const source = makeSource();

    source.toggleFilter('state', 'lent');
    source.toggleFilter('state', 'lent');

    expect(source.filters.value).toEqual({});
  });

  it('comes back to the remembered filters and refetches the stale server-rendered page', async () => {
    const fetchMock = respond();
    stubGlobal('fetch', fetchMock);
    makeSource().setFilter('state', ['lent']);
    await vi.waitFor(() => expect(window.location.search).toContain('state=lent'));

    window.history.replaceState({}, '', '/mano/reservations');
    fetchMock.mockClear();
    const source = makeSource();

    expect(source.filters.value).toEqual({ state: ['lent'] });
    await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(1));
    expect(lastUrl(fetchMock).searchParams.getAll('state[]')).toEqual(['lent']);
  });

  it('starts a first visit with the default filters, and remembers that they were cleared', async () => {
    const fetchMock = respond();
    stubGlobal('fetch', fetchMock);
    const source = makeSource(facets, { scope: 'mine' });

    await vi.waitFor(() => expect(window.location.search).toContain('scope=mine'));
    expect(lastUrl(fetchMock).searchParams.get('scope')).toBe('mine');

    source.clearFilters();
    await vi.waitFor(() => expect(window.location.search).toBe(''));

    expect(makeSource(facets, { scope: 'mine' }).filters.value).toEqual({});
  });

  it('lets a filter in the URL win over the defaults', () => {
    window.history.replaceState({}, '', '/mano/reservations?state=lent');

    expect(makeSource(facets, { scope: 'mine' }).filters.value).toEqual({ state: ['lent'] });
  });

  it('fetches the rows for filters in the URL, which the server-rendered page may ignore', async () => {
    window.history.replaceState({}, '', '/mano/reservations?state=lent');
    const fetchMock = respond([{ id: 'lent-1' }]);
    stubGlobal('fetch', fetchMock);
    const source = makeSource();

    expect(source.hasSearched.value).toBe(false);
    await vi.waitFor(() => expect(source.items.value).toEqual([{ id: 'lent-1' }]));
    expect(lastUrl(fetchMock).searchParams.getAll('state[]')).toEqual(['lent']);
  });

  it('relabels its filters when translations load after the page mounts', () => {
    window.history.replaceState({}, '', '/mano/reservations?state=lent');
    const label = ref('reservations.state');
    const source = makeSource(() => facets.map((facet) => ({ ...facet, label: label.value })));

    label.value = 'Būsena';

    expect(source.chips.value.map((chip) => chip.label)).toEqual(['Būsena: Išduota']);
    expect(source.facets.value.map((facet) => facet.label)).toEqual(['Būsena', 'Būsena']);
  });

  it('does not come back to a filter that asks to be forgotten', async () => {
    stubGlobal('fetch', respond());
    const withForgotten = facets.map((facet) => ({ ...facet, forget: facet.field === 'scope' }));
    const source = makeSource(withForgotten);
    source.setFilter('scope', 'mine');
    source.setFilter('state', ['lent']);
    await vi.waitFor(() => expect(window.location.search).toContain('state=lent'));
    expect(window.location.search).toContain('scope=mine');

    window.history.replaceState({}, '', '/mano/reservations');
    expect(makeSource(withForgotten).filters.value).toEqual({ state: ['lent'] });

    window.history.replaceState({}, '', '/mano/reservations?scope=mine');
    expect(makeSource(withForgotten).filters.value).toEqual({ scope: 'mine' });
  });

  it.each(['state=lent', 'search=Jonas', 'sort=name:asc', ''])(
    'refreshes cached rows for %s on history navigation and removes its listener on disposal',
    async (query) => {
      const fetchMock = respond(['matching']);
      stubGlobal('fetch', fetchMock);
      window.history.replaceState({}, '', `/mano/reservations?${query}`);
      const scope = effectScope();
      const source = scope.run(makeSource)!;
      const onMount = query.startsWith('state') ? 1 : 0;

      expect(fetchMock).toHaveBeenCalledTimes(onMount);
      mockRouter.__trigger('navigate', { detail: { type: 'history' } });

      expect(source.isLoading.value).toBe(true);
      await vi.waitFor(() => expect(source.items.value).toEqual(['matching']));
      expect(fetchMock).toHaveBeenCalledTimes(onMount + 1);
      expect(lastUrl(fetchMock).searchParams.get('search') ?? '').toBe(
        new URLSearchParams(query).get('search') ?? '',
      );
      scope.stop();
      mockRouter.__trigger('navigate', { detail: { type: 'history' } });
      expect(fetchMock).toHaveBeenCalledTimes(onMount + 1);
    },
  );

  it('uses the server rows for ordinary visits', () => {
    const fetchMock = respond();
    stubGlobal('fetch', fetchMock);
    const scope = effectScope();
    scope.run(makeSource);

    mockRouter.__trigger('navigate', { detail: { type: 'visit' } });

    expect(fetchMock).not.toHaveBeenCalled();
    scope.stop();
  });

  it('carries the filters in the URL after a fetch', async () => {
    stubGlobal('fetch', respond());
    const source = makeSource();

    source.setFilter('state', ['created', 'lent']);
    await vi.waitFor(() => expect(window.location.search).toContain('state=created%2Clent'));
  });

  it('exposes one removable chip per selected value', () => {
    stubGlobal('fetch', respond());
    const source = makeSource();

    source.setFilter('state', ['created', 'lent']);
    expect(source.chips.value.map((chip) => chip.label)).toEqual([
      'Būsena: Sukurta',
      'Būsena: Išduota',
    ]);

    source.clearChip('state:created');
    expect(source.filters.value).toEqual({ state: ['lent'] });
  });

  it('lets only the latest request write its rows', async () => {
    const stale = {
      ok: true,
      json: async () => ({
        success: true,
        data: { items: ['stale'], total: 1, per_page: 20, current_page: 1, last_page: 1 },
      }),
    };
    const fresh = {
      ok: true,
      json: async () => ({
        success: true,
        data: { items: ['fresh'], total: 1, per_page: 20, current_page: 1, last_page: 1 },
      }),
    };
    let releaseStale: (value: unknown) => void = () => undefined;
    const fetchMock = vi
      .fn()
      .mockReturnValueOnce(
        new Promise((resolve) => {
          releaseStale = resolve;
        }),
      )
      .mockResolvedValueOnce(fresh);
    stubGlobal('fetch', fetchMock);
    const source = makeSource();

    source.setFilter('scope', 'mine');
    source.setFilter('scope', 'administered');
    await vi.waitFor(() => expect(source.items.value).toEqual(['fresh']));

    releaseStale(stale);
    await new Promise((resolve) => setTimeout(resolve, 0));

    expect(source.items.value).toEqual(['fresh']);
  });

  it('clearFilters drops everything', () => {
    stubGlobal('fetch', respond());
    const source = makeSource();

    source.setFilter('scope', 'mine');
    source.clearFilters();

    expect(source.filters.value).toEqual({});
  });
});

describe('useDatabaseCollectionSource without a first page', () => {
  beforeEach(() => window.history.replaceState({}, '', '/mano/pages?showDeleted=true'));

  it('shows the skeleton and fetches the first page itself', async () => {
    const fetchMock = respond([{ id: 'a' }]);
    stubGlobal('fetch', fetchMock);

    const source = useDatabaseCollectionSource({
      endpoint: '/api/v1/admin/trash/pages',
      initial: { items: [], total: 0, perPage: 50, currentPage: 0, lastPage: 1 },
      sortOptions: [],
      defaultSort: 'deleted_at:desc',
      preserveUrlKeys: ['showDeleted'],
      fetchOnMount: true,
    });

    expect(source.hasSearched.value).toBe(false);
    await vi.waitFor(() => expect(source.hasSearched.value).toBe(true));
    expect(source.items.value).toEqual([{ id: 'a' }]);
    expect(lastUrl(fetchMock).searchParams.get('showDeleted')).toBe('true');
  });
});

describe('useDatabaseCollectionSource facet counts', () => {
  beforeEach(() => {
    localStorage.clear();
    window.history.replaceState({}, '', '/mano/reservations');
  });

  it('shows no count until the filters ask for one', () => {
    stubGlobal('fetch', respond());
    const source = makeSource();

    expect(source.facets.value[1].values.map((value) => value.count)).toEqual([
      undefined,
      undefined,
    ]);
  });

  it('asks for every declared value once, then keeps counts fresh with each new first page', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: {
          items: [],
          total: 0,
          per_page: 1,
          current_page: 1,
          last_page: 1,
          facets: { state: { created: 4, lent: 1 } },
        },
      }),
    });
    stubGlobal('fetch', fetchMock);
    const source = makeSource();

    source.loadFacets?.();
    await vi.waitFor(() =>
      expect(source.facets.value[1].values.map((value) => value.count)).toEqual([4, 1]),
    );

    const url = lastUrl(fetchMock);
    expect(url.searchParams.get('include_facets')).toBe('1');
    expect(JSON.parse(url.searchParams.get('facet_values') ?? '{}')).toEqual({
      scope: ['mine', 'administered'],
      state: ['created', 'lent'],
    });
    expect(JSON.parse(url.searchParams.get('facet_single') ?? '[]')).toEqual(['scope']);

    source.toggleFilter('state', 'lent');
    // The list request, then a separate counting one.
    await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(3));
    expect(lastUrl(fetchMock).searchParams.get('include_facets')).toBe('1');
  });

  it('restores the pages the URL says were loaded', async () => {
    window.history.replaceState({}, '', '/mano/reservations?pages=3');
    let generation = 0;
    const fetchMock = vi.fn().mockImplementation(async (requested: string) => {
      const page = new URL(requested, window.location.origin).searchParams.get('page');
      return {
        ok: true,
        json: async () => ({
          success: true,
          data: {
            items: [{ id: `${generation}:${page}` }],
            total: 3,
            per_page: 1,
            current_page: Number(page),
            last_page: 3,
          },
        }),
      };
    });
    stubGlobal('fetch', fetchMock);

    const scope = effectScope();
    const source = scope.run(() =>
      useDatabaseCollectionSource<{ id: string }>({
        endpoint: '/api/v1/admin/reservations',
        initial: { items: [{ id: '0:1' }], total: 3, perPage: 1, currentPage: 1, lastPage: 3 },
        sortOptions: [],
        defaultSort: 'start_time:desc',
      }),
    )!;

    await vi.waitFor(() =>
      expect(source.items.value.map((item) => item.id)).toEqual(['0:1', '0:2', '0:3']),
    );
    generation = 1;
    mockRouter.__trigger('navigate', { detail: { type: 'history' } });
    await vi.waitFor(() =>
      expect(source.items.value.map((item) => item.id)).toEqual(['1:1', '1:2', '1:3']),
    );
    scope.stop();
  });
});

it('refreshes every loaded page and swaps the rows in once', async () => {
  localStorage.clear();
  window.history.replaceState({}, '', '/mano/reservations');
  let rows = ['a', 'b', 'c', 'd', 'e'];
  stubGlobal(
    'fetch',
    vi.fn().mockImplementation(async (requested: string) => {
      const page = Number(new URL(requested, window.location.origin).searchParams.get('page'));
      return {
        ok: true,
        json: async () => ({
          success: true,
          data: {
            items: rows.slice((page - 1) * 2, page * 2).map((id) => ({ id })),
            total: rows.length,
            per_page: 2,
            current_page: page,
            last_page: Math.ceil(rows.length / 2),
          },
        }),
      };
    }),
  );
  const source = useDatabaseCollectionSource<{ id: string }>({
    endpoint: '/api/v1/admin/reservations',
    initial: {
      items: [{ id: 'a' }, { id: 'b' }],
      total: 5,
      perPage: 2,
      currentPage: 1,
      lastPage: 3,
    },
    sortOptions: [],
    defaultSort: 'start_time:desc',
  });
  const ids = () => source.items.value.map((item) => item.id).join('');
  source.loadMore();
  await vi.waitFor(() => expect(ids()).toBe('abcd'));

  const seen: string[] = [];
  const stop = watch(source.items, () => seen.push(ids()), { flush: 'sync' });
  rows = ['a', 'c', 'd', 'e'];
  source.refresh();
  await vi.waitFor(() => expect(ids()).toBe('acde'));
  stop();

  expect(seen).toEqual(['acde']);
  expect(source.hasMore.value).toBe(false);
  expect(new URLSearchParams(window.location.search).get('pages')).toBe('2');
});

it('refreshes facet counts with refresh_facets=1 only after facets were opened', async () => {
  localStorage.clear();
  window.history.replaceState({}, '', '/mano/duties');
  const requestedUrls: string[] = [];
  let archivedCount = 3;
  stubGlobal(
    'fetch',
    vi.fn().mockImplementation(async (requested: string) => {
      requestedUrls.push(requested);
      const url = new URL(requested, window.location.origin);
      const includeFacets = url.searchParams.get('include_facets') === '1';
      return {
        ok: true,
        json: async () => ({
          success: true,
          data: {
            items: [],
            total: 0,
            per_page: 20,
            current_page: 1,
            last_page: 1,
            ...(includeFacets ? { facets: { status: { archived: archivedCount } } } : {}),
          },
        }),
      };
    }),
  );

  const source = useDatabaseCollectionSource<{ id: string }>({
    endpoint: '/api/v1/admin/duties',
    initial: { items: [], total: 0, perPage: 20, currentPage: 1, lastPage: 1 },
    sortOptions: [],
    defaultSort: 'name:asc',
    facets: [
      {
        field: 'status',
        label: 'Status',
        single: true,
        values: [{ value: 'archived', label: 'A' }],
      },
    ],
  });

  // Before facets are opened, refresh only reloads rows.
  source.refresh();
  await vi.waitFor(() => expect(requestedUrls).toHaveLength(1));
  expect(requestedUrls[0]).not.toContain('include_facets=1');

  // Once opened, a subsequent refresh re-fetches facets with refresh_facets=1.
  source.loadFacets?.();
  await vi.waitFor(() => expect(source.facets.value[0]?.values[0]?.count).toBe(3));

  archivedCount = 2;
  source.refresh();
  await vi.waitFor(() => expect(source.facets.value[0]?.values[0]?.count).toBe(2));
  expect(requestedUrls.some((url) => url.includes('refresh_facets=1'))).toBe(true);
});

describe('useDatabaseCollectionSource sort options', () => {
  it('follows a label that changes after mount, as translations loaded late do', () => {
    const label = ref('tasks.collection.sort_due');
    const source = useDatabaseCollectionSource({
      endpoint: '/api/v1/admin/tasks',
      initial: { items: [], total: 0, perPage: 20, currentPage: 1, lastPage: 1 },
      sortOptions: () => [{ value: 'due_date:asc', label: label.value }],
      defaultSort: 'due_date:asc',
    });

    label.value = 'Pagal terminą';

    expect(source.sortOptions.value).toEqual([{ value: 'due_date:asc', label: 'Pagal terminą' }]);
  });
});
