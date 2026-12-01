import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';

import MeetingDatePlate from '../MeetingDatePlate.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const navigation = {
  position: 2,
  total: 3,
  previousHref: '/m/earlier',
  nextHref: '/m/later',
  previousDate: '2025-12-04T10:00:00+02:00',
  nextDate: '2026-04-04T10:00:00+03:00',
  previousLabel: '12-04',
  nextLabel: '04-04',
};

const createWrapper = (overrides: Partial<typeof navigation> | Record<string, null> = {}) =>
  mount(MeetingDatePlate, { props: { value: '2026-03-04T10:00:00.000Z', navigation: { ...navigation, ...overrides } } });

describe('MeetingDatePlate', () => {
  it('links both neighbours, naming the whole date the short label leaves out', () => {
    const wrapper = createWrapper();
    const previous = wrapper.get('[data-step="previous"]');
    const next = wrapper.get('[data-step="next"]');

    expect(previous.attributes('href')).toBe('/m/earlier');
    expect(previous.get('span[aria-hidden]').text()).toBe('12-04');
    expect(previous.get('.sr-only').text()).toContain('meetings.record.previous_meeting: 2025');
    expect(next.attributes('href')).toBe('/m/later');
    expect(next.get('.sr-only').text()).toContain('meetings.record.next_meeting: 2026');
  });

  it('keeps an empty half at the start of the series', () => {
    const wrapper = createWrapper({ previousHref: null, previousDate: null, previousLabel: null });

    expect(wrapper.find('[data-step="previous"]').exists()).toBe(false);
    expect(wrapper.get('[role="group"]').element.children).toHaveLength(2);
    expect(wrapper.get('[role="group"]').element.lastElementChild?.getAttribute('data-step')).toBe('next');
  });

  it('is a plain date without neighbours', () => {
    const wrapper = mount(MeetingDatePlate, { props: { value: '2026-03-04T10:00:00.000Z', navigation: null } });

    expect(wrapper.find('[role="group"]').exists()).toBe(false);
    expect(wrapper.get('time').text()).toContain('4');
  });
});
