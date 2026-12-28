import { describe, expect, it } from 'vite-plus/test';

import { shownCloudCover } from '../weather/types';

describe('shownCloudCover', () => {
  it('draws no clouds when the weather reads clear, however much cover is reported', () => {
    expect(
      shownCloudCover({
        snow: 0,
        condition: 'clear',
        cloudCover: 19,
        wind: 4,
        isDay: true,
        temperature: 5,
      }),
    ).toBe(0);
  });

  it('follows the reported cover otherwise, and none without weather', () => {
    expect(
      shownCloudCover({
        snow: 0,
        condition: 'cloudy',
        cloudCover: 96,
        wind: 6,
        isDay: true,
        temperature: 4,
      }),
    ).toBe(96);
    expect(shownCloudCover(null)).toBe(0);
  });
});
