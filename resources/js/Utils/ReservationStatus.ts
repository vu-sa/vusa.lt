/**
 * Status derivation for reservations and their resources.
 *
 * Approval permission lives on the `reservation_resource` pivot, not the reservation: one
 * reservation may hold resources from several tenants, and an administrator may only act on the
 * items whose resource belongs to a tenant they manage. Every function here therefore works on
 * pivots, and callers opt in to the `approvable` subset when they render an administrator's view.
 *
 * The backend state chain is `created → reserved → lent → returned`, plus `created → rejected`
 * and `created|reserved → cancelled`. "Unresolved" is not a state — it is any active pivot
 * (`created`, `reserved`, or `lent`) whose reserved time window has already passed.
 */

export type ReservationResourceState =
  | 'created'
  | 'reserved'
  | 'lent'
  | 'returned'
  | 'rejected'
  | 'cancelled';

/** A status you can filter or colour by — always a real stored state, never a derived one. */
export type ReservationRowStatus = ReservationResourceState;

/** One of the states a reservation's items are in, and how many of them are in it. */
export interface ReservationStateCount {
  state: ReservationResourceState;
  count: number;
}

/** KPI counts, derived on the client by computeReservationStats(). Counts reservations, not items. */
export interface ReservationStats {
  awaiting: number;
  awaitingDueSoon: number;
  awaitingUnresolved: number;
  lent: number;
  lentQuantity: number;
  lentUnresolved: number;
  returnedLast30Days: number;
  maxDaysLate: number;
}

/** The states an administrator can still advance. Ordered by which action takes priority. */
export const ACTIONABLE_STATES: ReservationResourceState[] = ['created', 'reserved', 'lent'];

/** Reverse actions start with the latest lifecycle step represented in a mixed reservation. */
export const BACKTRACKABLE_STATES: ReservationResourceState[] = ['returned', 'lent', 'reserved'];

/**
 * The status dropdown offers these on top of the concrete states. `active` is the default: a
 * manager opening the page wants the work, not a wall of reservations that closed two years ago.
 */
export type StatusFilter = ReservationRowStatus | 'all' | 'active';

export interface ReservationPivot {
  id: number | string;
  start_time: string | null;
  end_time: string | null;
  returned_at: string | null;
  /** Fallback for returned_at, which is only stamped on items returned since that was added. */
  updated_at: string;
  quantity: number;
  state: ReservationResourceState;
  state_properties?: { tagType: string; description: string };
  /** The current user manages this resource's tenant, so may approve/reject/hand over/return it. */
  approvable: boolean;
  /** The latest approval for this item is active and may be moved back one lifecycle step. */
  backtrackable: boolean;
  /** The current user is on the reservation and the item can still be called off. */
  cancellable: boolean;
  /** The current user is on the reservation, does not manage the item, and may mark it as collected. */
  lendable?: boolean;
}

interface ReservationAvailabilityPeriod {
  key: number;
  quantity: number;
  state: ReservationResourceState;
  start_time: number | null;
  end_time: number | null;
}

/** The viewer may only see the period and quantity of another reservation. */
export type ReservationAvailabilityRow =
  | (ReservationAvailabilityPeriod & { id: string; name: string })
  | (ReservationAvailabilityPeriod & { id: null; name: null });

export interface ReservationResource {
  id: string;
  name: string;
  image_url?: string | null;
  /** The photo at full size, for the lightbox. */
  photo_url?: string | null;
  tenant: { id: string | number; shortname: string } | null;
  pivot: ReservationPivot;
}

export interface ReservationParticipant {
  id: string;
  name: string;
  email?: string | null;
  profile_photo_path: string | null;
}

export interface DashboardReservation {
  id: string;
  name: string;
  description: string | null;
  start_time: string;
  end_time: string;
  created_at: string;
  users: ReservationParticipant[];
  resources: ReservationResource[];
}

export interface ScopeOptions {
  /** Restrict to the pivots the current user administers. */
  approvableOnly?: boolean;
}

/**
 * The unresolved checks take only the fields they read, so they also accept the generated
 * `App.Entities.ReservationResource` pivot and both tables can share one definition of "unresolved".
 */
type ReturnCheckable = Pick<ReservationPivot, 'state' | 'end_time'>;
type PickupCheckable = Pick<ReservationPivot, 'state' | 'start_time'>;

