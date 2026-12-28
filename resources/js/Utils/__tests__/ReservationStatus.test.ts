import { describe, expect, it } from 'vite-plus/test';

import {
  computeReservationStats,
  daysUnresolved,
  getBacktrackAction,
  getNextStep,
  groupByStep,
  getPrimaryAction,
  getRejectablePivotIds,
  getReservationStates,
  isPivotPickupOverdue,
  isPivotUnresolved,
  isReservationSelectable,
  isReservationUnresolved,
  matchesStatusFilter,
  reservationDaysUnresolved,
  type DashboardReservation,
  type ReservationPivot,
  type ReservationResourceState,
} from '../ReservationStatus';

const NOW = new Date('2026-07-13T12:00:00Z');

function pivot(
  overrides: Partial<ReservationPivot> & { state: ReservationResourceState },
): ReservationPivot {
  return {
    id: Math.random().toString(36).slice(2),
    start_time: '2026-07-10T10:00:00Z',
    end_time: '2026-07-20T10:00:00Z',
    returned_at: null,
    updated_at: '2026-07-01T10:00:00Z',
    quantity: 1,
    state_properties: { tagType: 'info', description: '' },
    approvable: true,
    backtrackable: false,
    cancellable: false,
    ...overrides,
  };
}

function reservation(pivots: ReservationPivot[]): DashboardReservation {
  return {
    id: 'res-1',
    name: "Fresher's camp",
    description: null,
    start_time: '2026-07-10T10:00:00Z',
    end_time: '2026-07-20T10:00:00Z',
    created_at: '2026-07-01T10:00:00Z',
    users: [],
    resources: pivots.map((p, index) => ({
      id: `resource-${index}`,
      name: `Resource ${index}`,
      tenant: { id: 'tenant-1', shortname: 'VU SA MIF' },
      pivot: p,
    })),
  };
}

describe('unresolved rules', () => {
  it('treats a lent item past its end time as unresolved', () => {
    const lentLate = pivot({ state: 'lent', end_time: '2026-07-11T10:00:00Z' });

    expect(isPivotUnresolved(lentLate, NOW)).toBe(true);
    expect(daysUnresolved(lentLate, NOW)).toBe(2);
  });

  it('does not treat a returned item past its end time as unresolved', () => {
    const returnedLate = pivot({ state: 'returned', end_time: '2026-07-11T10:00:00Z' });

    expect(isPivotUnresolved(returnedLate, NOW)).toBe(false);
    expect(daysUnresolved(returnedLate, NOW)).toBe(0);
  });

  it('does not treat an item without dates as overdue', () => {
    const undated = pivot({ state: 'reserved', start_time: null, end_time: null });

    expect(isPivotUnresolved(undated, NOW)).toBe(false);
    expect(daysUnresolved(undated, NOW)).toBe(0);
    expect(isPivotPickupOverdue(undated, NOW)).toBe(false);
  });

  it('does not treat a lent item still within its period as unresolved', () => {
    expect(isPivotUnresolved(pivot({ state: 'lent' }), NOW)).toBe(false);
  });

  it('treats any active state past its end time as unresolved', () => {
    expect(
      isPivotUnresolved(pivot({ state: 'created', end_time: '2026-07-11T10:00:00Z' }), NOW),
    ).toBe(true);
    expect(
      isPivotUnresolved(pivot({ state: 'reserved', end_time: '2026-07-11T10:00:00Z' }), NOW),
    ).toBe(true);
  });

  it('flags a reserved item that was never picked up', () => {
    const uncollected = pivot({ state: 'reserved', start_time: '2026-07-01T10:00:00Z' });

    expect(isPivotPickupOverdue(uncollected, NOW)).toBe(true);
    expect(
      isPivotPickupOverdue(pivot({ state: 'lent', start_time: '2026-07-01T10:00:00Z' }), NOW),
    ).toBe(false);
  });
});

