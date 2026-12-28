import { usePage } from '@inertiajs/vue3';
import { mount, flushPromises } from '@vue/test-utils';
import { describe, it, expect, vi, beforeEach, afterEach } from 'vite-plus/test';

import PublicFilterPopover from '@/Components/Public/Base/PublicFilterPopover.vue';
import NewsArchive from '@/Pages/Public/NewsArchive.vue';
import { SearchClientFactory } from '@/Search/core/services/SearchClientFactory';
import { createMockPage } from '@/tests/helpers/createMockPage';
import type { NewsItem } from '@/Types/contentParts';

// Typesense counts a facet's values *within* the active filter — once the tenant filter is
// set to one tenant, its own facet response would otherwise only ever contain that one
// tenant. This mock reproduces that narrowed response so the regression test below can
// confirm the popover still offers every tenant, not just the selected one. `hits` mirrors
// `sampleNews` below so any test whose assertions run after the mount-time search resolves
// (e.g. via `flushPromises` or an awaited `setValue`) still sees the same two articles.
const mockSearch = vi.fn().mockResolvedValue({
  hits: [
    {
      document: {
        id: '1',
        title: 'Pirmasis svarbus pranešimas',
        short: 'Trumpas pirmojo pranešimo tekstas apie studentų atstovavimą.',
        permalink: 'pirmasis-pranesimas',
        image: '/images/news1.jpg',
        publish_time: 1756713600,
        lang: 'lt',
        tenant_id: 16,
        tenant_shortname: 'VU SA',
      },
    },
    {
      document: {
        id: '2',
        title: 'Antrasis įvykis bendruomenėje',
        short: 'Trumpas antrojo įvykio tekstas.',
        permalink: 'antrasis-ivykis',
        image: '/images/news2.jpg',
        publish_time: 1756022400,
        lang: 'lt',
        tenant_id: 16,
        tenant_shortname: 'VU SA',
      },
    },
  ],
  found: 2,
  facet_counts: [
    {
      field_name: 'tenant_shortname',
      counts: [{ value: 'VU SA', count: 2 }],
    },
  ],
});

const sampleNews: NewsItem[] = [
  {
    id: 1,
    title: 'Pirmasis svarbus pranešimas',
    short: 'Trumpas pirmojo pranešimo tekstas apie studentų atstovavimą.',
    permalink: 'pirmasis-pranesimas',
    image: '/images/news1.jpg',
    publish_time: '2026-09-01T10:00:00.000Z',
    lang: 'lt',
  },
  {
    id: 2,
    title: 'Antrasis įvykis bendruomenėje',
    short: 'Trumpas antrojo įvykio tekstas.',
    permalink: 'antrasis-ivykis',
    image: '/images/news2.jpg',
    publish_time: '2026-08-25T10:00:00.000Z',
    lang: 'lt',
  },
];

