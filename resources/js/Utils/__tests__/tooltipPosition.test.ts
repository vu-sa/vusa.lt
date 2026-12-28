import { describe, expect, it } from 'vite-plus/test';

import { placeTooltip } from '../tooltipPosition';

describe('placeTooltip', () => {
  it('places the tooltip to the right and below the pointer when it fits', () => {
    expect(
      placeTooltip({
        x: 200,
        y: 150,
        width: 180,
        height: 100,
        viewportWidth: 1000,
        viewportHeight: 800,
      }),
    ).toEqual({ x: 212, y: 162 });
  });

  it('flips to the left of the pointer when it does not fit on the right', () => {
    expect(
      placeTooltip({
        x: 850,
        y: 150,
        width: 200,
        height: 100,
        viewportWidth: 1000,
        viewportHeight: 800,
      }),
    ).toEqual({ x: 638, y: 162 });
  });

  it('clamps to the left margin when the tooltip does not fit on either side', () => {
    expect(
      placeTooltip({
        x: 180,
        y: 150,
        width: 260,
        height: 100,
        viewportWidth: 360,
        viewportHeight: 800,
      }),
    ).toEqual({ x: 8, y: 162 });
  });

  it('flips above the pointer when it does not fit below, and clamps otherwise', () => {
    expect(
      placeTooltip({
        x: 200,
        y: 720,
        width: 180,
        height: 120,
        viewportWidth: 1000,
        viewportHeight: 800,
      }),
    ).toEqual({ x: 212, y: 588 });

    expect(
      placeTooltip({
        x: 200,
        y: 80,
        width: 180,
        height: 180,
        viewportWidth: 1000,
        viewportHeight: 240,
      }),
    ).toEqual({ x: 212, y: 52 });
  });

  it('respects custom offset and margin values', () => {
    expect(
      placeTooltip({
        x: 750,
        y: 100,
        width: 120,
        height: 60,
        viewportWidth: 800,
        viewportHeight: 600,
        offset: 8,
        margin: 12,
      }),
    ).toEqual({ x: 622, y: 108 });
  });
});
