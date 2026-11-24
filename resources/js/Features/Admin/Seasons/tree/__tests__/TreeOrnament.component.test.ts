import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';

import TreeOrnament from '../ornament/TreeOrnament.vue';
import { CORDS, FINISHES } from '../ornament/premium';
import { LOGO_KINDS, type OrnamentKind } from '../ornament/types';

describe('craft ornaments', () => {
  it.each<OrnamentKind>(['paper-star', 'felt-mitten', 'ceramic-bell', 'wood-bird'])('renders and selects %s', async (kind) => {
    const wrapper = mount(TreeOrnament, { props: { kind, anchor: { x: 50, y: 50 }, label: 'Ornament' } });
    expect(wrapper.find(`[data-craft="${kind}"] path`).exists()).toBe(true);
    await wrapper.trigger('keydown.enter');
    expect(wrapper.emitted('select')).toHaveLength(1);
  });
});

describe('logo ornaments', () => {
  it.each(LOGO_KINDS)('cuts %s from wood and paints the logo on it', async (kind) => {
    const wrapper = mount(TreeOrnament, { props: { kind, anchor: { x: 50, y: 50 } } });
    await vi.dynamicImportSettled();
    const logo = wrapper.find(`[data-logo="${kind}"]`);
    expect(logo.exists()).toBe(true);
    // The plywood edge, its face and at least one painted colour.
    expect(logo.findAll('path').length).toBeGreaterThan(4);
  });
});

describe('earned looks', () => {
  it.each(FINISHES)('dresses a logo in %s', async (finish) => {
    const wrapper = mount(TreeOrnament, { props: { kind: 'logo-knf', finish, anchor: { x: 50, y: 50 } } });
    await vi.dynamicImportSettled();
    const logo = wrapper.find(`[data-logo="logo-knf"][data-finish="${finish}"]`);
    expect(logo.exists()).toBe(true);
    expect(logo.findAll('path').length).toBeGreaterThan(3);
  });

  it.each(CORDS)('hangs on a %s string', (cord) => {
    const wrapper = mount(TreeOrnament, { props: { kind: 'logo-knf', cord, anchor: { x: 50, y: 50 } } });
    const string = wrapper.find(`[data-slot="ornament-string"][data-cord="${cord}"]`);
    expect(string.find('line').attributes()).toMatchObject({ x1: '50', y1: '50', x2: '50', y2: '100' });
  });
});