describe('Public/NewsArchive.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    vi.spyOn(SearchClientFactory, 'createPublicClient').mockImplementation((config) => ({
      apiKey: config.apiKey,
      nodes: config.nodes,
      search: mockSearch,
      searchFacet: vi.fn(),
    }));
    localStorage.clear();
    window.history.replaceState({}, '', '/lt/naujienos');

    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        app: { locale: 'lt' },
        tenant: {
          shortname: 'VU SA',
          fullname: 'Vilniaus universiteto Studentų atstovybė',
          subdomain: 'www',
          type: 'padalinys',
        },
        typesenseConfig: {
          apiKey: 'test-key',
          nodes: [{ protocol: 'http', host: 'localhost', port: 8108 }],
          collections: {
            public_news: 'public_news',
          },
        },
      }),
    );
  });

  afterEach(() => {
    vi.restoreAllMocks();
    document.body.innerHTML = '';
  });

  function mountPage(props: Record<string, unknown> = {}) {
    return mount(NewsArchive, {
      // isVisible() reads computed style, which jsdom only resolves for attached elements.
      attachTo: document.body,
      props: {
        news: {
          data: sampleNews,
          current_page: 1,
          last_page: 1,
          per_page: 15,
          total: 2,
          path: '/lt/naujienos',
          links: [],
        },
        allTenants: [
          { id: 16, shortname: 'VU SA' },
          { id: 11, shortname: 'VU SA MIF' },
        ],
        ...props,
      },
      global: {
        stubs: {
          PublicBreadcrumbs: true,
        },
      },
    });
  }

  it('renders page title band with title and eyebrow', () => {
    const wrapper = mountPage();
    expect(wrapper.text()).toContain('Naujienos');
    expect(wrapper.text()).toContain('VU SA');
    expect(wrapper.text()).toContain('seo.news_archive_description');
  });

  it('initially scopes results to the current tenant', () => {
    const wrapper = mountPage();

    expect(wrapper.findComponent(PublicFilterPopover).props('selected')).toEqual(['VU SA']);
  });

  it("also scopes results to the main tenant, rather than showing every tenant's news", () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        tenant: { shortname: 'VU SA', type: 'pagrindinis' },
      }),
    );

    const wrapper = mountPage();

    expect(wrapper.findComponent(PublicFilterPopover).props('selected')).toEqual(['VU SA']);
  });

  it('keeps every tenant selectable in the filter even after the search narrows the facet to the selected one', async () => {
    const wrapper = mountPage();
    await flushPromises();

    const values = wrapper
      .findComponent(PublicFilterPopover)
      .props('options')
      .map((o) => o.value);
    expect(values).toEqual(['VU SA', 'VU SA MIF']);
  });

  it('renders total count indicator and does not show category tabs', () => {
    const wrapper = mountPage();
    expect(wrapper.text()).toContain('Rasta :count naujienų');
    // Category quick tabs should not be rendered
    expect(wrapper.text()).not.toContain('Visos');
  });

  it('links featured and grid results to their own tenants when all news is shown', async () => {
    const wrapper = mountPage();
    await flushPromises();
    const urls = [
      'http://mif.vusa.test/lt/naujiena/mif-naujiena',
      'http://www.vusa.test/lt/naujiena/bendra-naujiena',
    ];
    mockSearch.mockResolvedValueOnce({
      hits: urls.map((public_url, index) => ({
        document: {
          id: String(index + 3),
          title: `Naujiena ${index}`,
          permalink: index === 0 ? 'mif-naujiena' : 'bendra-naujiena',
          publish_time: 1756713600,
          lang: 'lt',
          tenant_id: index === 0 ? 11 : 16,
          public_url,
        },
      })),
      found: 2,
    });

    const clearButton = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Išvalyti visus'));
    expect(clearButton).toBeDefined();
    await clearButton!.trigger('click');
    await flushPromises();

    expect(wrapper.findComponent(PublicFilterPopover).props('selected')).toEqual([]);
    expect(
      wrapper.findAll('[data-slot="news-card"]').map((card) => card.attributes('href')),
    ).toEqual(urls);
    expect(wrapper.get('[data-slot="news-card"]').element.tagName).toBe('A');
    wrapper.unmount();
  });

  it('renders search bar and filter controls', () => {
    const wrapper = mountPage();
    const searchInput = wrapper.find('[data-slot="public-search-input"] input');
    expect(searchInput.exists()).toBe(true);
    expect(wrapper.text()).toContain('Filtrai');
    expect(wrapper.text()).toContain('common.sort');
    expect(searchInput.attributes('aria-label')).toBe('news.archive.search_placeholder');
    expect(searchInput.element.closest('div[data-nosnippet]')).not.toBeNull();
  });

  it('always renders first article as featured and remaining articles in grid without duplicate heading', () => {
    const wrapper = mountPage();
    // Featured article title
    expect(wrapper.text()).toContain('Pirmasis svarbus pranešimas');
    // Second article in grid
    expect(wrapper.text()).toContain('Antrasis įvykis bendruomenėje');
    // "Visos naujienos" heading should not be present
    expect(wrapper.text()).not.toContain('Visos naujienos');
    expect(wrapper.findAll('h1')).toHaveLength(1);
    expect(wrapper.findAll('[data-slot="news-card"] h2')).toHaveLength(2);
    expect(wrapper.find('h3').exists()).toBe(false);
  });

  it('renders empty state when news is empty', () => {
    const wrapper = mountPage({
      news: {
        data: [],
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0,
        path: '/lt/naujienos',
        links: [],
      },
    });

    expect(wrapper.text()).toContain('news.archive.no_news');
  });

  it('renders first article as featured even when search query is typed', async () => {
    const wrapper = mountPage();
    const searchInput = wrapper.find('[data-slot="public-search-input"] input');
    await searchInput.setValue('pranešimas');

    expect(wrapper.text()).toContain('Pirmasis svarbus pranešimas');
    expect(wrapper.text()).not.toContain('Visos naujienos');
  });

  it('keeps active filters collapsed until the visitor expands them, then remembers the preference', async () => {
    const wrapper = mountPage();
    const filterBtn = wrapper.findAll('button').find((b) => b.text().includes('Filtrai'));
    expect(filterBtn?.exists()).toBe(true);

    const filterPopoversBar = wrapper.find('.border-t.border-border\\/60');
    expect(filterPopoversBar.isVisible()).toBe(false);

    await filterBtn?.trigger('click');
    expect(filterPopoversBar.isVisible()).toBe(true);

    wrapper.unmount();

    const revisitedWrapper = mountPage();
    expect(revisitedWrapper.find('.border-t.border-border\\/60').isVisible()).toBe(true);
    revisitedWrapper.unmount();
  });
});
