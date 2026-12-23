import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import IndexProblemCategory from '../IndexProblemCategory.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const categories = [
  {
    id: 1,
    slug: 'studijos',
    name: { lt: 'Studijų procesas', en: 'Study process' },
    description: { lt: 'Egzaminai ir paskaitos', en: 'Exams and lectures' },
    problems_count: 5,
    visible_problems_count: 3,
    created_at: '2026-01-10T10:00:00Z',
    updated_at: '2026-02-10T10:00:00Z',
  },
  {
    id: 2,
    slug: 'tik-istrintos',
    name: { lt: 'Tik ištrintos', en: 'Trashed only' },
    description: null,
    problems_count: 2,
    visible_problems_count: 0,
    created_at: '2026-01-11T10:00:00Z',
    updated_at: '2026-02-11T10:00:00Z',
  },
  {
    id: 3,
    slug: 'tuscia',
    name: { lt: 'Tuščia kategorija', en: 'Empty category' },
    description: null,
    problems_count: 0,
    visible_problems_count: 0,
    created_at: '2026-01-12T10:00:00Z',
    updated_at: '2026-02-12T10:00:00Z',
  },
];

function mountPage(abilities = { delete: true }) {
  return mount(IndexProblemCategory, {
    props: {
      problemCategories: categories,
      abilities,
    },
    global: {
      stubs: {
        CollectionPage: {
          name: 'CollectionPage',
          props: ['source', 'rowActions', 'columns'],
          template: `
            <div>
              <div v-for="item in source.items.value" :key="item.id" :data-testid="'cell-row-' + item.id">
                <slot name="cell" :item="item" :column="{ key: 'visible_problems_count', label: 'Problemos' }" :actions="rowActions(item)" />
              </div>
              <section data-testid="preview-row">
                <slot name="row" :item="source.items.value[0]" view="preview" :actions="rowActions(source.items.value[0])" />
              </section>
              <section data-testid="preview-slot">
                <slot name="preview" :item="source.items.value[0]" :actions="rowActions(source.items.value[0])" />
              </section>
            </div>
          `,
        },
        CollectionRow: { name: 'CollectionRow', props: ['actions'], template: '<article><slot /></article>' },
        CollectionRowActions: { name: 'CollectionRowActions', props: { actions: Array, layout: String, fullLabels: Boolean }, template: '<div data-testid="preview-actions" />' },
        ProblemCategoryPreview: { name: 'ProblemCategoryPreview', props: ['category'], template: '<div data-testid="category-preview"><slot name="actions" /></div>' },
        ProblemCategorySheetForm: true,
        ConfirmDialog: true,
      },
    },
  });
}

beforeEach(() => {
  vi.clearAllMocks();
});

describe('IndexProblemCategory', () => {
  it('links positive visible problem counts to problems.index?category=<id> and leaves zero as plain text', () => {
    const wrapper = mountPage();

    const firstRow = wrapper.get('[data-testid="cell-row-1"]');
    const link = firstRow.get('[data-testid="category-problems-link"]');
    expect(link.element.tagName).toBe('A');
    expect(link.attributes('href')).toBe('/mocked-route/problems.index?category=1');
    expect(link.text()).toBe('3');

    const zeroRow = wrapper.get('[data-testid="cell-row-2"]');
    expect(zeroRow.find('a').exists()).toBe(false);
    expect(zeroRow.get('[data-testid="category-problems-zero"]').text()).toBe('0');
    wrapper.unmount();
  });

  it('guards deletion using problems_count (including trashed) rather than visible_problems_count', () => {
    const wrapper = mountPage({ delete: true });
    const rowActions = wrapper.findComponent({ name: 'CollectionPage' }).props('rowActions') as (item: typeof categories[number]) => { key: string }[];

    expect(rowActions(categories[0]!).map(action => action.key)).toEqual(['edit']);
    expect(rowActions(categories[1]!).map(action => action.key)).toEqual(['edit']);
    expect(rowActions(categories[2]!).map(action => action.key)).toEqual(['edit', 'delete']);
    wrapper.unmount();
  });

  it('renders ProblemCategoryPreview in the preview slot and strips actions from preview rows', () => {
    const wrapper = mountPage();

    expect(wrapper.findComponent({ name: 'CollectionRow' }).props('actions')).toEqual([]);
    expect(wrapper.findComponent({ name: 'ProblemCategoryPreview' }).props('category')).toEqual(categories[0]);
    expect(wrapper.findComponent({ name: 'CollectionRowActions' }).props()).toMatchObject({
      layout: 'preview',
      fullLabels: true,
    });
    wrapper.unmount();
  });
});
