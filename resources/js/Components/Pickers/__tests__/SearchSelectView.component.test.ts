import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { computed, h, nextTick, ref } from 'vue';

import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import type { CollectionSource } from '@/Composables/useCollectionSource';
import { commonStubs } from '@/tests/stubs';

import SearchSelectView from '../SearchSelectView.vue';

function createSource(
  overrides: Partial<CollectionSource<unknown>> = {},
): CollectionSource<unknown> {
  return {
    items: computed(() => [{ id: '1', title: 'Naujiena' }]),
    total: ref(1),
    isLoading: ref(false),
    isLoadingMore: ref(false),
    hasMore: ref(false),
    hasSearched: ref(true),
    error: computed(() => null),
    query: ref(''),
    filters: ref({}),
    facets: computed(() => [
      {
        field: 'tenant_shortname',
        label: 'Padalinys',
        type: 'checkbox',
        values: [{ value: 'VU SA MIF', label: 'VU SA MIF', count: 3, isSelected: false }],
      },
    ]),
    chips: computed(() => [{ id: 'tenant_shortname:VU SA MIF', label: 'Padalinys: VU SA MIF' }]),
    activeFilterCount: computed(() => 1),
    sortBy: ref('publish_time:desc'),
    sortOptions: computed(() => [
      { value: 'publish_time:desc', label: 'Naujausi viršuje' },
      { value: 'publish_time:asc', label: 'Seniausi viršuje' },
    ]),
    search: vi.fn(),
    toggleFilter: vi.fn(),
    setFilter: vi.fn(),
    clearFilters: vi.fn(),
    clearChip: vi.fn(),
    replaceItems: vi.fn(),
    patchItems: vi.fn(),
    hideItems: vi.fn(),
    setSortBy: vi.fn(),
    loadMore: vi.fn(),
    refresh: vi.fn(),
    loadFacets: vi.fn(),
    ...overrides,
  };
}

const mapHit = (doc: unknown): NormalizedSearchHit => {
  const record = doc as { id: string; title: string };
  return {
    id: `news-${record.id}`,
    recordId: record.id,
    collection: 'news',
    title: record.title,
    raw: record,
  } as unknown as NormalizedSearchHit;
};

describe('SearchSelectView', () => {
  it('lets the picker search input move through the results', async () => {
    const source = createSource({
      items: computed(() => [
        { id: '1', title: 'Naujiena' },
        { id: '2', title: 'Kita naujiena' },
      ]),
    });
    const wrapper = mount(SearchSelectView, {
      props: {
        source,
        mapHit,
        multiple: true,
        selectedIds: new Set<string>(),
        emptyMessage: 'Nieko nerasta',
        searchPlaceholder: 'Ieškoti naujienų',
      },
      slots: {
        detail: ({ hit }: { hit: NormalizedSearchHit | null }) =>
          h('p', { class: 'detail-title' }, hit?.title),
      },
    });

    await nextTick();
    expect(wrapper.get('.detail-title').text()).toBe('Naujiena');
    await wrapper.get('input[type="search"]').trigger('keydown', { key: 'ArrowDown' });
    expect(wrapper.get('.detail-title').text()).toBe('Kita naujiena');
    expect(wrapper.emitted('toggle')).toBeUndefined();
    wrapper.unmount();
  });

  it('reuses the collection control row, inline filter bar, active chips, and native sort select', async () => {
    const source = createSource();
    const wrapper = mount(SearchSelectView, {
      props: {
        source,
        mapHit,
        multiple: false,
        selectedIds: new Set<string>(),
        emptyMessage: 'Nieko nerasta',
        searchPlaceholder: 'Ieškoti naujienų…',
      },
      global: {
        stubs: {
          ...commonStubs,
          SearchDetailPane: { template: '<div />' },
        },
      },
    });

    // Search input does not bind the page-level `/` shortcut attribute.
    const searchInput = wrapper.get('input[type="search"]');
    expect(searchInput.attributes('data-admin-collection-search')).toBeUndefined();
    await searchInput.setValue('stovykla');
    expect(source.search).toHaveBeenCalledWith('stovykla', undefined);

    // Clicking Filtrai opens the inline CollectionFilterBar without nesting a Sheet.
    expect(wrapper.find('[data-slot="collection-filter-bar"]').exists()).toBe(false);
    await wrapper.get('[data-slot="collection-filters-toggle"]').trigger('click');
    expect(source.loadFacets).toHaveBeenCalledOnce();
    expect(wrapper.find('[data-slot="collection-filter-bar"]').exists()).toBe(true);

    // Active chips come from CollectionActiveChips and delegate removal/clear to the source.
    const chips = wrapper.get('[data-slot="collection-active-chips"]');
    expect(chips.text()).toContain('Padalinys: VU SA MIF');
    await chips.get('button').trigger('click');
    expect(source.clearChip).toHaveBeenCalledWith('tenant_shortname:VU SA MIF');

    // Sorting uses the shared native <select> from CollectionSortSelect.
    const sortSelect = wrapper.get('[data-slot="collection-sort-select"] select');
    await sortSelect.setValue('publish_time:asc');
    expect(source.setSortBy).toHaveBeenCalledWith('publish_time:asc');

    wrapper.unmount();
  });
});

