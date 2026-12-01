import { mount } from '@vue/test-utils';
import { CircleCheck, Globe, TriangleAlert } from '@lucide/vue';
import { describe, expect, it } from 'vitest';

import RecordFactStrip, { type RecordFact } from '@/Components/Patterns/RecordFactStrip.vue';
import { commonStubs } from '@/tests/stubs';

const mountStrip = (facts: RecordFact[], slots?: Record<string, string>) => mount(RecordFactStrip, {
  props: { facts },
  slots,
  global: { stubs: commonStubs },
});

describe('RecordFactStrip', () => {
  it('partitions status/signal facts to the left and context metadata facts to the right', () => {
    const wrapper = mountStrip([
      { key: 'status', label: 'Būsena', status: { label: 'Aktyvi', role: 'success', icon: CircleCheck }, detail: 'Kitas posėdis 10-15' },
      { key: 'visibility', group: 'status', label: 'Matomumas', labelIcon: Globe, tone: 'neutral', value: 'Rodoma tik ViSAK' },
      { key: 'tenant', label: 'Padalinys', value: 'MIF' },
      { key: 'members', label: 'Nariai', value: '5' },
    ]);

    const statusGroup = wrapper.get('[data-slot="record-facts-status"]');
    const metaGroup = wrapper.get('[data-slot="record-facts-meta"]');

    expect(statusGroup.element.tagName).toBe('DL');
    expect(metaGroup.element.tagName).toBe('DL');
    expect(statusGroup.findAll(':scope > div').map(card => card.attributes('data-fact'))).toEqual(['status', 'visibility']);
    expect(metaGroup.findAll(':scope > div').map(card => card.attributes('data-fact'))).toEqual(['tenant', 'members']);
    expect(metaGroup.classes()).toContain('lg:justify-end');
  });

  it('keeps metadata facts flush-left when there are no status cards or more than four metadata cards', () => {
    const metaOnly = mountStrip([
      { key: 'email', label: 'El. paštas', value: 'rep@vusa.lt' },
      { key: 'phone', label: 'Telefonas', value: '+37060000000' },
    ]);
    expect(metaOnly.find('[data-slot="record-facts-status"]').exists()).toBe(false);
    expect(metaOnly.get('[data-slot="record-facts-meta"]').classes()).toContain('lg:justify-start');

    const denseMeta = mountStrip([
      { key: 'status', label: 'Būsena', status: { label: 'Vėluoja', role: 'danger', icon: TriangleAlert } },
      ...Array.from({ length: 5 }, (_, index) => ({ key: `m-${index}`, label: `Laukas ${index}`, value: index })),
    ]);
    expect(denseMeta.get('[data-slot="record-facts-meta"]').classes()).toContain('lg:justify-start');
  });

  it('renders softly rounded, frosted backdrop-blurred mini-cards with high-contrast fallbacks and non-fixed height', () => {
    const wrapper = mountStrip([
      { key: 'status', label: 'Būsena', status: { label: 'Aktyvi', role: 'success', icon: CircleCheck } },
      { key: 'tenant', label: 'Padalinys', value: 'MIF' },
    ]);

    const statusCard = wrapper.get('[data-fact="status"]');
    const metaCard = wrapper.get('[data-fact="tenant"]');

    expect(statusCard.classes()).toEqual(expect.arrayContaining([
      'rounded-lg',
      'self-start',
      'backdrop-blur-sm',
      '[.a11y-contrast_&]:backdrop-blur-none',
      'bg-status-success-surface/80',
      'border-status-success-border',
    ]));
    expect(statusCard.attributes('data-status-role')).toBe('success');

    expect(metaCard.classes()).toEqual(expect.arrayContaining([
      'rounded-lg',
      'self-start',
      'backdrop-blur-sm',
      'bg-card/60',
      'border-border/80',
    ]));
  });

  it('applies custom surface, border and label classes and supports truncating long values', () => {
    const wrapper = mountStrip([
      {
        key: 'type',
        group: 'status',
        label: 'VU organas',
        value: 'Senatas',
        surfaceClass: 'bg-[#78003F]/10',
        borderClass: 'border-[#78003F]/25',
        labelClass: 'text-[#78003F]',
      },
      {
        key: 'institution',
        label: 'Institucija',
        value: 'Vilniaus universiteto Studentų atstovybės Matematikos ir informatikos fakulteto taryba',
        href: '/mano/institutions/1',
        truncate: true,
      },
    ]);

    const typeCard = wrapper.get('[data-fact="type"]');
    expect(typeCard.classes()).toEqual(expect.arrayContaining(['bg-[#78003F]/10', 'border-[#78003F]/25']));
    expect(typeCard.get('dt').classes()).toContain('text-[#78003F]');

    const link = wrapper.get('[data-fact="institution"] a');
    expect(link.classes()).toContain('truncate');
    expect(link.attributes('title')).toContain('Matematikos ir informatikos');
  });

  it('forwards custom #fact-<key> slots and renders unsafe URLs as plain text', () => {
    const wrapper = mountStrip(
      [
        { key: 'people', label: 'Nariai' },
        { key: 'profile', label: 'Profilis', value: 'Facebook', href: 'java\tscript:void(0)', external: true },
      ],
      {
        'fact-people': '<span data-testid="custom-people">2 nariai</span>',
      },
    );

    expect(wrapper.get('[data-fact="people"] [data-testid="custom-people"]').text()).toBe('2 nariai');
    expect(wrapper.get('[data-fact="profile"]').text()).toContain('Facebook');
    expect(wrapper.find('a[href*="script"]').exists()).toBe(false);
  });
});