/**
 * An active pivot (`created`, `reserved`, or `lent`) whose reserved end time has passed.
 * The reservation is still open in the system even though its window is over.
 */
export function isPivotUnresolved(pivot: ReturnCheckable, now: Date = new Date()): boolean {
  // An item without an end time has no deadline to miss, as on the server.
  if (!['created', 'reserved', 'lent'].includes(pivot.state) || pivot.end_time === null) {
    return false;
  }

  return new Date(pivot.end_time) < now;
}

/** A reserved item that was never picked up by its start time. */
export function isPivotPickupOverdue(pivot: PickupCheckable, now: Date = new Date()): boolean {
  return (
    pivot.state === 'reserved' && pivot.start_time !== null && new Date(pivot.start_time) < now
  );
}

export function daysUnresolved(pivot: ReturnCheckable, now: Date = new Date()): number {
  if (!isPivotUnresolved(pivot, now) || pivot.end_time === null) {
    return 0;
  }

  const elapsedMs = now.getTime() - new Date(pivot.end_time).getTime();

  return Math.floor(elapsedMs / (1000 * 60 * 60 * 24));
}

function scopedPivots(
  reservation: DashboardReservation,
  options: ScopeOptions = {},
): ReservationPivot[] {
  return reservation.resources
    .map((resource) => resource.pivot)
    .filter((pivot) => !options.approvableOnly || pivot.approvable);
}

/** Every state, in the order items move through them. Orders the badge's breakdown. */
const STATE_CHAIN: ReservationResourceState[] = [
  'created',
  'reserved',
  'lent',
  'returned',
  'rejected',
  'cancelled',
];

/**
 * Every state a reservation's items are in, with how many items sit in each.
 *
 * A reservation is a bundle: one item can be out on loan while another still waits for approval.
 * Collapsing that to a single status hid half the work, so the row reports all of it and the UI
 * marks a reservation with more than one state as mixed.
 *
 * Empty when the scope leaves no pivots at all (an administrator looking at a reservation made up
 * entirely of foreign items).
 *
 * "Unresolved" is intentionally not one of these — it is a lateness indicator, not a state.
 */
export function getReservationStates(
  reservation: DashboardReservation,
  options: ScopeOptions = {},
): ReservationStateCount[] {
  return summarizeStates(scopedPivots(reservation, options).map((pivot) => pivot.state));
}

/**
 * The same breakdown from a bare list of item states, for callers holding an
 * `App.Entities.Reservation` rather than the dashboard's payload shape.
 */
export function summarizeStates(states: ReservationResourceState[]): ReservationStateCount[] {
  return STATE_CHAIN.map((state) => ({
    state,
    count: states.filter((present) => present === state).length,
  })).filter(({ count }) => count > 0);
}

/** Whether any of the reservation's items in scope are in this state. */
function hasState(
  reservation: DashboardReservation,
  state: ReservationResourceState,
  options: ScopeOptions = {},
): boolean {
  return scopedPivots(reservation, options).some((pivot) => pivot.state === state);
}

/** Whether any scoped pivot is past its reserved window. */
export function isReservationUnresolved(
  reservation: DashboardReservation,
  options: ScopeOptions = {},
  now: Date = new Date(),
): boolean {
  return scopedPivots(reservation, options).some((pivot) => isPivotUnresolved(pivot, now));
}

/** The largest lateness across a row's items, for the "N days late" sub-line. */
export function reservationDaysUnresolved(
  reservation: DashboardReservation,
  options: ScopeOptions = {},
  now: Date = new Date(),
): number {
  return scopedPivots(reservation, options).reduce(
    (worst, pivot) => Math.max(worst, daysUnresolved(pivot, now)),
    0,
  );
}

/** What a step's button does: approving advances an item one stage, the other two close what never happened. */
export type ReservationStepDecision = 'approved' | 'rejected' | 'not_collected';

export interface ReservationPrimaryAction {
  kind: ReservationStepKind;
  decision: ReservationStepDecision;
  state: ReservationResourceState;
  pivotIds: string[];
}

/**
 * The action the row's primary button performs, and the pivots it will submit.
 *
 * A reservation can hold items in several states at once — the badge reports them all, and the
 * button acts on the earliest stage still open, submitting only the items actually in it. Once the
 * reserved time has passed, approving or handing over would record something that never happened.
 */
