import { mount } from '@vue/test-utils';
import { expect, it, vi } from 'vite-plus/test';

import StudyProgramUsage from '../StudyProgramUsage.vue';
import type { StudyProgramTerm } from '../types';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const cadences = [
  { id: 'c-2023', label: '2023–2024', start_date: '2023-07-01', end_date: '2024-06-30' },
];

const term = (id: string, linked = true, note: string | null = null): StudyProgramTerm => ({
  id,
  start_date: '2024-01-01',
  end_date: null,
  study_program_note: note,
  use_original_duty_name: true,
  person: {
    id: linked ? `user-${id}` : null,
    name: `Narys ${id}`,
    pronouns: null,
    profile_photo_path: null,
    profile_photo_focal_point: null,
  },
  cadences: [{ id: 'c-2023' }],
  duty: { id: linked ? `duty-${id}` : null, name: 'Kuratorius', institution: 'VU SA MIF' },
});

const rows = (wrapper: ReturnType<typeof mount>) =>
  wrapper.findAll('[data-testid="study-program-term"]');

it('links each term to its duty and leaves deleted records unlinked', () => {
  const wrapper = mount(StudyProgramUsage, {
    props: {
      usage: { terms: [term('a', true, '1 grupė'), term('b', false)], cadences, hidden_count: 1 },
    },
  });

  expect(rows(wrapper)[0]!.find('a[href*="duties.show"]').exists()).toBe(true);
  expect(rows(wrapper)[0]!.text()).toContain('1 grupė');
  expect(rows(wrapper)[1]!.find('a').exists()).toBe(false);
  expect(wrapper.find('[data-testid="study-program-hidden-terms"]').exists()).toBe(true);
});

it('shows ten terms until all are asked for', async () => {
  const terms = Array.from({ length: 12 }, (_, index) => term(String(index)));
  const wrapper = mount(StudyProgramUsage, {
    props: { usage: { terms, cadences, hidden_count: 0 } },
  });
  expect(rows(wrapper)).toHaveLength(10);

  await wrapper
    .findAll('button')
    .find((button) => button.text().includes('Rodyti visus'))!
    .trigger('click');

  expect(rows(wrapper)).toHaveLength(12);
});
