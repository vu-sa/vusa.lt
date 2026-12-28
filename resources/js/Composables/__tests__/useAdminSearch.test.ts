import { usePage } from '@inertiajs/vue3';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, reactive, type EffectScope } from 'vue';

import { adminSearchRequests } from '@/Components/Search/adminSearchCollections';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

import { useAdminSearch } from '../useAdminSearch';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

const config = {
  nodes: [{ protocol: 'http', host: 'typesense', port: 8108 }],
  collections: { institutions: { name: 'institutions', key: 'scoped-key', hasAccess: true } },
  headerKey: 'header-key',
  expiresAt: Math.floor(Date.now() / 1000) + 3600,
  isSuperAdmin: false,
};

const json = (body: unknown) => ({
  ok: true,
  status: 200,
  headers: new Headers(),
  json: async () => body,
  text: async () => JSON.stringify(body),
});

let nextUserId = 100;
let page: ReturnType<typeof createMockPage>;
const scopes: EffectScope[] = [];
const createSearch = () => {
  const scope = effectScope();
  scopes.push(scope);
  return scope.run(() => useAdminSearch())!;
};

beforeEach(() => {
  page = reactive(
    createMockPage({ auth: { user: { id: nextUserId++ } }, csrf_token: 'csrf-token' }),
  );
  vi.mocked(usePage).mockReturnValue(page);
  stubGlobal(
    'route',
    vi.fn((name: string) => `/${name}`),
  );
});

afterEach(() => {
  scopes.splice(0).forEach((scope) => scope.stop());
  vi.useRealTimers();
});

