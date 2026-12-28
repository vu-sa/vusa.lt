import { describe, expect, it } from 'vite-plus/test';

import { BULB_SWATCHES, clampBulbColor } from '../ornament/types';

describe('clampBulbColor', () => {
  it('leaves the picker swatches alone', () => {
    for (const swatch of BULB_SWATCHES.filter((color) => color !== '#f4f1ea')) {
      expect(clampBulbColor(swatch)).toBe(swatch);
    }
  });

  it('lifts a colour too dark to see on the fir', () => {
    expect(clampBulbColor('#000000')).not.toBe('#000000');
    expect(clampBulbColor('#0a1a0a')).not.toBe('#0a1a0a');
  });

  it('dims pure white so it does not vanish into the snow', () => {
    expect(clampBulbColor('#ffffff')).not.toBe('#ffffff');
  });

  it('passes anything that is not a hex colour through', () => {
    expect(clampBulbColor('var(--brand)')).toBe('var(--brand)');
  });
});