describe('getReservationStates', () => {
  it('reports every state the items are in, counted, in chain order', () => {
    const row = reservation([
      pivot({ state: 'lent' }),
      pivot({ state: 'created' }),
      pivot({ state: 'lent' }),
    ]);

    expect(getReservationStates(row)).toEqual([
      { state: 'created', count: 1 },
      { state: 'lent', count: 2 },
    ]);
  });

  it('keeps the real state even when a loan is past its end time', () => {
    const row = reservation([
      pivot({ state: 'lent' }),
      pivot({ state: 'lent', end_time: '2026-07-01T10:00:00Z' }),
    ]);

    expect(getReservationStates(row)).toEqual([{ state: 'lent', count: 2 }]);
  });

  it('reports live and terminal states side by side rather than hiding one', () => {
    const row = reservation([pivot({ state: 'returned' }), pivot({ state: 'reserved' })]);

    expect(getReservationStates(row)).toEqual([
      { state: 'reserved', count: 1 },
      { state: 'returned', count: 1 },
    ]);
  });

  it('scopes the states to the pivots the administrator owns', () => {
    const row = reservation([
      pivot({ state: 'created', approvable: false }),
      pivot({ state: 'lent', approvable: true }),
    ]);

    expect(getReservationStates(row)).toEqual([
      { state: 'created', count: 1 },
      { state: 'lent', count: 1 },
    ]);
    expect(getReservationStates(row, { approvableOnly: true })).toEqual([
      { state: 'lent', count: 1 },
    ]);
  });

  it('is empty when the scope leaves no pivots', () => {
    const foreign = reservation([pivot({ state: 'created', approvable: false })]);

    expect(getReservationStates(foreign, { approvableOnly: true })).toEqual([]);
  });

  it('reports the worst lateness across the row', () => {
    const row = reservation([
      pivot({ state: 'lent', end_time: '2026-07-11T10:00:00Z' }),
      pivot({ state: 'lent', end_time: '2026-07-03T10:00:00Z' }),
    ]);

    expect(reservationDaysUnresolved(row, {}, NOW)).toBe(10);
  });
});

describe('isReservationUnresolved', () => {
  it('is true when any scoped pivot is past its end time', () => {
    const row = reservation([
      pivot({ state: 'lent', end_time: '2026-07-01T10:00:00Z' }),
      pivot({ state: 'created' }),
    ]);

    expect(isReservationUnresolved(row, {}, NOW)).toBe(true);
  });

  it('is false when all pivots are on time or terminal', () => {
    expect(isReservationUnresolved(reservation([pivot({ state: 'lent' })]), {}, NOW)).toBe(false);
    expect(isReservationUnresolved(reservation([pivot({ state: 'returned' })]), {}, NOW)).toBe(
      false,
    );
  });
});

describe('getPrimaryAction', () => {
  const past = '2026-07-11T10:00:00Z';

  it.each([
    ['created', '2026-07-20T10:00:00Z', 'approve', 'approved'],
    ['created', past, 'close', 'rejected'],
    ['reserved', '2026-07-20T10:00:00Z', 'handOver', 'approved'],
    ['reserved', past, 'close', 'not_collected'],
    ['lent', '2026-07-20T10:00:00Z', 'takeBack', 'approved'],
    ['lent', past, 'takeBack', 'approved'],
  ] as const)('for a %s item ending %s: %s by %s', (state, end_time, kind, decision) => {
    expect(getPrimaryAction(reservation([pivot({ id: 'p', state, end_time })]), NOW)).toEqual({
      kind,
      decision,
      state,
      pivotIds: ['p'],
    });
  });

  it('acts on the earliest open stage only, leaving expired items for last', () => {
    const row = reservation([
      pivot({ id: 'p-lent', state: 'lent' }),
      pivot({ id: 'p-expired', state: 'created', end_time: past }),
      pivot({ id: 'p-reserved', state: 'reserved' }),
      pivot({ id: 'p-created', state: 'created' }),
    ]);

    expect(getPrimaryAction(row, NOW)).toMatchObject({ kind: 'approve', pivotIds: ['p-created'] });
  });

  it('ignores pivots the administrator does not own', () => {
    const row = reservation([
      pivot({ id: 'p-foreign', state: 'created', approvable: false }),
      pivot({ id: 'p-mine', state: 'lent', approvable: true }),
    ]);

    expect(getPrimaryAction(row, NOW)).toMatchObject({ state: 'lent', pivotIds: ['p-mine'] });
  });

  it('returns null when there is nothing left to advance', () => {
    expect(getPrimaryAction(reservation([pivot({ state: 'returned' })]), NOW)).toBeNull();
  });
});

