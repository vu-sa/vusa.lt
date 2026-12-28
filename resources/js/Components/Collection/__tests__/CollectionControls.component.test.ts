import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';

import CollectionActiveChips from '../CollectionActiveChips.vue';
import CollectionControlRow from '../CollectionControlRow.vue';
import CollectionFacetOptions from '../CollectionFacetOptions.vue';
import CollectionFilterBar from '../CollectionFilterBar.vue';
import CollectionResults from '../CollectionResults.vue';
import CollectionViewToggle from '../CollectionViewToggle.vue';

describe('collection controls', () => {
  it('opens the filters from the toggle', async () => {
    const row = mount(CollectionControlRow, {
      props: {
        query: '',
        placeholder: 'common.search',
        hasFilters: true,
        filtersOpen: false,
        activeFilterCount: 0,
      },
    });

    await row.get('[data-slot="collection-filters-toggle"]').trigger('click');
    expect(row.emitted('toggleFilters')).toHaveLength(1);
  });

  it('shows a spinner in the search field while a search is in flight', () => {
    const rowWith = (loading: boolean) =>
      mount(CollectionControlRow, {
        props: {
          query: 'posėdis',
          placeholder: 'common.search',
          hasFilters: false,
          filtersOpen: false,
          activeFilterCount: 0,
          loading,
        },
      });

    expect(rowWith(true).find('[data-slot="search-field-loading"]').exists()).toBe(true);
    expect(rowWith(false).find('[data-slot="search-field-loading"]').exists()).toBe(false);
  });

  it('shows how many results each year holds', () => {
    const options = mount(CollectionFacetOptions, {
      props: {
        facet: {
          field: 'year',
          label: 'Metai',
          type: 'year-pills',
          values: [
            { value: '2026', label: '2026', count: 4, isSelected: false },
            { value: '2025', label: '2025', isSelected: false },
          ],
        },
      },
    });

    expect(
      options.findAll('[data-slot="collection-facet-count"]').map((count) => count.text()),
    ).toEqual(['4']);
  });

  it('capitalizes category options and selected chips while preserving acronyms and values', async () => {
    const options = mount(CollectionFacetOptions, {
      props: {
        facet: {
          field: 'category',
          label: 'kategorija',
          values: [{ value: '42', label: 'įvairios VU problemos', isSelected: false }],
        },
      },
    });
    expect(options.text()).toContain('Įvairios VU problemos');
    await options.get('button').trigger('click');
    expect(options.emitted('toggle')?.[0]).toEqual(['category', '42']);
    const chips = mount(CollectionActiveChips, {
      props: { chips: [{ id: 'category:42', label: 'įvairios VU problemos' }] },
    });
    expect(chips.text()).toContain('Įvairios VU problemos');
    await chips.get('button').trigger('click');
    expect(chips.emitted('remove')?.[0]).toEqual(['category:42']);
  });

  it('fills the Filtrai button only while the filters show, and lets the count tell set filters', () => {
    const toggleOf = (filtersOpen: boolean, activeFilterCount: number) =>
      mount(CollectionControlRow, {
        props: {
          query: '',
          placeholder: 'common.search',
          hasFilters: true,
          filtersOpen,
          activeFilterCount,
        },
      }).get('[data-slot="collection-filters-toggle"]');

    const closedWithFilters = toggleOf(false, 2);
    expect(closedWithFilters.classes()).not.toContain('border-brand');
    expect(closedWithFilters.text()).toContain('Filtrai');
    expect(closedWithFilters.text()).toContain('2');

    expect(toggleOf(true, 0).classes()).toContain('border-brand');
  });

  it('keeps the deleted filter inside the filter band and emits its toggle', async () => {
    const wrapper = mount(CollectionFilterBar, {
      props: {
        facets: [],
        open: true,
        sheetOpen: false,
        isAtLeastMd: true,
        activeCount: 0,
        trash: { resource: 'news', count: 2, active: false },
      },
      global: { stubs: commonStubs },
    });

    const deleted = wrapper.find('[data-slot="collection-filter-bar"] button');
    expect(deleted.text()).toContain('trash.title');
    expect(deleted.attributes('aria-pressed')).toBe('false');

    await deleted.trigger('click');

    expect(wrapper.emitted('toggleTrash')).toHaveLength(1);
  });

  it('shows quick filters first in the phone sheet and forwards their choices', async () => {
    const wrapper = mount(CollectionFilterBar, {
      props: {
        facets: [],
        quickFilters: [{ id: 'mine', label: 'Mano', active: true }],
        open: false,
        sheetOpen: true,
        isAtLeastMd: false,
        activeCount: 0,
      },
      global: {
        stubs: {
          ...commonStubs,
          Sheet: { template: '<div><slot /></div>' },
          SheetContent: { template: '<div><slot /></div>' },
        },
      },
    });

    const quickFilters = wrapper.get('[data-slot="collection-quick-filters"]');
    expect(quickFilters.find('button').attributes('aria-pressed')).toBe('true');

    await quickFilters.find('button').trigger('click');
    expect(wrapper.emitted('quickFilter')).toEqual([['mine']]);
  });

  it('renders view choices as labelled icons', () => {
    const wrapper = mount(CollectionViewToggle, {
      props: { modelValue: 'table', views: ['rows', 'table'] },
    });

    expect(wrapper.findAll('[role="radio"]')).toHaveLength(2);
    expect(wrapper.find('[aria-label="Lentelė"]').exists()).toBe(true);
    expect(wrapper.text()).toBe('');
  });

  it('places the result count and full-width sort select beside columns', async () => {
    const wrapper = mount(CollectionResults, {
      props: {
        collection: 'control-test',
        view: 'table',
        items: [],
        itemKey: (item: { id: string }) => item.id,
        columns: [
          { key: 'title', label: 'Pavadinimas' },
          { key: 'tenant', label: 'Padalinys' },
          { key: 'actions', label: 'common.actions', pinned: true },
        ],
        isLoading: false,
        isLoadingMore: false,
        hasSearched: true,
        hasMore: false,
        error: null,
        isFiltered: true,
        selectedKey: null,
        sortBy: 'title:asc',
        sortOptions: [
          { value: 'title:asc', label: 'A–Z' },
          { value: 'title:desc', label: 'Z–A' },
        ],
        total: 0,
      },
      global: { stubs: commonStubs },
    });

    const toolbar = wrapper.find('[data-slot="collection-results-toolbar"]');
    expect(toolbar.text()).toContain('Rasta 0');
    expect(toolbar.text()).toContain('Stulpeliai');

    const select = toolbar.find('select');
    expect(select.classes()).toContain('inset-0');
    await select.setValue('title:desc');

    expect(wrapper.emitted('sort')?.[0]).toEqual(['title:desc']);
  });

  it('renders inline filter popovers even below md when inline mode is enabled', () => {
    const wrapper = mount(CollectionFilterBar, {
      props: {
        facets: [
          {
            field: 'tenant',
            label: 'Padalinys',
            type: 'checkbox',
            values: [{ value: '1', label: 'VU SA MIF', isSelected: false }],
          },
        ],
        open: true,
        sheetOpen: false,
        isAtLeastMd: false,
        inline: true,
        activeCount: 0,
      },
      global: { stubs: commonStubs },
    });

    expect(wrapper.find('[data-slot="collection-filter-bar"]').exists()).toBe(true);
  });

  it('sets a whole facet in one step from the sheet, and never offers select all on a single-choice facet', async () => {
    const wrapper = mount(CollectionFilterBar, {
      props: {
        facets: [
          {
            field: 'tenant',
            label: 'Padalinys',
            type: 'checkbox',
            values: [
              { value: '1', label: 'MIF', isSelected: true },
              { value: '2', label: 'IF', isSelected: false },
            ],
          },
          {
            field: 'is_active',
            label: 'Būsena',
            type: 'checkbox',
            single: true,
            values: [{ value: 'true', label: 'Aktyvūs', isSelected: false }],
          },
        ],
        quickFilters: [],
        open: false,
        sheetOpen: true,
        isAtLeastMd: false,
        activeCount: 1,
      },
      global: {
        stubs: {
          ...commonStubs,
          Sheet: { template: '<div><slot /></div>' },
          SheetContent: { template: '<div><slot /></div>' },
        },
      },
    });

    const selectAll = wrapper
      .findAll('button')
      .filter((button) => button.text() === 'Žymėti visus');
    expect(selectAll).toHaveLength(1);
    await selectAll[0]!.trigger('click');
    expect(wrapper.emitted('setFacet')?.[0]).toEqual(['tenant', ['1', '2']]);
  });
});