const adminSearch = vi.hoisted(() => ({ controller: null as unknown }));

vi.mock('@/Search/admin/Composables/useAdminCollectionSearch', () => ({
  useAdminCollectionSearch: () => adminSearch.controller,
}));

describe('SearchSelectView over the Typesense source', () => {
  it('shows year counts and the in-flight spinner, and narrows by year through the real adapter', async () => {
    const isSearching = ref(true);
    const toggleFilter = vi.fn();
    adminSearch.controller = {
      facetConfig: {
        facetBy: 'year',
        queryBy: 'title',
        defaultSortBy: 'publish_time:desc',
        fields: [{ field: 'year', label: 'Metai', type: 'year-pills' }],
      },
      status: ref('searching'),
      error: ref(null),
      filters: ref({ query: '' }),
      query: ref(''),
      results: ref([{ id: '1', title: 'Naujiena' }]),
      totalHits: ref(1),
      isSearching,
      isLoadingMore: ref(false),
      hasMoreResults: ref(false),
      facets: computed(() => [
        {
          field: 'year',
          label: 'Metai',
          type: 'year-pills',
          values: [
            { value: '2026', count: 4, isSelected: false },
            { value: '2025', count: 1, isSelected: false },
          ],
        },
      ]),
      sortBy: ref('publish_time:desc'),
      sortOptions: computed(() => [{ value: 'publish_time:desc', label: 'Naujausi viršuje' }]),
      adminSearch: {
        getDirectInstitutionIds: () => [],
        isSuperAdmin: ref(false),
        getCollectionTenantIds: () => [],
        getCollectionInstitutionIds: () => [],
      },
      search: vi.fn(),
      setFilter: vi.fn(),
      toggleFilter,
      clearFilters: vi.fn(),
      setSortBy: vi.fn(),
      loadMore: vi.fn(),
      refresh: vi.fn(),
    };
    const { useTypesenseCollectionSource } = await import('@/Composables/useCollectionSource');
    const source = useTypesenseCollectionSource({ collection: 'news', syncToUrl: false });

    const wrapper = mount(SearchSelectView, {
      props: {
        source,
        mapHit,
        multiple: false,
        selectedIds: new Set<string>(),
        emptyMessage: 'Nieko nerasta',
        searchPlaceholder: 'Ieškoti naujienų…',
      },
      global: { stubs: { ...commonStubs, SearchDetailPane: { template: '<div />' } } },
      attachTo: document.body,
    });

    expect(wrapper.find('[data-slot="search-field-loading"]').exists()).toBe(true);
    isSearching.value = false;
    await wrapper.vm.$nextTick();
    expect(wrapper.find('[data-slot="search-field-loading"]').exists()).toBe(false);

    await wrapper.get('[data-slot="collection-filters-toggle"]').trigger('click');
    await wrapper.get('[data-slot="collection-filter-bar"] button').trigger('click');
    await flushPromises();

    // The year options open in a popover portalled to the body.
    const counts = [...document.querySelectorAll('[data-slot="collection-facet-count"]')].map(
      (count) => count.textContent,
    );
    expect(counts).toEqual(['4', '1']);

    document
      .querySelector<HTMLButtonElement>('[data-slot="collection-facet-options"] button')
      ?.click();
    expect(toggleFilter).toHaveBeenCalledWith('year', 2026);
    wrapper.unmount();
  });
});
