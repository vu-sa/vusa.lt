import { describe, expect, it } from 'vitest';

import { groupFormerTermsByCadence, type DutyCadence } from '../formerTermsByCadence';

const cadences: DutyCadence[] = [
  { id: 'c-2023', label: '2023–2024', start_date: '2023-07-01', end_date: '2024-06-30' },
  { id: 'c-2025', label: '2025–2026', start_date: '2025-07-01', end_date: '2026-06-30' },
  { id: 'c-2024', label: '2024–2025', start_date: '2024-07-01', end_date: '2025-06-30' },
];

const term = (id: string, start_date: string | null, end_date: string | null) => ({
  id,
  pivot: { start_date, end_date },
});

describe('groupFormerTermsByCadence', () => {
  it('returns an empty list when there are no former terms', () => {
    expect(groupFormerTermsByCadence([], cadences)).toEqual([]);
  });

  it('orders groups newest cadence first and omits empty cadences', () => {
    const groups = groupFormerTermsByCadence([
      term('old', '2023-09-01', '2024-05-01'),
      term('recent', '2025-09-01', '2026-05-01'),
    ], cadences);

    expect(groups.map(group => group.key)).toEqual(['c-2025', 'c-2023']);
    expect(groups[0]?.items.map(item => item.id)).toEqual(['recent']);
    expect(groups[1]?.items.map(item => item.id)).toEqual(['old']);
  });

  it('places a term spanning two cadences into the one it overlaps most', () => {
    const mostly2024 = term('a', '2024-06-01', '2025-05-01'); // 30 days in 2023–2024, 305 in 2024–2025
    const mostly2023 = term('b', '2023-08-01', '2024-07-15'); // 335 days in 2023–2024, 15 in 2024–2025

    const groups = groupFormerTermsByCadence([mostly2024, mostly2023], cadences);

    expect(groups.map(group => [group.key, group.items.map(item => item.id)])).toEqual([
      ['c-2024', ['a']],
      ['c-2023', ['b']],
    ]);
  });

  it('breaks equal-overlap ties in favour of the newer cadence', () => {
    // 10 days in 2023–2024 (June 21..30) and 10 days in 2024–2025 (July 1..10).
    const balanced = term('tie', '2024-06-21', '2024-07-10');

    const groups = groupFormerTermsByCadence([balanced], cadences);

    expect(groups).toHaveLength(1);
    expect(groups[0]?.key).toBe('c-2024');
  });

  it('places terms outside every cadence into the trailing other group, newest first inside each group', () => {
    const groups = groupFormerTermsByCadence([
      term('before', '2020-01-01', '2021-06-30'),
      term('undated', null, null),
      term('in-cadence-early', '2024-07-01', '2024-12-31'),
      term('in-cadence-late', '2025-01-01', '2025-06-30'),
    ], cadences);

    expect(groups.map(group => group.key)).toEqual(['c-2024', 'other']);
    expect(groups[0]?.items.map(item => item.id)).toEqual(['in-cadence-late', 'in-cadence-early']);
    expect(groups[1]?.cadence).toBeNull();
    expect(groups[1]?.items.map(item => item.id)).toEqual(['before', 'undated']);
  });
});
