import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import ReservationLifecycleTrack from '../ReservationLifecycleTrack.vue';

describe('ReservationLifecycleTrack', () => {
  it('marks earlier steps done, current step active, and later steps upcoming on the 4-segment bar', () => {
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
    expect(wrapper.get('[data-slot="status-text"]').attributes('data-status-role')).toBe('progress');
    expect(wrapper.find('[data-slot="lifecycle-step-count"]').exists()).toBe(true);
  });

  it('omits the step counter once the item is returned', () => {
    const wrapper = mount(ReservationLifecycleTrack, {
      props: { state: 'returned' },
    });

    expect(wrapper.find('[data-slot="lifecycle-step-count"]').exists()).toBe(false);
    expect(wrapper.get('[data-slot="status-text"]').text()).toContain('Grąžinta');
  });

  it('renders terminal rejected and cancelled states cleanly with inline note and no progress rail', () => {
    const wrapper = mount(ReservationLifecycleTrack, {
      props: { state: 'rejected', terminalNote: 'Įranga remontuojama' },
    });

    expect(wrapper.find('[data-slot="lifecycle-steps"]').exists()).toBe(false);
    expect(wrapper.get('[data-slot="status-text"]').attributes('data-status-role')).toBe('danger');
    expect(wrapper.text()).toContain('Įranga remontuojama');
  });
});
