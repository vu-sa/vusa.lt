import { mount } from '@vue/test-utils';
import { computed, ref } from 'vue';
import { describe, expect, it, vi } from 'vitest';

import type { CollectionSource } from '@/Composables/useCollectionSource';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { commonStubs } from '@/tests/stubs';

import SearchSelectView from '../SearchSelectView.vue';

function createSource(overrides: Partial<CollectionSource<unknown>> = {}): CollectionSource<unknown> {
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
