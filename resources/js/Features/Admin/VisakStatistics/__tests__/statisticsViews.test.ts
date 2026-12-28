import { describe, expect, it } from 'vite-plus/test';

import {
  formatCounts,
  seatsOf,
  statisticsRows,
  statusShift,
  unitChanges,
  unitRates,
  voteCounts,
  voteRate,
} from '../statisticsViews';
import type {
  StatisticsCoverage,
  StatisticsInstitution,
  StatisticsMeetingRecord,
  StatisticsTenant,
} from '../types';

const body = (id: string, over: Partial<StatisticsInstitution> = {}): StatisticsInstitution => ({
  id,
  name: id,
  type_id: 1,
  state: 'met',
  meetings_count: 1,
  active_representatives: 0,
  duties_total: 0,
  duties_vacant: 0,
  ...over,
});
const unit = (id: number, institutions: StatisticsInstitution[]) =>
  ({ id, shortname: `VU SA U${id}`, institutions }) as StatisticsTenant;
const coverage = (tenants: StatisticsTenant[]) =>
  ({
    types: [
      { id: 2, title: 'B' },
      { id: 1, title: 'A' },
    ],
    tenants,
  }) as StatisticsCoverage;
const meeting = (
  institutionIds: string[],
  votes: Partial<StatisticsMeetingRecord['votes']> = {},
): StatisticsMeetingRecord => ({
  id: null,
  date: '2026-09-01',
  format: null,
  institution_ids: institutionIds,
  filled: true,
  discussed: 0,
  votes: { aligned: 0, mixed: 0, neutral: 0, misaligned: 0, unknown: 0, ...votes },
});

describe('statisticsRows', () => {
  it('puts a joint meeting in every unit it belongs to', () => {
    const rows = statisticsRows(
      coverage([unit(1, [body('a')]), unit(2, [body('b')]), unit(3, [])]),
      [meeting(['a', 'b']), meeting(['b'])],
    );

    expect(rows.map((row) => [row.label, row.meetings.length])).toEqual([
      ['U1', 1],
      ['U2', 2],
    ]);
  });

  it('orders one unit by type, then by meetings', () => {
    const rows = statisticsRows(
      coverage([
        unit(1, [
          body('a'),
          body('busy', { meetings_count: 5 }),
          body('untyped', { type_id: null }),
          body('b', { type_id: 2 }),
        ]),
      ]),
      [],
    );

    expect(rows.map((row) => row.key)).toEqual(['b', 'busy', 'a', 'untyped']);
  });
});

describe('vote rates', () => {
  it('keeps unfilled votes in the total and gives no rate below ten votes', () => {
    expect(voteRate(voteCounts([meeting(['a'], { aligned: 6, unknown: 4 })]))).toBe(60);
    expect(voteRate(voteCounts([meeting(['a'], { aligned: 6, unknown: 3 })]))).toBeNull();
  });

  it('names small units apart and compares only those with enough votes in both terms', () => {
    const rows = statisticsRows(
      coverage([unit(1, [body('a')]), unit(2, [body('b')]), unit(3, [body('c')])]),
      [
        meeting(['a'], { aligned: 10 }),
        meeting(['b'], { aligned: 2 }),
        meeting(['c'], { aligned: 5, misaligned: 5 }),
      ],
    );
    const previous = {
      label: '',
      rates: { met: null, aligned: null, timely: null, filled: null },
      meetings_count: 0,
      units: [
        { tenant_id: 1, aligned: 80, votes: 20 },
        { tenant_id: 3, aligned: 90, votes: 4 },
      ],
    };

    expect(unitRates(rows).few.map((row) => row.label)).toEqual(['U2']);
    expect(unitChanges(rows, previous)).toEqual([
      { key: '1', label: 'U1', value: 100, before: 80 },
    ]);
  });
});

it('counts meetings without a format as unset', () => {
  expect(formatCounts([meeting(['a']), { ...meeting(['a']), format: 'email' }])).toEqual({
    in_person: 0,
    remote: 0,
    email: 1,
    unset: 1,
  });
});

it('fills the held seats with people and leaves the vacant ones open', () => {
  const seats = seatsOf([
    body('a', {
      duties_total: 2,
      duties_vacant: 1,
      representatives: [{ id: '1', name: 'Ona', profile_photo_path: null }],
    }),
  ]);

  expect(seats).toEqual([
    { label: 'a', state: 'good', person: 'Ona' },
    { label: 'a', state: 'open' },
  ]);
});

it('needs two days to show a shift', () => {
  const day = {
    date: '2026-09-01',
    all: 3,
    needs_attention: 1,
    overdue: 1,
    approaching: 0,
    no_activity: 0,
    current: 1,
    recent_check_in: 1,
  };

  expect(statusShift([day])).toBeNull();
  expect(statusShift([day, { ...day, date: '2026-09-02', overdue: 0, current: 2 }])).toMatchObject({
    before: { good: 2, bad: 1 },
    now: { good: 3, bad: 0 },
  });
});
