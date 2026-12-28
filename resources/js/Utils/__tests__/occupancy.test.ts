import { describe, expect, it } from 'vite-plus/test';

import { groupByTerm, isCuratorDuty, nestSeats, termStatus, termYearSpan } from '../occupancy';

describe('termStatus', () => {
  const today = '2026-09-20';

  it('treats an open-ended term that has started as current', () => {
    expect(termStatus({ start_date: '2026-01-01', end_date: null }, today)).toBe('current');
  });

  it('treats a term with a future end date as current', () => {
    expect(termStatus({ start_date: '2026-01-01', end_date: '2026-12-31' }, today)).toBe('current');
  });

  it('does not count a term that starts in the future', () => {
    expect(termStatus({ start_date: '2026-09-21', end_date: null }, today)).toBe('upcoming');
  });

  it('counts a term starting today as current', () => {
    expect(termStatus({ start_date: '2026-09-20' }, today)).toBe('current');
  });

  it('keeps a term current through its end date', () => {
    expect(termStatus({ start_date: '2026-01-01', end_date: '2026-09-20' }, today)).toBe('current');
    expect(termStatus({ start_date: '2026-01-01', end_date: '2026-09-20' }, '2026-09-21')).toBe(
      'ended',
    );
  });

  it('includes a term that starts and ends on the same day', () => {
    expect(termStatus({ start_date: today, end_date: today }, today)).toBe('current');
  });

  it('accepts full ISO timestamps', () => {
    expect(
      termStatus(
        { start_date: '2026-01-01T00:00:00.000000Z', end_date: '2026-09-20T00:00:00.000000Z' },
        today,
      ),
    ).toBe('current');
  });
});

describe('termYearSpan', () => {
  const today = '2026-09-20';

  it('runs from the first year to now while any term is in force', () => {
    expect(
      termYearSpan(
        [
          { start_date: '2019-07-01', end_date: '2020-06-30' },
          { start_date: '2025-07-01', end_date: null },
        ],
        'dabar',
        today,
      ),
    ).toBe('2019–dabar');
  });

  it("ends at the last term's end for a former member", () => {
    expect(
      termYearSpan(
        [
          { start_date: '2020-07-01', end_date: '2021-06-30' },
          { start_date: '2019-07-01', end_date: '2020-06-30' },
        ],
        'dabar',
        today,
      ),
    ).toBe('2019–2021');
  });

  it('collapses a single year', () => {
    expect(
      termYearSpan([{ start_date: '2020-02-01', end_date: '2020-06-30' }], 'dabar', today),
    ).toBe('2020');
  });

  it('has nothing to say without dated terms', () => {
    expect(termYearSpan([], 'dabar', today)).toBeNull();
  });
});

describe('isCuratorDuty', () => {
  it('returns true when duty types intersect with curator type ids', () => {
    expect(isCuratorDuty([8], [8, 9])).toBe(true);
    expect(isCuratorDuty([6, 8], [8, 9])).toBe(true);
  });

  it('returns false when duty types do not intersect with curator type ids', () => {
    expect(isCuratorDuty([6], [8, 9])).toBe(false);
    expect(isCuratorDuty([], [8, 9])).toBe(false);
    expect(isCuratorDuty(null, [8, 9])).toBe(false);
    expect(isCuratorDuty([undefined, null], [8, 9])).toBe(false);
  });
});

describe('groupByTerm', () => {
  const item = (name: string, start_date: string, end_date: string | null) => ({
    name,
    pivot: { start_date, end_date },
  });

  it('keeps the given order now and next, and lists ended terms newest first', () => {
    const groups = groupByTerm(
      [
        item('old', '2018-07-01', '2019-06-30'),
        item('b', '2026-02-01', null),
        item('same end, later start', '2024-09-01', '2025-06-30'),
        item('a', '2026-01-01', '2026-09-20'),
        item('same end, earlier start', '2024-07-01', '2025-06-30T00:00:00.000000Z'),
        item('next', '2026-10-01', null),
      ],
      '2026-09-20',
    );

    expect(groups.current.map(({ name }) => name)).toEqual(['b', 'a']);
    expect(groups.upcoming.map(({ name }) => name)).toEqual(['next']);
    expect(groups.ended.map(({ name }) => name)).toEqual([
      'same end, later start',
      'same end, earlier start',
      'old',
    ]);
  });
});

describe('nestSeats', () => {
  const term = (id: string, start_date: string, via_dutiable_id: string | null = null) => ({
    pivot: { id, start_date, via_dutiable_id },
  });
  const rows = (terms: ReturnType<typeof term>[], newestFirst = false) =>
    nestSeats(terms, newestFirst).map(({ item, nested, sourceId }) => [
      item.pivot.id,
      nested,
      sourceId,
    ]);

  it('puts each seat under the term granting it, both ways round', () => {
    const terms = [
      term('seat', '2025-01-01', 'late'),
      term('late', '2025-01-01'),
      term('early', '2024-01-01'),
    ];

    expect(rows(terms)).toEqual([
      ['early', false, null],
      ['late', false, null],
      ['seat', true, null],
    ]);
    expect(rows(terms, true)).toEqual([
      ['late', false, null],
      ['seat', true, null],
      ['early', false, null],
    ]);
  });

  it('leaves a seat alone when its granting term is elsewhere, naming that term', () => {
    expect(rows([term('seat', '2025-01-01', 'elsewhere')])).toEqual([['seat', false, 'elsewhere']]);
  });
});
