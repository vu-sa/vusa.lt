import { onUnmounted } from 'vue';
import type { Decorator } from '@storybook/vue3-vite';

import preview from '#storybook/preview';
import type { ProblemSummary } from '@/Components/Problems/ProblemSummaryList.vue';
import { withPageProps } from '@/mocks/withPageProps';

import IndexProblemCategory from './IndexProblemCategory.vue';

const sampleCategories = [
  {
    id: 1,
    slug: 'studiju-procesas',
    name: { lt: 'Studijų procesas', en: 'Study process' },
    description: { lt: 'Paskaitų, atsiskaitymų ir studijų programų kokybės klausimai.', en: 'Lecture, assessment and programme quality issues.' },
    problems_count: 3,
    visible_problems_count: 2,
    created_at: '2025-10-01T10:00:00Z',
    updated_at: '2026-03-10T14:30:00Z',
  },
  {
    id: 2,
    slug: 'infrastruktura',
    name: { lt: 'Infrastruktūra', en: 'Infrastructure' },
    description: { lt: 'Auditorijos, bendrabučiai ir prieinamumas.', en: 'Lecture halls, dormitories and accessibility.' },
    problems_count: 24,
    visible_problems_count: 24,
    created_at: '2025-10-02T10:00:00Z',
    updated_at: '2026-03-12T09:15:00Z',
  },
  {
    id: 3,
    slug: 'nepanaudota',
    name: { lt: 'Socialiniai klausimai', en: 'Social issues' },
    description: { lt: 'Stipendijos ir socialinė parama.', en: 'Scholarships and social support.' },
    problems_count: 0,
    visible_problems_count: 0,
    created_at: '2025-11-01T10:00:00Z',
    updated_at: '2025-11-01T10:00:00Z',
  },
];

const problemsByCategory: Record<string, { items: ProblemSummary[]; total: number }> = {
  1: {
    total: 2,
    items: [
      {
        id: '01J00000000000000000000011',
        title: 'Trūksta atsiskaitymo tvarkos aprašo daliai dalykų',
        status: 'open',
        occurred_at: '2026-03-14',
        resolved_at: null,
        tenant: { id: 3, shortname: 'VU SA MIF' },
        responsible_user: { id: 'u1', name: 'Ona Onaitė' },
      },
      {
        id: '01J00000000000000000000012',
        title: 'Vėluojantys egzaminų įvertinimai po sesijos',
        status: 'resolved',
        occurred_at: '2026-02-01',
        resolved_at: '2026-02-15',
        tenant: { id: 2, shortname: 'VU SA IF' },
        responsible_user: null,
      },
    ],
  },
  2: {
    total: 24,
    items: Array.from({ length: 20 }, (_, index) => ({
      id: `01J00000000000000000000${String(index + 20).padStart(2, '0')}`,
      title: `Infrastruktūros problema #${index + 1}`,
      status: index % 3 === 0 ? 'open' : index % 3 === 1 ? 'in_progress' : 'resolved',
      occurred_at: `2026-03-${String(20 - index).padStart(2, '0')}`,
      resolved_at: null,
      tenant: { id: 1, shortname: index % 2 === 0 ? 'VU SA' : 'VU SA MIF' },
      responsible_user: null,
    })),
  },
  3: { total: 0, items: [] },
};

/**
 * Sets `?view=preview&item=<id>` before `CollectionPage` reads the URL and serves mocked responses
 * for `api.v1.admin.problemCategories.problems` without touching unrelated fetches.
 */
function withPreviewMock(selectedId: number): Decorator {
  return story => ({
    components: { story },
    setup() {
      const originalHref = window.location.href;
      const originalFetch = window.fetch.bind(window);

      const url = new URL(originalHref);
      url.searchParams.set('view', 'preview');
      url.searchParams.set('item', String(selectedId));
      window.history.replaceState(window.history.state, '', url.toString());

      window.fetch = async (input, init) => {
        const requestUrl = typeof input === 'string' ? input : input instanceof URL ? input.toString() : input.url;
        if (requestUrl.includes('problemCategories.problems')) {
          const id = new URL(requestUrl, window.location.origin).searchParams.get('problemCategory') ?? String(selectedId);
          const payload = problemsByCategory[id] ?? { items: [], total: 0 };

          return new Response(JSON.stringify({ success: true, data: payload }), {
            status: 200,
            headers: { 'Content-Type': 'application/json' },
          });
        }

        return originalFetch(input, init);
      };

      onUnmounted(() => {
        window.fetch = originalFetch;
        window.history.replaceState(window.history.state, '', originalHref);
      });
    },
    template: '<div class="p-6"><story /></div>',
  });
}

/** Problem categories collection page with the on-demand preview pane active. */
const meta = preview.meta({
  title: 'Admin/Collections/Types and categories/Problem categories',
  component: IndexProblemCategory,
  tags: ['!autodocs'],
  globals: {
    surface: 'admin',
    viewport: { value: 'desktop', isRotated: false },
  },
  decorators: [
    withPageProps({
      app: { locale: 'lt', env: 'local', path: 'mano/problemCategories', url: 'https://www.vusa.test' },
      auth: {
        user: { id: 'u1', name: 'Ona Onaitė', pronouns: { lt: 'ji/jos', en: 'she/her' } },
        can: { index: { problem: true }, create: { problem: true }, forceDelete: {} },
      },
    }),
  ],
  args: {
    problemCategories: sampleCategories,
    abilities: { delete: true },
  },
});

export default meta;

export const Preview = meta.story({
  decorators: [withPreviewMock(1)],
});

export const PreviewWithMoreThanTwenty = meta.story({
  decorators: [withPreviewMock(2)],
});

export const List = meta.story();