describe('useAdminSearch collection searches', () => {
  it('refreshes fifteen minute keys before the next search reaches their expiry', async () => {
    vi.useFakeTimers();
    const initial = { ...config, expiresAt: Math.floor(Date.now() / 1000) + 900 };
    const refreshed = {
      ...initial,
      headerKey: 'new-header',
      expiresAt: initial.expiresAt + 841,
      collections: { institutions: { ...initial.collections.institutions, key: 'new-key' } },
    };
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(json(initial))
      .mockResolvedValueOnce(json({ success: true, config: refreshed }))
      .mockResolvedValueOnce(json({ results: [{ hits: [{ document: { id: 'i1' } }], found: 1 }] }));
    stubGlobal('fetch', fetchMock);
    const search = createSearch();
    await search.initialize();

    vi.advanceTimersByTime(841_000);
    const result = await search.searchWithFacets('institutions', '*', {
      facetBy: 'tenant_shortname',
    });

    expect(fetchMock.mock.calls[1][0]).toBe('/api.v1.admin.search.refreshKey');
    expect(fetchMock.mock.calls[1][1]).toMatchObject({
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': 'csrf-token' },
    });
    expect(fetchMock.mock.calls[2][1].headers['X-TYPESENSE-API-KEY']).toBe('new-header');
    expect(JSON.parse(fetchMock.mock.calls[2][1].body).searches[0]['x-typesense-api-key']).toBe(
      'new-key',
    );
    expect(result.hits).toEqual([{ id: 'i1' }]);
  });

  it('shares a single config request between callers', async () => {
    const fetchMock = vi.fn().mockResolvedValue(json(config));
    stubGlobal('fetch', fetchMock);
    const first = createSearch();
    const second = createSearch();

    await Promise.all([first.initialize(), second.initialize()]);

    expect(fetchMock).toHaveBeenCalledTimes(1);
    expect(route).toHaveBeenCalledWith('api.v1.admin.search.config');
    expect(first.config.value).toEqual(second.config.value);
  });

  it('drops the old keys immediately and refetches after a user change', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(json(config))
      .mockResolvedValueOnce(json({ ...config, headerKey: 'other-user-header' }));
    stubGlobal('fetch', fetchMock);
    const first = createSearch();
    const second = createSearch();
    await first.initialize();

    page.props.auth.user.id = nextUserId++;
    expect(first.config.value).toBeNull();
    expect(second.config.value).toBeNull();
    await Promise.all([first.initialize(), second.initialize()]);

    expect(fetchMock).toHaveBeenCalledTimes(2);
    expect(first.config.value?.headerKey).toBe('other-user-header');
  });

  it('does not restore an old user config when its request finishes late', async () => {
    let resolveOld!: (response: ReturnType<typeof json>) => void;
    const fetchMock = vi
      .fn()
      .mockImplementationOnce(
        () =>
          new Promise((resolve) => {
            resolveOld = resolve;
          }),
      )
      .mockResolvedValueOnce(json({ ...config, headerKey: 'new-user-header' }));
    stubGlobal('fetch', fetchMock);
    const search = createSearch();
    const oldRequest = search.initialize();
    const rejected = expect(oldRequest).rejects.toMatchObject({ name: 'AbortError' });

    page.props.auth.user.id = nextUserId++;
    await search.initialize();
    resolveOld(json(config));
    await rejected;

    expect(search.config.value?.headerKey).toBe('new-user-header');
  });

  it('sends CSRF before refreshing keys and retrying once', async () => {
    const refreshed = {
      ...config,
      headerKey: 'refreshed-header',
      collections: { institutions: { ...config.collections.institutions, key: 'refreshed-key' } },
    };
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(json(config))
      .mockResolvedValueOnce({
        ok: false,
        status: 401,
        headers: new Headers(),
        text: async () => '',
      })
      .mockResolvedValueOnce(json({ success: true, config: refreshed }))
      .mockResolvedValueOnce(json({ results: [{ hits: [], found: 0 }] }));
    stubGlobal('fetch', fetchMock);
    const search = createSearch();

    await search.searchWithFacets('institutions', '*', { facetBy: 'tenant_shortname' });

    expect(fetchMock).toHaveBeenCalledTimes(4);
    expect(route).toHaveBeenCalledWith('api.v1.admin.search.refreshKey');
    expect(fetchMock.mock.calls[2][1].headers['X-CSRF-TOKEN']).toBe('csrf-token');
    const retry = JSON.parse(fetchMock.mock.calls[3][1].body);
    expect(retry.searches[0]['x-typesense-api-key']).toBe('refreshed-key');
    expect(fetchMock.mock.calls[3][1].headers['X-TYPESENSE-API-KEY']).toBe('refreshed-header');
  });

  it('deduplicates refresh requests across callers', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(json(config))
      .mockResolvedValueOnce(json({ success: true, config }));
    stubGlobal('fetch', fetchMock);
    const first = createSearch();
    const second = createSearch();
    await first.initialize();

    await Promise.all([first.refreshConfig(), second.refreshConfig()]);

    expect(fetchMock).toHaveBeenCalledTimes(2);
    expect(first.config.value).toEqual(second.config.value);
  });

  it('stops after one authentication retry', async () => {
    const unauthorized = { ok: false, status: 401, headers: new Headers(), text: async () => '' };
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(json(config))
      .mockResolvedValueOnce(unauthorized)
      .mockResolvedValueOnce(json({ success: true, config }))
      .mockResolvedValueOnce(unauthorized);
    stubGlobal('fetch', fetchMock);

    await expect(
      createSearch().searchWithFacets('institutions', '*', { facetBy: 'tenant_shortname' }),
    ).rejects.toThrow();

    expect(fetchMock).toHaveBeenCalledTimes(4);
  });

  const profile = {
    version: 2,
    parameters: {
      query_by: 'search_text_en,name_en',
      query_by_weights: '100,50',
      infix: 'off,fallback',
      num_typos: '2,2',
    },
    defaultSort: 'updated_at:desc',
    facetFields: [],
    sortFields: ['updated_at'],
  };

  it.each(adminSearchRequests())(
    'searches registered $id with its authorized key and server profile',
    async ({ id, limit }) => {
      const fetchMock = vi
        .fn()
        .mockResolvedValueOnce(
          json({
            ...config,
            collections: { [id]: { name: `prefixed_${id}`, key: 'record-key', hasAccess: true } },
            searchProfiles: { [id]: profile },
            searchLocale: 'en',
          }),
        )
        .mockResolvedValueOnce(
          json({ results: [{ hits: [{ document: { id: 'match' } }], found: 4 }] }),
        );
      stubGlobal('fetch', fetchMock);

      const results = await createSearch().multiSearch('council', adminSearchRequests());

      const [, request] = fetchMock.mock.calls[1];
      expect(request.headers['X-TYPESENSE-API-KEY']).toBe('header-key');
      expect(JSON.parse(request.body).searches).toEqual([
        expect.objectContaining({
          collection: `prefixed_${id}`,
          'x-typesense-api-key': 'record-key',
          per_page: limit,
          query_by: 'search_text_en,name_en',
          query_by_weights: '100,50',
          infix: 'off,fallback',
          sort_by: '_text_match:desc,updated_at:desc',
        }),
      ]);
      expect(results[id]).toMatchObject({ hits: [{ id: 'match' }], found: 4 });
    },
  );

  it('rebuilds the palette request with fresh keys after a refused key', async () => {
    const withKeys = (headerKey: string, key: string) => ({
      ...config,
      headerKey,
      collections: { news: { name: 'news', key, hasAccess: true } },
      searchProfiles: { news: profile },
    });
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(json(withKeys('old-header', 'old-key')))
      .mockResolvedValueOnce({
        ok: false,
        status: 401,
        headers: new Headers(),
        text: async () => '',
      })
      .mockResolvedValueOnce(json({ success: true, config: withKeys('new-header', 'new-key') }))
      .mockResolvedValueOnce(json({ results: [{ hits: [{ document: { id: 'n1' } }], found: 1 }] }));
    stubGlobal('fetch', fetchMock);

    const results = await createSearch().multiSearch('test', [{ id: 'news', limit: 5 }]);

    expect(fetchMock.mock.lastCall?.[1].headers['X-TYPESENSE-API-KEY']).toBe('new-header');
    expect(JSON.parse(fetchMock.mock.lastCall?.[1].body).searches[0]['x-typesense-api-key']).toBe(
      'new-key',
    );
    expect(results.news).toMatchObject({ found: 1 });
  });

  it('keeps the other collections when one palette search fails', async () => {
    const entry = { name: 'x', key: 'k', hasAccess: true };
    stubGlobal(
      'fetch',
      vi
        .fn()
        .mockResolvedValueOnce(
          json({
            ...config,
            collections: { news: entry, pages: entry },
            searchProfiles: { news: profile, pages: profile },
          }),
        )
        .mockResolvedValueOnce(
          json({
            results: [
              { code: 400, error: 'Bad query' },
              { hits: [{ document: { id: 'p1' } }], found: 1 },
            ],
          }),
        ),
    );

    const results = await createSearch().multiSearch('test', [
      { id: 'news', limit: 5 },
      { id: 'pages', limit: 5 },
    ]);

    expect(results).toEqual({ pages: expect.objectContaining({ found: 1 }) });
  });

  it('discards results that arrive after the user changed', async () => {
    let respond!: (response: ReturnType<typeof json>) => void;
    stubGlobal(
      'fetch',
      vi
        .fn()
        .mockResolvedValueOnce(json(config))
        .mockImplementationOnce(
          () =>
            new Promise((resolve) => {
              respond = resolve;
            }),
        ),
    );
    const search = createSearch();
    await search.initialize();
    const pending = search.searchWithFacets('institutions', '*', { facetBy: 'tenant_shortname' });
    const rejected = expect(pending).rejects.toMatchObject({ name: 'AbortError' });
    await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(2));

    page.props.auth.user.id = nextUserId++;
    respond(json({ results: [{ hits: [{ document: { id: 'secret' } }], found: 1 }] }));

    await rejected;
  });

  it('does not let a retry cancel a newer search', async () => {
    let refresh!: (response: ReturnType<typeof json>) => void;
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(json(config))
      .mockResolvedValueOnce({
        ok: false,
        status: 401,
        headers: new Headers(),
        text: async () => '',
      })
      .mockImplementationOnce(
        () =>
          new Promise((resolve) => {
            refresh = resolve;
          }),
      )
      .mockResolvedValue(json({ results: [{ hits: [{ document: { id: 'new' } }], found: 1 }] }));
    stubGlobal('fetch', fetchMock);
    const search = createSearch();
    await search.initialize();
    const older = search.searchWithFacets('institutions', 'old', { facetBy: 'tenant_shortname' });
    const settled = older.then(
      () => 'resolved',
      (error: Error) => error.name,
    );
    await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(3));
    const newer = search.searchWithFacets('institutions', 'new', { facetBy: 'tenant_shortname' });

    refresh(json({ success: true, config }));

    expect((await newer).hits).toEqual([{ id: 'new' }]);
    expect(['AbortError', 'resolved']).toContain(await settled);
  });

  it('omits collections with missing access, keys or profiles and server-only collections', async () => {
    const authorized = { name: 'prefixed', key: 'scoped-key', hasAccess: true };
    const fetchMock = vi.fn().mockResolvedValueOnce(
      json({
        ...config,
        collections: {
          pages: { ...authorized, hasAccess: false },
          meetings: { ...authorized, key: '' },
          news: authorized,
          server_only: authorized,
        },
        searchProfiles: { pages: profile, meetings: profile, server_only: profile },
      }),
    );
    stubGlobal('fetch', fetchMock);

    await expect(createSearch().multiSearch('test', adminSearchRequests())).resolves.toEqual({});

    expect(fetchMock).toHaveBeenCalledTimes(1);
  });

  it('rechecks key expiry on access and deduplicates the expired config reload', async () => {
    vi.useFakeTimers();
    const expiring = { ...config, expiresAt: Date.now() / 1000 + 61 };
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(json(expiring))
      .mockResolvedValueOnce(json(config));
    stubGlobal('fetch', fetchMock);
    const first = createSearch();
    const second = createSearch();
    await first.initialize();
    expect(first.hasExpired.value).toBe(false);

    vi.advanceTimersByTime(2000);
    expect(first.hasExpired.value).toBe(true);
    await Promise.all([first.initialize(), second.initialize()]);

    expect(fetchMock).toHaveBeenCalledTimes(2);
    expect(first.hasExpired.value).toBe(false);
  });

  it('posts to multi_search, so a long filter is not cut off by the 4000-character query-string limit', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(json(config))
      .mockResolvedValueOnce(
        json({
          results: [{ found: 196, page: 1, hits: [{ document: { id: 'i1' } }], facet_counts: [] }],
        }),
      );
    stubGlobal('fetch', fetchMock);

    const filterBy = `id:=[${Array.from({ length: 196 }, (_, index) => `01k${String(index).padStart(23, '0')}`).join(',')}]`;
    const result = await createSearch().searchWithFacets('institutions', '*', {
      filterBy,
      facetBy: 'tenant_shortname',
    });

    const [url, init] = fetchMock.mock.calls[1];
    const search = JSON.parse(init.body).searches[0];
    expect(url).toBe('http://typesense:8108/multi_search');
    expect(init.method).toBe('POST');
    expect(init.headers['X-TYPESENSE-API-KEY']).toBe('header-key');
    expect(search['x-typesense-api-key']).toBe('scoped-key');
    expect(search.filter_by).toBe(filterBy);
    expect(result.totalHits).toBe(196);
  });

  it('reports a failure multi_search returns inside a 200', async () => {
    stubGlobal(
      'fetch',
      vi
        .fn()
        .mockResolvedValueOnce(json(config))
        .mockResolvedValueOnce(
          json({ results: [{ code: 400, error: 'Could not parse the filter query.' }] }),
        ),
    );

    await expect(
      createSearch().searchWithFacets('institutions', '*', { facetBy: 'tenant_shortname' }),
    ).rejects.toThrow();
  });

  it('lets searches through again once the Retry-After window has passed', async () => {
    vi.useFakeTimers();
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(json(config))
      .mockResolvedValueOnce({
        ok: false,
        status: 429,
        headers: new Headers({ 'retry-after': '2' }),
        json: async () => ({}),
        text: async () => '',
      });
    stubGlobal('fetch', fetchMock);

    const search = createSearch();
    await expect(
      search.searchWithFacets('institutions', '*', { facetBy: 'tenant_shortname' }),
    ).rejects.toThrow();
    expect(search.isRateLimited.value).toBe(true);
    expect(createSearch().isRateLimited.value).toBe(true);

    vi.advanceTimersByTime(2001);

    expect(search.isRateLimited.value).toBe(false);
    vi.useRealTimers();
  });
});
