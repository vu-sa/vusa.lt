import preview from '#storybook/preview';
import { withPageProps } from '@/mocks/withPageProps';

import IndexProblemCategory from './IndexProblemCategory.vue';

const sampleCategories = [
  {
    id: 1,
    slug: 'studiju-procesas',
    name: { lt: 'Studijų procesas', en: 'Study process' },
    description: {
      lt: 'Paskaitų, atsiskaitymų ir studijų programų kokybės klausimai.',
      en: 'Lecture, assessment and programme quality issues.',
    },
    problems_count: 3,
    visible_problems_count: 2,
    created_at: '2025-10-01T10:00:00Z',
    updated_at: '2026-03-10T14:30:00Z',
  },
  {
    id: 2,
    slug: 'infrastruktura',
    name: { lt: 'Infrastruktūra', en: 'Infrastructure' },
    description: {
      lt: 'Auditorijos, bendrabučiai ir prieinamumas.',
      en: 'Lecture halls, dormitories and accessibility.',
    },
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

/** A short configuration list: a table on desktop, rows on a phone. */
const meta = preview.meta({
  title: 'Admin/Types and categories/Problem category list',
  component: IndexProblemCategory,
  tags: ['!autodocs'],
  globals: {
    surface: 'admin',
    viewport: { value: 'desktop', isRotated: false },
  },
  decorators: [
    withPageProps({
      app: { env: 'local', path: 'mano/problemCategories', url: 'https://www.vusa.test' },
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

export const List = meta.story();
