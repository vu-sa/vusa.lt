import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import type { ProblemSummary } from '@/Components/Problems/ProblemSummaryList.vue';
import type { ApiResult } from '@/Composables/useApi';
import { apiRequest } from '@/Composables/useApi';

import ProblemCategoryPreview from '../ProblemCategoryPreview.vue';
import type { ProblemCategoryPreviewItem } from '../ProblemCategoryPreview.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useApi', () => ({
  apiRequest: vi.fn(),
}));

const makeCategory = (overrides: Partial<ProblemCategoryPreviewItem> = {}): ProblemCategoryPreviewItem => ({
  id: 1,
  name: { lt: 'Studijų procesas', en: 'Study process' },
  description: { lt: 'Egzaminų ir paskaitų kokybė.', en: 'Exam and lecture quality.' },
  problems_count: 2,
  visible_problems_count: 2,
  ...overrides,
});

const makeProblem = (id: string, title: string): ProblemSummary => ({
  id,
  title,
  status: 'open',
  occurred_at: '2026-03-10',
  resolved_at: null,
  tenant: { id: 3, shortname: 'VU SA MIF' },
  responsible_user: { id: 'u1', name: 'Ona Onaitė' },
});

function okResult(items: ProblemSummary[], total = items.length): ApiResult<{ items: ProblemSummary[]; total: number }> {
  return { ok: true, status: 200, headers: null, data: { items, total }, body: null, message: null, errors: null, meta: null };
}

function deferred<T>() {
  let resolve!: (value: T) => void;
  const promise = new Promise<T>((res) => {
    resolve = res;
  });

  return { promise, resolve };
}

beforeEach(() => {
  vi.clearAllMocks();
});

describe('ProblemCategoryPreview', () => {
  it('shows a loading skeleton while fetching and then lists problems with padalinys and status', async () => {
    const pending = deferred<ApiResult<{ items: ProblemSummary[]; total: number }>>();
    vi.mocked(apiRequest).mockReturnValueOnce(pending.promise as ReturnType<typeof apiRequest>);

    const wrapper = mount(ProblemCategoryPreview, {
      props: { category: makeCategory() },
    });

    expect(wrapper.text()).toContain('Studijų procesas');
    expect(wrapper.get('[data-testid="category-preview-description"]').text()).toBe('Egzaminų ir paskaitų kokybė.');
    expect(wrapper.find('[data-slot="preview-section-skeleton"]').exists()).toBe(true);
    expect(apiRequest).toHaveBeenCalledWith(
      '/mocked-route/api.v1.admin.problemCategories.problems?problemCategory=1',
      expect.objectContaining({ signal: expect.any(AbortSignal) }),
    );

    pending.resolve(okResult([makeProblem('p1', 'Trūksta tvarkos aprašo')]));
    await flushPromises();

    expect(wrapper.find('[data-slot="preview-section-skeleton"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="problem-summary-list"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('Trūksta tvarkos aprašo');
    expect(wrapper.text()).toContain('VU SA MIF');
    expect(wrapper.find('[data-slot="status-badge"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="category-preview-show-all"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('shows the empty message when a category has no visible problems', async () => {
    vi.mocked(apiRequest).mockResolvedValueOnce(okResult([], 0) as never);

    const wrapper = mount(ProblemCategoryPreview, {
      props: { category: makeCategory({ problems_count: 0, visible_problems_count: 0 }) },
    });
    await flushPromises();

    expect(wrapper.text()).toContain('problems.categories.preview_empty');
    expect(wrapper.find('[data-slot="problem-summary-list"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('says why a category with only deleted problems cannot be deleted', async () => {
    vi.mocked(apiRequest).mockResolvedValueOnce(okResult([], 0) as never);

    const wrapper = mount(ProblemCategoryPreview, {
      props: { category: makeCategory({ problems_count: 1, visible_problems_count: 0 }) },
    });
    await flushPromises();

    expect(wrapper.text()).toContain('problems.categories.preview_trashed');
    wrapper.unmount();
  });

  it('shows an error alert when loading fails and retries on click', async () => {
    vi.mocked(apiRequest)
      .mockResolvedValueOnce({ ok: false, status: 500, headers: null, data: null, body: null, message: 'Server error', errors: null, meta: null })
      .mockResolvedValueOnce(okResult([makeProblem('p2', 'Atkurta problema')]) as never);

    const wrapper = mount(ProblemCategoryPreview, {
      props: { category: makeCategory() },
    });
    await flushPromises();

    const alert = wrapper.get('[data-testid="category-preview-error"]');
    expect(alert.attributes('role')).toBe('alert');
    expect(alert.text()).toContain('problems.categories.preview_error');

    await alert.get('button').trigger('click');
    await flushPromises();

    expect(wrapper.find('[data-testid="category-preview-error"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('Atkurta problema');
    wrapper.unmount();
  });

  it('links to all problems in the category when more than 20 exist', async () => {
    const items = Array.from({ length: 20 }, (_, index) => makeProblem(`p${index}`, `Problema ${index}`));
    vi.mocked(apiRequest).mockResolvedValueOnce(okResult(items, 25) as never);

    const wrapper = mount(ProblemCategoryPreview, {
      props: { category: makeCategory({ id: 7, visible_problems_count: 25 }) },
    });
    await flushPromises();

    const showAll = wrapper.get('[data-testid="category-preview-show-all"] a');
    expect(showAll.attributes('href')).toBe('/mocked-route/problems.index?category=7');
    expect(showAll.text()).toContain('problems.categories.preview_show_all');
    wrapper.unmount();
  });

  it('ignores a late response for a previously selected category', async () => {
    const first = deferred<ApiResult<{ items: ProblemSummary[]; total: number }>>();
    const second = deferred<ApiResult<{ items: ProblemSummary[]; total: number }>>();
    vi.mocked(apiRequest)
      .mockReturnValueOnce(first.promise as ReturnType<typeof apiRequest>)
      .mockReturnValueOnce(second.promise as ReturnType<typeof apiRequest>);

    const wrapper = mount(ProblemCategoryPreview, {
      props: { category: makeCategory({ id: 1, name: { lt: 'Pirma', en: 'First' } }) },
    });

    await wrapper.setProps({ category: makeCategory({ id: 2, name: { lt: 'Antra', en: 'Second' } }) });

    second.resolve(okResult([makeProblem('p-new', 'Antros kategorijos problema')], 1));
    await flushPromises();

    first.resolve(okResult([makeProblem('p-stale', 'Pasenusi problema')], 1));
    await flushPromises();

    expect(wrapper.text()).toContain('Antros kategorijos problema');
    expect(wrapper.text()).not.toContain('Pasenusi problema');
    wrapper.unmount();
  });
});
