import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import ReservationLifecycleTrack from '../ReservationLifecycleTrack.vue';

const tooltipStubs = {
  TooltipProvider: { template: '<div><slot /></div>' },
  Tooltip: { template: '<div><slot /></div>' },
  TooltipTrigger: { template: '<div><slot /></div>' },
  TooltipContent: { template: '<div data-slot="tooltip-content"><slot /></div>' },
};

describe('ReservationLifecycleTrack', () => {
  it('renders 4 segments with centered icons, coloring only the current status icon and tooltipping each stage', () => {
    const wrapper = mount(ReservationLifecycleTrack, {
      props: { state: 'lent' },
      global: { stubs: tooltipStubs },
    });

    const items = wrapper.findAll('[data-slot="lifecycle-steps"] li');
    expect(items.map(step => [step.attributes('data-step'), step.attributes('data-step-status')])).toEqual([
      ['created', 'done'],
      ['reserved', 'done'],
      ['lent', 'current'],
      ['returned', 'upcoming'],
    ]);

    const icons = wrapper.findAll('[data-slot="lifecycle-step-icon"]');
    expect(icons).toHaveLength(4);
    expect(icons[0]!.classes()).toContain('text-muted-foreground');
    expect(icons[1]!.classes()).toContain('text-muted-foreground');
    expect(icons[2]!.classes()).toContain('text-status-progress');
    expect(icons[3]!.classes()).toContain('text-muted-foreground/45');

    const tooltips = wrapper.findAll('[data-slot="tooltip-content"]').map(node => node.text());
    expect(tooltips).toEqual(['Pateikta', 'Rezervuota', 'Paskolinta', 'Grąžinta']);
  });

  it('omits the step counter once the item is returned', () => {
    const wrapper = mount(ReservationLifecycleTrack, {
      props: { state: 'returned' },
      global: { stubs: tooltipStubs },
    });

    expect(wrapper.find('[data-slot="lifecycle-step-count"]').exists()).toBe(false);
    expect(wrapper.get('[data-slot="status-text"]').text()).toContain('Grąžinta');
  });

  it('renders terminal rejected and cancelled states cleanly with inline note and no progress rail', () => {
    const wrapper = mount(ReservationLifecycleTrack, {
      props: { state: 'rejected', terminalNote: 'Įranga remontuojama' },
      global: { stubs: tooltipStubs },
    });

    expect(wrapper.find('[data-slot="lifecycle-steps"]').exists()).toBe(false);
    expect(wrapper.get('[data-slot="status-text"]').attributes('data-status-role')).toBe('danger');
    expect(wrapper.text()).toContain('Įranga remontuojama');
  });
});
