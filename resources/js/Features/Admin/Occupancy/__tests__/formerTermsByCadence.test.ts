import { describe, expect, it } from 'vite-plus/test';

import {
  groupFormerTermsByCadence,
  type DutyCadence,
  type ServedCadence,
} from '../formerTermsByCadence';

const cadences: DutyCadence[] = [
  { id: 'c-2023', label: '2023–2024', start_date: '2023-07-01', end_date: '2024-06-30' },
  { id: 'c-2026', label: '2026–2027', start_date: '2026-07-01', end_date: '2027-06-30' },
  { id: 'c-2025', label: '2025–2026', start_date: '2025-07-01', end_date: '2026-06-30' },
  { id: 'c-2024', label: '2024–2025', start_date: '2024-07-01', end_date: '2025-06-30' },
];
const today = '2026-10-12';

const term = (
  key: string,
  memberships: ServedCadence[],
  end_date: string | null,
  current = false,
) => ({
  key,
  cadences: memberships,
  current,
  pivot: { start_date: '2023-08-01', end_date },
});

describe('groupFormerTermsByCadence', () => {
  it('creates a uniquely keyed row for each of the server memberships, newest cadence first', () => {
    const groups = groupFormerTermsByCadence(
      [
        term(
          'long-term',
          [
            { id: 'c-2023', ordinal: 1 },
            { id: 'c-2024', ordinal: 2 },
            { id: 'c-2025', ordinal: 3 },
          ],
          '2026-06-30',
        ),
      ],
      cadences,
      today,
    );

    expect(
      groups.flatMap((group) => group.items.map((row) => [row.rowKey, row.cadenceOrdinal])),
    ).toEqual([
      ['c-2025:long-term', 3],
      ['c-2024:long-term', 2],
      ['c-2023:long-term', 1],
    ]);
  });

  it('includes a current holder’s past cadences and skips the current cadence for that holder', () => {
    const groups = groupFormerTermsByCadence(
      [
        term(
          'still-serving',
          [
            { id: 'c-2025', ordinal: 1 },
            { id: 'c-2026', ordinal: 2 },
          ],
          null,
          true,
        ),
        term('ended', [{ id: 'c-2026', ordinal: 1 }], '2026-09-01'),
        term('current-without-cadence', [], null, true),
      ],
      cadences,
      today,
    );

    expect(groups.map((group) => group.items.map((row) => row.rowKey))).toEqual([
      ['c-2026:ended'],
      ['c-2025:still-serving'],
    ]);
  });

  it('keeps uncategorized ended terms in other dates, newest first', () => {
    const groups = groupFormerTermsByCadence(
      [term('earlier', [], '2024-06-30'), term('recent', [], '2025-06-30')],
      cadences,
      today,
    );

    expect(groups.map((group) => group.key)).toEqual(['other']);
    expect(groups[0]?.items.map((row) => row.rowKey)).toEqual(['other:recent', 'other:earlier']);
  });
});
