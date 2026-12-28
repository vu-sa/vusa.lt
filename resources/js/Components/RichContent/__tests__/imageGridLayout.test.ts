import { describe, expect, it } from 'vite-plus/test';

import { phoneSpans } from '../imageGridLayout';

const third = 'col-span-2' as const;
const half = 'col-span-3' as const;
const twoThirds = 'col-span-4' as const;
const full = 'col-span-full' as const;

describe('phoneSpans', () => {
  it.each([
    ['a row of thirds', [third, third, third], ['full', 'full', 'full']],
    ['a wide and a narrow photo', [twoThirds, third], ['full', 'full']],
    ['a long run of thirds', [third, third, third, third], ['half', 'half', 'half', 'half']],
    [
      'an odd long run of thirds',
      [third, third, third, third, third],
      ['half', 'half', 'half', 'half', 'full'],
    ],
    ['halves', [half, half], ['half', 'half']],
    ['a lone half between others', [full, half, twoThirds], ['full', 'full', 'full']],
    ['no photos', [], []],
  ])('lays out %s', (_, colspans, expected) => {
    expect(phoneSpans(colspans)).toEqual(expected);
  });
});
