import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import LogoOrnament from '../LogoOrnament.vue';
import esn from '../logos/logo-esn';
import kendo from '../logos/logo-kendo';
import khf from '../logos/logo-khf';
import type { OrnamentFinish } from '../premium';

const shapes = { 'logo-kendo': kendo, 'logo-khf': khf, 'logo-esn': esn };

const ornament = (
  kind: 'logo-kendo' | 'logo-khf' | 'logo-esn',
  finish: OrnamentFinish = 'plywood',
) =>
  mount({
    components: { LogoOrnament },
    setup: () => ({ shape: shapes[kind] }),
    template: `<svg><LogoOrnament kind="${kind}" :shape :radius="24" finish="${finish}" /></svg>`,
  });

describe('LogoOrnament', () => {
  it('paints a raster logo as its picture in every finish, frosted white on crystal', () => {
    for (const finish of [
      'plywood',
      'gilded',
      'porcelain',
      'stained-glass',
      'crystal',
    ] as OrnamentFinish[]) {
      const image = ornament('logo-kendo', finish).get('image');
      expect(image.attributes('href')).toBe(kendo.raster);
      expect(image.attributes('filter') !== undefined).toBe(finish === 'crystal');
    }
  });

  it('paints a traced logo with its paths and no picture', () => {
    const wrapper = ornament('logo-esn');
    expect(wrapper.find('image').exists()).toBe(false);
    expect(wrapper.findAll('path').length).toBeGreaterThan(esn.paths.length);
  });

  it('hangs a logo from its own hook point when it is off centre', () => {
    const { width, hangX } = khf;
    const placed = ornament('logo-khf').get('clipPath path').attributes('transform') ?? '';
    const fit = Number(placed.match(/scale\(([\d.]+)\)/)![1]);
    const left = Number(placed.match(/translate\((-?[\d.]+)/)![1]);

    expect(hangX).toBeLessThan(width / 2);
    expect(left).toBeCloseTo(-hangX! * fit);
  });
});
