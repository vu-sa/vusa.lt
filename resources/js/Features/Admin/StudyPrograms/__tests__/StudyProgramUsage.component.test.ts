import { mount } from '@vue/test-utils';
import { expect, it, vi } from 'vite-plus/test';

import StudyProgramUsage from '../StudyProgramUsage.vue';
import type { StudyProgramTerm } from '../types';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const term = (id: string, linked = true): StudyProgramTerm => ({
  id,
  start_date: '2024-01-01',
  end_date: null,
  use_original_duty_name: true,
  person: { id: linked ? `user-${id}` : null, name: `Narys ${id}`, pronouns: null },
  duty: { id: linked ? `duty-${id}` : null, name: 'Kuratorius', institution: 'VU SA MIF' },
});

const rows = (wrapper: ReturnType<typeof mount>) =>
  wrapper.findAll('[data-testid="study-program-term"]');

it('links each term to its duty and leaves deleted records unlinked', () => {
  const wrapper = mount(StudyProgramUsage, {
    props: { usage: { terms: [term('a'), term('b', false)], hidden_count: 1 } },
  });

  expect(rows(wrapper)[0]!.find('a[href*="duties.show"]').exists()).toBe(true);
  expect(rows(wrapper)[1]!.find('a').exists()).toBe(false);
  expect(wrapper.find('[data-testid="study-program-hidden-terms"]').exists()).toBe(true);
});

it('shows ten terms until all are asked for', async () => {
  const terms = Array.from({ length: 12 }, (_, index) => term(String(index)));
  const wrapper = mount(StudyProgramUsage, { props: { usage: { terms, hidden_count: 0 } } });
  expect(rows(wrapper)).toHaveLength(10);

  await wrapper.get('button').trigger('click');

  expect(rows(wrapper)).toHaveLength(12);
});