export function getPrimaryAction(
  reservation: DashboardReservation,
  now: Date = new Date(),
): ReservationPrimaryAction | null {
  const step = getNextStep(reservation, { approvableOnly: true }, now);

  if (step === null) {
    return null;
  }

  const expiredDecision = step.state === 'created' ? 'rejected' : 'not_collected';

  return {
    kind: step.kind,
    decision: step.kind === 'close' ? expiredDecision : 'approved',
    state: step.state,
    pivotIds: step.resources
      .filter(({ pivot }) => pivot.state === step.state)
      .map(({ pivot }) => String(pivot.id)),
  };
}

/** Approved items the administrator can record as never collected. */
export function getUncollectedPivotIds(
  reservation: DashboardReservation,
  now: Date = new Date(),
): string[] {
  return scopedPivots(reservation, { approvableOnly: true })
    .filter((pivot) => pivot.state === 'reserved' && isPivotUnresolved(pivot, now))
    .map((pivot) => String(pivot.id));
}

/** The most advanced reversible row action, limited to pivots the server marked eligible. */
export function getBacktrackAction(
  reservation: DashboardReservation,
): { state: ReservationResourceState; pivotIds: string[] } | null {
  const pivots = scopedPivots(reservation, { approvableOnly: true });
  const state = BACKTRACKABLE_STATES.find((candidate) =>
    pivots.some((pivot) => pivot.backtrackable && pivot.state === candidate),
  );

  if (state === undefined) {
    return null;
  }

  return {
    state,
    pivotIds: pivots
      .filter((pivot) => pivot.backtrackable && pivot.state === state)
      .map((pivot) => String(pivot.id)),
  };
}

/** Pivot IDs in the given states that the current user may act on. Used by row and bulk actions. */
export function getActionablePivotIds(
  reservation: DashboardReservation,
  states: ReservationResourceState[] = ACTIONABLE_STATES,
): string[] {
  return scopedPivots(reservation, { approvableOnly: true })
    .filter((pivot) => states.includes(pivot.state))
    .map((pivot) => String(pivot.id));
}

/** Pivot IDs the owner may still call off. */
export function getCancellablePivotIds(reservation: DashboardReservation): string[] {
  return reservation.resources
    .map((resource) => resource.pivot)
    .filter((pivot) => pivot.cancellable)
    .map((pivot) => String(pivot.id));
}

/** Approved items the viewer collected and may mark as lent themselves; once the time is over, only a manager closes them. */
export function getLendablePivotIds(
  reservation: DashboardReservation,
  now: Date = new Date(),
): string[] {
  return reservation.resources
    .map((resource) => resource.pivot)
    .filter(
      (pivot) => pivot.lendable && pivot.state === 'reserved' && !isPivotUnresolved(pivot, now),
    )
    .map((pivot) => String(pivot.id));
}

/** Rows with nothing to act on cannot be selected for a bulk action. */
export function isReservationSelectable(reservation: DashboardReservation): boolean {
  return getActionablePivotIds(reservation).length > 0;
}

/**
 * Rejection is only a legal transition out of `created`, so a bulk reject must narrow the
 * selection rather than submit everything and let the server drop the rest.
 */
export function getRejectablePivotIds(reservation: DashboardReservation): string[] {
  return getActionablePivotIds(reservation, ['created']);
}

/** A reservation still has open business in this scope: any of its items is yet to be finished. */
export function isReservationActive(
  reservation: DashboardReservation,
  options: ScopeOptions = {},
): boolean {
  return scopedPivots(reservation, options).some((pivot) =>
    ACTIONABLE_STATES.includes(pivot.state),
  );
}

/**
 * Does a reservation pass the status dropdown / KPI filter?
 *
 * Membership, not equality: a reservation holding one item awaiting approval and another already
 * out on loan is genuinely doing both, so it shows up under either filter.
 */
export function matchesStatusFilter(
  reservation: DashboardReservation,
  filter: StatusFilter,
  options: ScopeOptions = {},
): boolean {
  if (filter === 'all') {
    return true;
  }
  if (filter === 'active') {
    return isReservationActive(reservation, options);
  }

  return hasState(reservation, filter, options);
}

