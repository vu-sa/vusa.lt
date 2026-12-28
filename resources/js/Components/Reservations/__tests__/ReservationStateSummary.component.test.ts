import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';
import { defineComponent } from 'vue';

import type { ReservationStateCount } from '@/Utils/ReservationStatus';

import ReservationResourceStateTag from '../ReservationResourceStateTag.vue';
import ReservationStateSummary from '../ReservationStateSummary.vue';

// Popover positions with popper, which jsdom cannot do; render the slots inline instead so the
// breakdown is assertable.
const popoverStubs = {
  Popover: defineComponent({ name: 'PopoverStub', template: '<div><slot /></div>' }),
  PopoverTrigger: defineComponent({ name: 'PopoverTriggerStub', template: '<div><slot /></div>' }),
  PopoverContent: defineComponent({
    name: 'PopoverContentStub',
    template: '<div class="popover-content"><slot /></div>',
  }),
};

const mountSummary = (states: ReservationStateCount[], unresolved = false) =>
  mount(ReservationStateSummary, {
    props: { states, unresolved },
    global: { stubs: popoverStubs },
  });

describe('ReservationStateSummary', () => {
  it('renders a dash when the scope leaves no items', () => {
    const wrapper = mountSummary([]);

    expect(wrapper.text()).toContain('—');
    expect(wrapper.findComponent(ReservationResourceStateTag).exists()).toBe(false);
  });

  it('shows the plain item tag when every item is in the same state', () => {
    const wrapper = mountSummary([{ state: 'lent', count: 3 }], true);

    const tag = wrapper.findComponent(ReservationResourceStateTag);

    expect(tag.exists()).toBe(true);
    expect(tag.props('state')).toBe('lent');
    expect(tag.props('unresolved')).toBe(true);
  });

  it('marks a reservation whose items are in different states as mixed with semantic dots', () => {
    const wrapper = mountSummary([
      { state: 'created', count: 2 },
      { state: 'lent', count: 1 },
    ]);

    expect(wrapper.findComponent(ReservationResourceStateTag).exists()).toBe(false);
    expect(wrapper.text()).toContain('reservations.status_mixed');
    expect(wrapper.findAll('[data-slot="reservation-state-dot"]')).toHaveLength(2);
  });

  it('breaks the mix down per state, with how many items are in each', () => {
    const wrapper = mountSummary([
      { state: 'created', count: 2 },
      { state: 'lent', count: 1 },
    ]);

    const breakdown = wrapper.find('.popover-content');

    expect(breakdown.text()).toContain('Pateikta');
    expect(breakdown.text()).toContain('Paskolinta');
    expect(breakdown.findAll('li').map((item) => item.text())).toEqual([
      'Pateikta2',
      'Paskolinta1',
    ]);
  });
});
