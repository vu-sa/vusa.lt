import { CircleCheck } from '@lucide/vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import RecordFactStrip, { type RecordFact } from '@/Components/Patterns/RecordFactStrip.vue';
import { commonStubs } from '@/tests/stubs';

const mountStrip = (facts: RecordFact[], slots?: Record<string, string>) =>
  mount(RecordFactStrip, {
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

    expect(wrapper.findAll('[data-fact]').map((fact) => fact.attributes('data-fact'))).toEqual([
      'time',
      'tenant',
      'people',
      'visibility',
      'institution',
    ]);
  });

  it('is one definition list whose long values wrap instead of hiding behind a hover', () => {
    const name = 'Vilniaus universiteto Matematikos ir informatikos fakulteto taryba';
    const wrapper = mountStrip([
      {
        key: 'institution',
        size: 'long',
        label: 'Institucija',
        value: name,
        href: '/mano/institutions/1',
      },
    ]);

    expect(wrapper.element.tagName).toBe('DL');
    expect(wrapper.get('a').text()).toBe(name);
    expect(wrapper.get('a').classes()).not.toContain('truncate');
  });

  it('shows a secondary status with the value it happened at', () => {
    const fact = mountStrip([
      {
        key: 'synced',
        label: 'Sinchronizuota',
        value: 'prieš 2 d.',
        status: { label: 'Pavyko', role: 'success', icon: CircleCheck },
      },
    ]).get('[data-fact="synced"]');

    expect(fact.attributes('data-status-role')).toBe('success');
    expect(fact.get('dd').text()).toContain('Pavyko');
    expect(fact.get('[data-slot="fact-value"]').text()).toBe('prieš 2 d.');
  });

  it('forwards custom #fact-<key> slots and renders unsafe URLs as plain text', () => {
    const wrapper = mountStrip(
      [
        { key: 'people', label: 'Nariai' },
        {
          key: 'profile',
          label: 'Profilis',
          value: 'Facebook',
          href: 'java\tscript:void(0)',
          external: true,
        },
      ],
      { 'fact-people': '<span data-testid="custom-people">2 nariai</span>' },
    );

    expect(wrapper.get('[data-fact="people"] [data-testid="custom-people"]').text()).toBe(
      '2 nariai',
    );
    expect(wrapper.get('[data-fact="profile"]').text()).toContain('Facebook');
    expect(wrapper.find('a[href*="script"]').exists()).toBe(false);
  });

  it('links only the named part of a compact detail', () => {
    const wrapper = mount(RecordFactStrip, {
      props: {
        density: 'compact',
        facts: [
          {
            key: 'status',
            label: 'Veiklos būklė',
            status: { label: 'Suplanuotas posėdis', role: 'info', icon: CircleCheck },
            detail: 'Suplanuotas posėdis: gruodžio 7 d. · posėdžių nebus iki gruodžio 21 d.',
            detailLink: { text: 'gruodžio 7 d.', href: '/mano/meetings/1' },
          },
        ],
      },
      global: { stubs: commonStubs },
    });

    expect(wrapper.get('a').text()).toBe('gruodžio 7 d.');
    expect(wrapper.get('a').attributes('href')).toBe('/mano/meetings/1');
    expect(wrapper.get('dd').text()).toContain(
      'Suplanuotas posėdis: gruodžio 7 d. · posėdžių nebus iki gruodžio 21 d.',
    );
  });

  it('keeps the label and the status word for screen readers in compact cards', () => {
    const wrapper = mount(RecordFactStrip, {
      props: {
        density: 'compact',
        facts: [
          {
            key: 'status',
            label: 'Veiklos būklė',
            status: { label: 'Vėluoja', role: 'danger', icon: CircleCheck },
            detail: 'Paskutinis posėdis buvo spalio 1 d.',
          },
          {
            key: 'withheld',
            label: 'Kita',
            status: { label: 'Nerodoma', role: 'neutral', icon: CircleCheck },
          },
        ],
      },
      global: { stubs: commonStubs },
    });
    const status = wrapper.get('[data-fact="status"]');

    expect(status.get('dt').classes()).toContain('sr-only');
    expect(status.get('dd .sr-only').text()).toBe('Vėluoja.');
    expect(status.get('dd').text()).toContain('Paskutinis posėdis buvo spalio 1 d.');
    expect(wrapper.get('[data-fact="withheld"] dd').text()).toBe('Nerodoma');
    expect(wrapper.find('[data-fact="withheld"] dd .sr-only').exists()).toBe(false);
    expect(wrapper.get('[data-fact="withheld"] dd .min-w-0 > span').classes()).toContain(
      'text-status-neutral',
    );
  });

  it('renders external fact links as new-tab anchors with an external icon', () => {
    const wrapper = mountStrip([
      {
        key: 'public',
        label: 'Nuoroda',
        value: 'Vieša forma',
        href: 'https://www.vusa.lt/registracija/nariai',
        external: true,
      },
    ]);

    const link = wrapper.get('[data-fact="public"] a');
    expect(link.attributes('href')).toBe('https://www.vusa.lt/registracija/nariai');
    expect(link.attributes('target')).toBe('_blank');
    expect(link.attributes('rel')).toBe('noopener noreferrer');
    expect(link.text()).toContain('Vieša forma');
    expect(link.find('[data-slot="external-link-icon"]').exists()).toBe(true);
  });

  it('renders a plain compact fact as borderless text without card surface classes', () => {
    const wrapper = mount(RecordFactStrip, {
      props: {
        density: 'compact',
        facts: [
          { key: 'people', label: 'Atstovai', value: 'Jonas Jonaitis' },
          { key: 'visibility', label: 'Matomumas', value: 'Rodoma tik ViSAK', plain: true },
        ],
      },
      global: { stubs: commonStubs },
    });

    const visibility = wrapper.get('[data-fact="visibility"]');
    expect(visibility.classes()).not.toContain('border');
    expect(visibility.classes()).not.toContain('rounded-lg');
    expect(visibility.classes()).not.toContain('bg-card/60');
  });
});
