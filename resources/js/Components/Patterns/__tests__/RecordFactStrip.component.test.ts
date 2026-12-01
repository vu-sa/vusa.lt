import { mount } from '@vue/test-utils';
import { CircleCheck } from '@lucide/vue';
import { describe, expect, it } from 'vitest';

import RecordFactStrip, { type RecordFact } from '@/Components/Patterns/RecordFactStrip.vue';
import { commonStubs } from '@/tests/stubs';

const mountStrip = (facts: RecordFact[], slots?: Record<string, string>) => mount(RecordFactStrip, {
  props: { facts },
  slots,
  global: { stubs: commonStubs },
});

describe('RecordFactStrip', () => {
  it('orders facts by their potential size and keeps the given order within a size', () => {
    const wrapper = mountStrip([
      { key: 'institution', size: 'long', label: 'Institucija', value: 'A' },
      { key: 'people', label: 'Atstovai', value: 'Vardenis Pavardenis' },
      { key: 'time', size: 'short', label: 'Laikas', value: '12:00' },
      { key: 'visibility', label: 'Matomumas', value: 'B' },
      { key: 'tenant', size: 'short', label: 'Padalinys', value: 'VU SA' },
    ]);

    expect(wrapper.findAll('[data-fact]').map(fact => fact.attributes('data-fact')))
      .toEqual(['time', 'tenant', 'people', 'visibility', 'institution']);
  });

  it('is one definition list whose long values wrap instead of hiding behind a hover', () => {
    const name = 'Vilniaus universiteto Matematikos ir informatikos fakulteto taryba';
    const wrapper = mountStrip([{ key: 'institution', size: 'long', label: 'Institucija', value: name, href: '/mano/institutions/1' }]);

    expect(wrapper.element.tagName).toBe('DL');
    expect(wrapper.get('a').text()).toBe(name);
    expect(wrapper.get('a').classes()).not.toContain('truncate');
  });

  it('shows a secondary status with the value it happened at', () => {
    const fact = mountStrip([
      { key: 'synced', label: 'Sinchronizuota', value: 'prieš 2 d.', status: { label: 'Pavyko', role: 'success', icon: CircleCheck } },
    ]).get('[data-fact="synced"]');

    expect(fact.attributes('data-status-role')).toBe('success');
    expect(fact.get('dd').text()).toContain('Pavyko');
    expect(fact.get('[data-slot="fact-value"]').text()).toBe('prieš 2 d.');
  });

  it('forwards custom #fact-<key> slots and label colours, and renders unsafe URLs as plain text', () => {
    const wrapper = mountStrip(
      [
        { key: 'people', label: 'Nariai', labelClass: 'text-brand' },
        { key: 'profile', label: 'Profilis', value: 'Facebook', href: 'java\tscript:void(0)', external: true },
      ],
      { 'fact-people': '<span data-testid="custom-people">2 nariai</span>' },
    );

    expect(wrapper.get('[data-fact="people"] [data-testid="custom-people"]').text()).toBe('2 nariai');
    expect(wrapper.get('[data-fact="people"] dt').classes()).toContain('text-brand');
    expect(wrapper.get('[data-fact="profile"]').text()).toContain('Facebook');
    expect(wrapper.find('a[href*="script"]').exists()).toBe(false);
  });
});
