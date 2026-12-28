import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { createMockPage } from '@/tests/helpers/createMockPage';

import EventRow from '../EventRow.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const props = {
  title: 'Festivalis',
  date: '2026-09-04T09:00:00Z',
  href: '/lt/kalendorius/2026/festivalis',
};

describe('EventRow', () => {
  beforeEach(() => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { locale: 'lt' } }));
  });

  it('links the whole row and shows the date plate with the full date span', () => {
    const wrapper = mount(EventRow, {
      props: {
        ...props,
        endDate: '2026-09-06T09:00:00Z',
        location: 'VU kiemas',
        eyebrow: 'Koncertas',
      },
    });

    expect(wrapper.get('a').attributes('href')).toBe(props.href);
    expect(wrapper.get('[data-slot="date-plate"]').text()).toContain('04');
    expect(wrapper.text()).toMatch(/rugsėjo 4.6/);
    expect(wrapper.findAll('time').map((time) => time.attributes('datetime'))).toEqual([
      '2026-09-04',
      '2026-09-06',
    ]);
    expect(wrapper.text()).toContain('VU kiemas');
    expect(wrapper.text()).toContain('Koncertas');
  });

  it('names the month in the page language', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { locale: 'en' } }));

    expect(mount(EventRow, { props }).get('[data-slot="date-plate"]').text()).toMatch(/^SEP/i);
  });
});
