import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import ReservationLifecycleTrack from '../ReservationLifecycleTrack.vue';

describe('ReservationLifecycleTrack', () => {
  it('marks earlier steps done, current step active, and later steps upcoming', () => {
    const wrapper = mount(ReservationLifecycleTrack, {
      props: { state: 'lent' },
    });

    const statuses = wrapper.findAll('[data-slot="lifecycle-steps"] li').map(step => [
      step.attributes('data-step'),
      step.attributes('data-step-status'),
    ]);

    expect(statuses).toEqual([
      ['created', 'done'],
      ['reserved', 'done'],
      ['lent', 'current'],
      ['returned', 'upcoming'],
    ]);
  });

  it('renders terminal rejected and cancelled states as a single status badge with note', () => {
    const wrapper = mount(ReservationLifecycleTrack, {
      props: { state: 'rejected', terminalNote: 'Įranga remontuojama' },
    });

    expect(wrapper.find('[data-slot="lifecycle-steps"]').exists()).toBe(false);
    expect(wrapper.get('[data-slot="status-badge"]').attributes('data-status-role')).toBe('danger');
    expect(wrapper.text()).toContain('Įranga remontuojama');
  });

  it('provides a compact step summary for narrow screens', () => {
    const wrapper = mount(ReservationLifecycleTrack, {
      props: { state: 'reserved' },
    });

    expect(wrapper.get('[data-slot="lifecycle-compact"]').text()).toContain('Rezervuota');
  });
});
