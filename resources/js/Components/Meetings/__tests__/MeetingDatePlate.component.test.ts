import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';
import { MeetingType } from '@/Types/enums';

import MeetingDatePlate from '../MeetingDatePlate.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const navigation = {
  position: 2,
  total: 3,
  previousHref: '/m/earlier',
  nextHref: '/m/later',
  previousDate: '2025-12-04T10:00:00+02:00',
  nextDate: '2026-04-04T10:00:00+03:00',
  previousType: MeetingType.Email,
  nextType: MeetingType.Remote,
};

const createWrapper = (overrides: Partial<typeof navigation> | Record<string, null> = {}) =>
  mount(MeetingDatePlate, {
    props: { value: '2026-03-04T10:00:00.000Z', navigation: { ...navigation, ...overrides } },
    global: { stubs: commonStubs },
  });

describe('MeetingDatePlate', () => {
  it('links both neighbours, naming their date and time', () => {
    const wrapper = createWrapper();
    const previous = wrapper.get('[data-step="previous"]');
    const next = wrapper.get('[data-step="next"]');

    expect(previous.attributes('href')).toBe('/m/earlier');
    expect(previous.get('.sr-only').text()).toMatch(
      /^meetings.record.previous_meeting: 2025 .*4 d\.$/,
    );
    expect(next.attributes('href')).toBe('/m/later');
    expect(next.get('.sr-only').text()).toMatch(/^meetings.record.next_meeting: 2026 .*10:00$/);
    expect(wrapper.findAll('.tooltip-content')).toHaveLength(2);
  });

  it('keeps an empty half at the start of the series', () => {
    const wrapper = createWrapper({ previousHref: null, previousDate: null, previousType: null });

    expect(wrapper.find('[data-step="previous"]').exists()).toBe(false);
    expect(wrapper.findAll('[data-step]')).toHaveLength(1);
    expect(wrapper.get('[role="group"]').element.children).toHaveLength(2);
    expect(
      wrapper.get('[role="group"]').element.lastElementChild?.querySelector('[data-step="next"]'),
    ).not.toBeNull();
  });

  it('draws the time as a clock, and none for a meeting without one', () => {
    const wrapper = mount(MeetingDatePlate, {
      props: { value: '2026-03-04T10:00:00.000Z', time: '15:30' },
    });

    expect(wrapper.get('[data-slot="meeting-date-plate-time"]').text()).toBe('15:30');
    expect(wrapper.get('[data-hand="hour"]').attributes('transform')).toBe('rotate(105 12 12)');
    expect(wrapper.get('[data-hand="minute"]').attributes('transform')).toBe('rotate(180 12 12)');

    const email = mount(MeetingDatePlate, {
      props: { value: '2026-03-04T10:00:00.000Z', time: null },
    });
    expect(email.find('[data-slot="meeting-date-plate-time"]').exists()).toBe(false);

    const spanned = mount(MeetingDatePlate, {
      props: { value: '2026-03-04T10:00:00.000Z', time: '13:00', endTime: '15:30' },
    });
    expect(spanned.get('[data-slot="meeting-date-plate-time"]').attributes('title')).toBe(
      '13:00–15:30',
    );
    expect(spanned.get('[data-slot="meeting-date-plate-time"] .sr-only').text()).toBe('–15:30');
    expect(spanned.find('[data-span="hours"]').exists()).toBe(true);
  });

  it('is a plain date without neighbours', () => {
    const wrapper = mount(MeetingDatePlate, {
      props: { value: '2026-03-04T10:00:00.000Z', navigation: null },
    });

    expect(wrapper.find('[role="group"]').exists()).toBe(false);
    expect(wrapper.get('time').text()).toContain('4');
  });
});
