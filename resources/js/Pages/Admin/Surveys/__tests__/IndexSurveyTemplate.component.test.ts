import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { computed, ref } from 'vue';

import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { useDatabaseCollectionSource } from '@/Composables/useCollectionSource';
import { makeTemplateRow } from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import IndexSurveyTemplate from '../IndexSurveyTemplate.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useCollectionSource', () => ({
  useDatabaseCollectionSource: vi.fn(),
}));

describe('IndexSurveyTemplate', () => {
  let wrapper: ReturnType<typeof mount>;

  const loadFacets = vi.fn();
  const toggleFilter = vi.fn();

  beforeEach(() => {
    vi.clearAllMocks();
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { url: '/mano/surveyTemplates' } }));
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  function mountPage(
    rows = [
      makeTemplateRow({
        id: 'tpl-1',
        name: 'Bendras klausimas',
        kind: 'question',
        tenant: null,
        tenant_id: null,
        latest_version_number: null,
        is_active: false,
      }),
      makeTemplateRow({
        id: 'tpl-2',
        name: 'MIF apklausa',
        kind: 'survey',
        tenant: 'VU SA MIF',
        tenant_id: 2,
        latest_version_number: 3,
        is_active: true,
      }),
    ],
    canCreate = true,
  ) {
    vi.mocked(useDatabaseCollectionSource).mockReturnValue({
      items: ref(rows),
      total: ref(rows.length),
      isLoading: ref(false),
      isLoadingMore: ref(false),
      hasMore: ref(false),
      hasSearched: ref(true),
      error: ref(null),
      query: ref(''),
      filters: ref({}),
      facets: computed(() => [
        {
          field: 'kind',
          label: 'Tipas',
          type: 'checkbox' as const,
          values: [
            { value: 'question', label: 'Klausimas', count: 4, isSelected: false },
            { value: 'section', label: 'Skiltis', count: 2, isSelected: false },
            { value: 'survey', label: 'Apklausa', count: 1, isSelected: false },
          ],
        },
      ]),
      chips: computed(() => []),
      activeFilterCount: ref(0),
      sortBy: ref('created_at:desc'),
      sortOptions: computed(() => []),
      search: vi.fn(),
      toggleFilter,
      setFilter: vi.fn(),
      clearFilters: vi.fn(),
      clearChip: vi.fn(),
      replaceItems: vi.fn(),
      patchItems: vi.fn(() => () => {}),
      hideItems: vi.fn(() => () => {}),
      setSortBy: vi.fn(),
      loadMore: vi.fn(),
      refresh: vi.fn(),
      loadFacets,
    });

    wrapper = mount(IndexSurveyTemplate, {
      props: {
        templates: {
          data: rows,
          meta: {
            total: rows.length,
            per_page: 25,
            current_page: 1,
            last_page: 1,
            from: 1,
            to: rows.length,
          },
        },
        canCreate,
      },
      global: {
        stubs: {
          ...commonStubs,
        },
      },
    });
    return wrapper;
  }

  it('loads facet counts for kind quick filters and renders shared, unpublished and inactive states', () => {
    mountPage();

    expect(loadFacets).toHaveBeenCalledTimes(1);
    const { quickFilters } = wrapper.getComponent(CollectionPage).props() as unknown as {
      quickFilters: { label: string }[];
    };
    expect(quickFilters.map((filter) => filter.label)).toEqual([
      'Klausimas · 4',
      'Skiltis · 2',
      'Apklausa · 1',
    ]);
    expect(wrapper.text()).toContain('Bendras klausimas');
    expect(wrapper.text()).toContain('surveys.template.shared');
    expect(wrapper.text()).toContain('surveys.template.unpublished');
    expect(wrapper.findAll('[data-testid="template-inactive-badge"]')).toHaveLength(1);
    expect(wrapper.find('a[href*="surveyTemplates.create"]').exists()).toBe(true);
  });

  it('hides the create button when canCreate is false', () => {
    mountPage([makeTemplateRow()], false);
    expect(wrapper.find('a[href*="surveyTemplates.create"]').exists()).toBe(false);
  });
});