describe('getNextStep', () => {
  it('dates a pickup and a return by the items, not the reservation', () => {
    const pickup = reservation([pivot({ state: 'reserved', start_time: '2026-07-15T10:00:00Z' })]);
    const giveBack = reservation([pivot({ state: 'lent', end_time: '2026-07-18T10:00:00Z' })]);

    expect(getNextStep(pickup, {}, NOW)).toMatchObject({
      kind: 'handOver',
      at: '2026-07-15T10:00:00Z',
      overdue: false,
    });
    expect(getNextStep(giveBack, {}, NOW)).toMatchObject({
      kind: 'takeBack',
      at: '2026-07-18T10:00:00Z',
      overdue: false,
    });
  });

  it('puts what a requester already holds before what still waits', () => {
    const row = reservation([
      pivot({ state: 'created' }),
      pivot({ state: 'lent', end_time: '2026-07-11T10:00:00Z', approvable: false }),
    ]);

    expect(getNextStep(row, {}, NOW)).toMatchObject({ kind: 'takeBack', overdue: true });
    expect(getNextStep(row, { approvableOnly: true }, NOW)).toMatchObject({ kind: 'approve' });
  });

  it('falls back to the reservation when an item has no dates, and is null once everything is finished', () => {
    expect(getNextStep(reservation([pivot({ state: 'lent', end_time: null })]), {}, NOW)?.at).toBe(
      '2026-07-20T10:00:00Z',
    );
    expect(getNextStep(reservation([pivot({ state: 'returned' })]), {}, NOW)).toBeNull();
  });
});

describe('groupByStep', () => {
  const period = { start_time: '2026-07-15T10:00:00Z', end_time: '2026-07-20T10:00:00Z' };
  const past = { start_time: '2026-07-01T10:00:00Z', end_time: '2026-07-10T10:00:00Z' };
  const group = (...pivots: ReservationPivot[]) =>
    groupByStep(reservation(pivots).resources, period, NOW);

  it('orders the steps by urgency and gathers every finished state last', () => {
    const groups = group(
      pivot({ state: 'returned' }),
      pivot({ state: 'cancelled' }),
      pivot({ state: 'rejected' }),
      pivot({ state: 'reserved', ...past }),
      pivot({ state: 'created', ...past }),
      pivot({ state: 'lent', start_time: null, end_time: null }),
      pivot({ state: 'reserved', start_time: null, end_time: null }),
      pivot({ state: 'created', start_time: null, end_time: null }),
      pivot({ state: 'lent', ...past }),
    );

    expect(groups.map(({ key }) => key)).toEqual([
      'late',
      'approve',
      'handOver',
      'takeBack',
      'not_approved',
      'not_collected',
      'done',
    ]);
    expect(groups.at(-1)).toMatchObject({ kind: null, at: null });
    expect(groups.at(-1)!.resources).toHaveLength(3);
    expect(groups[0]).toMatchObject({ overdue: true });
  });

  it('dates a step by the pickup or the return, whichever comes next', () => {
    const [approve, takeBack] = group(
      pivot({ state: 'created', start_time: null, end_time: null }),
      pivot({ state: 'lent', start_time: null, end_time: null }),
    );

    expect(approve!.at).toBe('2026-07-15T10:00:00.000Z');
    expect(takeBack!.at).toBe('2026-07-20T10:00:00.000Z');
  });

  it('speaks for the reservation when one item has its own period, and for nobody when all differ', () => {
    const own = (day: string) =>
      pivot({
        state: 'created',
        start_time: `2026-07-${day}T10:00:00Z`,
        end_time: '2026-07-19T10:00:00Z',
      });

    expect(
      group(own('16'), pivot({ state: 'created', start_time: null, end_time: null }))[0]!.at,
    ).toBe('2026-07-15T10:00:00.000Z');
    expect(group(own('16'), own('17'))[0]!.at).toBeNull();
    expect(group(own('16'))[0]!.at).toBe('2026-07-16T10:00:00.000Z');
  });
});

