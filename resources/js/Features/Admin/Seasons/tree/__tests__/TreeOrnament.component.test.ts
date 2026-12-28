import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import { CORDS, FINISHES } from '../ornament/premium';
import TreeOrnament from '../ornament/TreeOrnament.vue';
import { LOGO_KINDS, vusaSealColor, type OrnamentKind } from '../ornament/types';

describe('craft ornaments', () => {
  it.each<OrnamentKind>(['paper-star', 'felt-mitten', 'ceramic-bell', 'wood-bird'])(
    'renders and selects %s',
    async (kind) => {
      const wrapper = mount(TreeOrnament, {
        props: { kind, anchor: { x: 50, y: 50 }, label: 'Ornament' },
      });
      expect(wrapper.find(`[data-craft="${kind}"] path`).exists()).toBe(true);
      await wrapper.trigger('keydown.enter');
      expect(wrapper.emitted('select')).toHaveLength(1);
    },
  );
});

describe('the VU SA bauble', () => {
  it('paints the seal in the colour that goes with its glass, exactly as picked', async () => {
    const wrapper = mount(TreeOrnament, {
      props: { kind: 'bulb-vusa', color: '#1a1512', anchor: { x: 50, y: 50 } },
    });
    await vi.dynamicImportSettled();

    const seal = wrapper.find('[data-slot="vusa-seal"]');
    expect(seal.exists()).toBe(true);
    expect(seal.find('path').attributes('fill')).toBe('#ffffff');
    expect(wrapper.find('circle[fill="#1a1512"]').exists()).toBe(true);
  });

  it('uses the first glass and seal together for an off-brand colour', async () => {
    const wrapper = mount(TreeOrnament, {
      props: { kind: 'bulb-vusa', color: '#d94a3d', anchor: { x: 50, y: 50 } },
    });
    await vi.dynamicImportSettled();

    expect(wrapper.get('[data-slot="vusa-seal"] path').attributes('fill')).toBe('#ffffff');
    expect(wrapper.find('circle[fill="#bb061e"]').exists()).toBe(true);
    expect(wrapper.find('circle[fill="#d94a3d"]').exists()).toBe(false);
  });

  it('looks up seal colours case-insensitively', () => {
    expect(vusaSealColor('#FFB113')).toBe('#000000');
  });

  it('leaves a plain bauble without the seal', async () => {
    const wrapper = mount(TreeOrnament, {
      props: { kind: 'bulb', color: '#1a1512', anchor: { x: 50, y: 50 } },
    });
    await vi.dynamicImportSettled();

    expect(wrapper.find('[data-slot="vusa-seal"]').exists()).toBe(false);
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
    const wrapper = mount(TreeOrnament, {
      props: { kind: 'logo-knf', finish, anchor: { x: 50, y: 50 } },
    });
    await vi.dynamicImportSettled();
    const logo = wrapper.find(`[data-logo="logo-knf"][data-finish="${finish}"]`);
    expect(logo.exists()).toBe(true);
    expect(logo.findAll('path').length).toBeGreaterThan(3);
  });

  it.each(CORDS)('hangs on a %s string', (cord) => {
    const wrapper = mount(TreeOrnament, {
      props: { kind: 'logo-knf', cord, anchor: { x: 50, y: 50 } },
    });
    const string = wrapper.find(`[data-slot="ornament-string"][data-cord="${cord}"]`);
    expect(string.find('line').attributes()).toMatchObject({
      x1: '50',
      y1: '50',
      x2: '50',
      y2: '100',
    });
  });
});
