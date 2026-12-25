import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import OverviewNumbers from '../OverviewNumbers.vue';

describe('OverviewNumbers', () => {
  const numbers = [
    { key: 'overdue', label: 'Vėluoja', value: 2, href: '/mano/institutions', tone: 'danger' as const },
    { key: 'incomplete', label: 'Neužpildyti posėdžiai', value: 0, href: '/mano/meetings', tone: 'attention' as const },
  ];

  it('makes every number a link to what it counts', () => {
    const wrapper = mount(OverviewNumbers, { props: { numbers } });

    expect(wrapper.findAll('a').map(link => link.attributes('href'))).toEqual(['/mano/institutions', '/mano/meetings']);
  });

  it('lights a number only while it is non-zero', () => {
    const wrapper = mount(OverviewNumbers, { props: { numbers } });

    expect(wrapper.find('[data-number="overdue"] span span').classes()).toContain('text-status-danger');
    expect(wrapper.find('[data-number="incomplete"] span span').classes()).not.toContain('text-status-attention');
  });

  it('draws a change as an arrow and a number, and no change as nothing', () => {
    const wrapper = mount(OverviewNumbers, { props: {
      numbers: [{ ...numbers[0]!, change: { by: -7, unit: '%' } }, { ...numbers[1]!, change: { by: 0 } }],
      against: '2025–2026',
    } });
    const marks = wrapper.findAll('[data-slot="change-mark"]');

    expect(marks).toHaveLength(1);
    expect(marks[0]!.attributes('data-direction')).toBe('down');
    expect(marks[0]!.get('[aria-hidden="true"]:not(svg)').text()).toBe('7%');
    expect(marks[0]!.get('.sr-only').text()).toContain('2025–2026');
  });
});