/** Translation key for the verb on a primary action's button and its confirmation. */
export function getPrimaryActionLabelKey({
  kind,
  decision,
}: Pick<ReservationPrimaryAction, 'kind' | 'decision'>): string {
  switch (kind) {
    case 'handOver':
      return 'reservations.actions.hand_over';
    case 'takeBack':
      return 'reservations.actions.mark_returned';
    case 'close':
      return decision === 'rejected'
        ? 'reservations.actions.reject'
        : 'reservations.actions.not_collected';
    default:
      return 'reservations.actions.approve';
  }
}

export type ReservationStepKind = 'approve' | 'handOver' | 'takeBack' | 'close';

export interface ReservationStep {
  kind: ReservationStepKind;
  /** The state its items are in; `close` covers requests nobody approved and approvals nobody collected. */
  state: ReservationResourceState;
  /** When the step is due: the pickup, the return, or for `close` the end of the reserved time. */
  at: string;
  /** Past due. Only a lent item can be late to return; a pickup can only be missed. */
  overdue: boolean;
  resources: ReservationResource[];
}

function stepKindOf(pivot: ReservationPivot, now: Date): ReservationStepKind | null {
  if (pivot.state === 'lent') {
    return 'takeBack';
  }
  if (pivot.state !== 'created' && pivot.state !== 'reserved') {
    return null;
  }
  if (isPivotUnresolved(pivot, now)) {
    return 'close';
  }

  return pivot.state === 'created' ? 'approve' : 'handOver';
}

/** An administrator's order: the earliest open stage first, so approvals never block a hand-over. */
const MANAGED_STEP_PRIORITY: ReservationStepKind[] = ['approve', 'handOver', 'takeBack', 'close'];
/** The requester's order: what they already hold, then what they can collect. */
const OWN_STEP_PRIORITY: ReservationStepKind[] = ['takeBack', 'handOver', 'approve', 'close'];

/**
 * The one thing a reservation waits for next, dated by the items it concerns rather than by the
 * reservation, because an item may have a period of its own.
 */
export function getNextStep(
  reservation: DashboardReservation,
  options: ScopeOptions = {},
  now: Date = new Date(),
): ReservationStep | null {
  const inScope = reservation.resources.filter(
    (resource) => !options.approvableOnly || resource.pivot.approvable,
  );
  const priority = options.approvableOnly ? MANAGED_STEP_PRIORITY : OWN_STEP_PRIORITY;
  const kind = priority.find((candidate) =>
    inScope.some((resource) => stepKindOf(resource.pivot, now) === candidate),
  );

  if (kind === undefined) {
    return null;
  }

  const resources = inScope.filter((resource) => stepKindOf(resource.pivot, now) === kind);
  const dates = resources
    .map(({ pivot }) =>
      kind === 'approve' || kind === 'handOver'
        ? (pivot.start_time ?? reservation.start_time)
        : (pivot.end_time ?? reservation.end_time),
    )
    .sort((a, b) => new Date(a).getTime() - new Date(b).getTime());
  const at = kind === 'close' ? dates.at(-1)! : dates[0]!;

  return {
    kind,
    state: resources.some(({ pivot }) => pivot.state === 'created')
      ? 'created'
      : resources[0]!.pivot.state,
    at,
    overdue: new Date(at) < now,
    resources,
  };
}

export type ReservationGroupKey =
  | 'late'
  | 'approve'
  | 'handOver'
  | 'takeBack'
  | 'not_approved'
  | 'not_collected'
  | 'done';

/** What the reader needs first on top; finished items last. */
const GROUP_ORDER: ReservationGroupKey[] = [
  'late',
  'approve',
  'handOver',
  'takeBack',
  'not_approved',
  'not_collected',
  'done',
];

/** Items waiting for the same thing. */
export interface ReservationStepGroup<T extends ReservationResource = ReservationResource> {
  key: ReservationGroupKey;
  /** `null` once nothing more will happen to the items. */
  kind: ReservationStepKind | null;
  /** The pickup, the return or the end of the time; `null` when the items disagree and each shows its own. */
  at: string | null;
  overdue: boolean;
  resources: T[];
}

function groupKeyOf(pivot: ReservationPivot, now: Date): ReservationGroupKey {
  const kind = stepKindOf(pivot, now);

  if (kind === null) {
    return 'done';
  }
  if (kind === 'close') {
    return pivot.state === 'created' ? 'not_approved' : 'not_collected';
  }

  return kind === 'takeBack' && isPivotUnresolved(pivot, now) ? 'late' : kind;
}

