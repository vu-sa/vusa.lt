import { describe, expect, it } from 'vite-plus/test';

import { quoteFilterValue } from '@/Search/core/services/FilterUtils';

import { matchesFilter } from '../searchAnswer';

const document = {
  title: 'A',
  tag_names: ['Mokslas && studijos, A || B (LT)'],
  tenant_shortname: 'VU SA',
  year: 2026,
  rate: 60,
  lang: 'lt',
};

describe('matchesFilter', () => {
  it.each([
    [`tag_names:=[${quoteFilterValue('Mokslas && studijos, A || B (LT)')}] && lang:=lt`, true],
    ['tenant_shortname:="VU SA"', true],
    ['tenant_shortname:="VU SA MIF"', false],
    ['rate:[50..74]', true],
    ['rate:[75..100]', false],
    ['(year:=2025 || year:=2026) && lang:=lt', true],
    ['((year:=2025 || year:=2026) && lang:=en)', false],
    ['lang:!=en', true],
    ['is_remote:=true', false],
    ['unlisted_field:=x', true],
    ['', true],
  ])('%s → %s', (filter, expected) => {
    expect(matchesFilter(document, filter)).toBe(expected);
  });

  it('reads a value with an escaped back-quote', () => {
    expect(matchesFilter({ name: 'a`b, c' }, `name:=${quoteFilterValue('a`b, c')}`)).toBe(true);
  });
});