describe('getBacktrackAction', () => {
  it('acts on the most advanced reversible state only', () => {
    const row = reservation([
      pivot({ id: 'p-reserved', state: 'reserved', backtrackable: true }),
      pivot({ id: 'p-lent', state: 'lent', backtrackable: true }),
      pivot({ id: 'p-returned', state: 'returned', backtrackable: true }),
    ]);

    expect(getBacktrackAction(row)).toEqual({ state: 'returned', pivotIds: ['p-returned'] });
  });

  it('ignores resources without an active approval or tenant access', () => {
    const row = reservation([
      pivot({ id: 'p-reverted', state: 'returned', backtrackable: false }),
      pivot({ id: 'p-foreign', state: 'lent', backtrackable: true, approvable: false }),
    ]);

    expect(getBacktrackAction(row)).toBeNull();
  });
});

describe('matchesStatusFilter', () => {
  const pending = reservation([pivot({ state: 'created' })]);
  const lent = reservation([pivot({ state: 'lent' })]);
  const lateLent = reservation([pivot({ state: 'lent', end_time: '2026-07-01T10:00:00Z' })]);
  const returned = reservation([pivot({ state: 'returned' })]);

  it('counts a late item by its real state, not as a separate unresolved filter', () => {
    expect(matchesStatusFilter(lateLent, 'lent')).toBe(true);
    expect(matchesStatusFilter(lent, 'lent')).toBe(true);
    expect(matchesStatusFilter(pending, 'lent')).toBe(false);
  });

  it('hides terminal reservations from the active view', () => {
    expect(matchesStatusFilter(pending, 'active')).toBe(true);
    expect(matchesStatusFilter(lateLent, 'active')).toBe(true);
    expect(matchesStatusFilter(returned, 'active')).toBe(false);

    expect(matchesStatusFilter(returned, 'all')).toBe(true);
  });

  it('matches a mixed reservation under every state it holds', () => {
    const mixed = reservation([pivot({ state: 'created' }), pivot({ state: 'lent' })]);

    expect(matchesStatusFilter(mixed, 'created')).toBe(true);
    expect(matchesStatusFilter(mixed, 'lent')).toBe(true);
    expect(matchesStatusFilter(mixed, 'returned')).toBe(false);
  });
});

describe('computeReservationStats', () => {
  it('counts unresolved items inside the awaiting and lent buckets', () => {
    const rows = [
      reservation([pivot({ state: 'created', end_time: '2026-07-01T10:00:00Z' })]),
      reservation([pivot({ state: 'lent', end_time: '2026-07-01T10:00:00Z' })]),
      reservation([pivot({ state: 'created' })]),
      reservation([pivot({ state: 'returned' })]),
    ];

    const stats = computeReservationStats(rows, {}, NOW);

    expect(stats.awaiting).toBe(2);
    expect(stats.awaitingUnresolved).toBe(1);
    expect(stats.lent).toBe(1);
    expect(stats.lentUnresolved).toBe(1);
    expect(stats.returnedLast30Days).toBe(1);
  });

  it('counts a mixed reservation in every tile it belongs to, so each tile matches its filter', () => {
    // The row shows up when you click either tile, so both tiles have to count it — the tiles are
    // per-state counts of rows, not a partition of them.
    const rows = [
      reservation([pivot({ state: 'created' }), pivot({ state: 'lent', quantity: 3 })]),
    ];

    const stats = computeReservationStats(rows, {}, NOW);

    expect(stats.awaiting).toBe(1);
    expect(stats.lent).toBe(1);
    expect(stats.lentQuantity).toBe(3);
  });
});

describe('selection and rejection', () => {
  it('only allows selecting rows with something to act on', () => {
    expect(isReservationSelectable(reservation([pivot({ state: 'created' })]))).toBe(true);
    expect(isReservationSelectable(reservation([pivot({ state: 'returned' })]))).toBe(false);
    expect(
      isReservationSelectable(reservation([pivot({ state: 'created', approvable: false })])),
    ).toBe(false);
  });

  it('narrows a reject to pending pivots, since that is the only legal transition', () => {
    const row = reservation([
      pivot({ id: 'p-created', state: 'created' }),
      pivot({ id: 'p-lent', state: 'lent' }),
      pivot({ id: 'p-reserved', state: 'reserved' }),
    ]);

    expect(getRejectablePivotIds(row)).toEqual(['p-created']);
  });
});