export function groupByStep<T extends ReservationResource>(
  resources: T[],
  period: { start_time: string; end_time: string },
  now: Date = new Date(),
): ReservationStepGroup<T>[] {
  return GROUP_ORDER.flatMap((key) => {
    const items = resources.filter(({ pivot }) => groupKeyOf(pivot, now) === key);

    if (items.length === 0) {
      return [];
    }

    const kind = stepKindOf(items[0]!.pivot, now);
    const shared = kind === 'approve' || kind === 'handOver' ? 'start_time' : 'end_time';
    const dates = new Set(
      items.map(({ pivot }) => new Date(pivot[shared] ?? period[shared]).getTime()),
    );
    // An item with its own period prints it, so the heading may still speak for the rest.
    const parent = new Date(period[shared]).getTime();
    const time = dates.size === 1 ? [...dates][0]! : dates.has(parent) ? parent : null;
    const at = kind === null || time === null ? null : new Date(time).toISOString();

    return [{ key, kind, at, overdue: at !== null && new Date(at) < now, resources: items }];
  });
}

/**
 * The dot colour that stands for each status across the page — mapped to the shared admin status
 * tokens so light and dark themes stay consistent with StatusBadge and StatusText.
 */
const STATUS_DOT_CLASSES: Record<ReservationRowStatus, string> = {
  created: 'bg-status-info',
  reserved: 'bg-status-success',
  lent: 'bg-status-progress',
  returned: 'bg-status-neutral',
  rejected: 'bg-status-danger',
  cancelled: 'bg-status-neutral',
};

export function getStatusDotClass(status: ReservationRowStatus): string {
  return STATUS_DOT_CLASSES[status];
}

const DAY_MS = 24 * 60 * 60 * 1000;
const RETURNED_WINDOW_DAYS = 30;
const DUE_SOON_HOURS = 48;

/**
 * KPI counts over the reservations the table is showing.
 *
 * Deliberately counts *reservations*, not the resource rows underneath them: the tiles filter the
 * table, so "Lent 5" has to mean "5 rows appear when you click this". Item counts still appear in
 * the captions, where they inform rather than mislead.
 *
 * Counted by membership, matching matchesStatusFilter(): a reservation with an item awaiting
 * approval and another already out counts in both tiles, because clicking either one shows it.
 * The tiles therefore need not sum to the number of rows.
 *
 * It runs client-side, over the already search- and tenant-filtered list, so the numbers track
 * whatever the user has narrowed the table down to.
 */
export function computeReservationStats(
  reservations: DashboardReservation[],
  options: ScopeOptions = {},
  now: Date = new Date(),
): ReservationStats {
  const awaiting = reservations.filter((reservation) => hasState(reservation, 'created', options));
  const lent = reservations.filter((reservation) => hasState(reservation, 'lent', options));

  const dueSoonCutoff = new Date(now.getTime() + DUE_SOON_HOURS * 60 * 60 * 1000);
  const returnedCutoff = new Date(now.getTime() - RETURNED_WINDOW_DAYS * DAY_MS);

  const returnedRecently = reservations.filter((reservation) =>
    scopedPivots(reservation, options).some((pivot) => {
      if (pivot.state !== 'returned') {
        return false;
      }

      const at = new Date(pivot.returned_at ?? pivot.updated_at);

      return at >= returnedCutoff;
    }),
  );

  const lentQuantity = lent.reduce(
    (total, reservation) =>
      total +
      scopedPivots(reservation, options)
        .filter((pivot) => pivot.state === 'lent')
        .reduce((sum, pivot) => sum + (pivot.quantity ?? 1), 0),
    0,
  );

  return {
    awaiting: awaiting.length,
    awaitingDueSoon: awaiting.filter((reservation) => {
      const start = new Date(reservation.start_time);

      return start >= now && start <= dueSoonCutoff;
    }).length,
    awaitingUnresolved: awaiting.filter((reservation) =>
      isReservationUnresolved(reservation, options, now),
    ).length,
    lent: lent.length,
    lentQuantity,
    lentUnresolved: lent.filter((reservation) => isReservationUnresolved(reservation, options, now))
      .length,
    returnedLast30Days: returnedRecently.length,
    maxDaysLate: reservations.reduce(
      (worst, reservation) => Math.max(worst, reservationDaysUnresolved(reservation, options, now)),
      0,
    ),
  };
}
