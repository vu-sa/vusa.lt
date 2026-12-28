import { computed, ref, watch } from 'vue';

import {
  getActionablePivotIds,
  getBacktrackAction,
  getCancellablePivotIds,
  getLendablePivotIds,
  getPrimaryAction,
  getPrimaryActionLabelKey,
  getRejectablePivotIds,
  getUncollectedPivotIds,
  type DashboardReservation,
  type ReservationResourceState,
} from '@/Utils/ReservationStatus';

import type { ReservationDecision } from './types';

export function decisionPivotIds(
  target: DashboardReservation,
  decision: ReservationDecision,
): string[] {
  switch (decision) {
    case 'approved': {
      const primary = getPrimaryAction(target);
      return primary?.decision === 'approved' ? primary.pivotIds : [];
    }
    case 'lent':
      return getLendablePivotIds(target);
    case 'rejected':
      return getRejectablePivotIds(target);
    case 'not_collected':
      return getUncollectedPivotIds(target);
    case 'resolved':
      return getActionablePivotIds(target);
    case 'backtracked':
      return getBacktrackAction(target)?.pivotIds ?? [];
    case 'cancelled':
      return getCancellablePivotIds(target);
  }
}

const decisions = [
  ['approved', 'reservations.actions.approve'],
  ['lent', 'reservations.actions.mark_lent'],
  ['rejected', 'reservations.actions.reject'],
  ['not_collected', 'reservations.actions.not_collected'],
  ['cancelled', 'reservations.actions.cancel_reservation'],
  ['resolved', 'reservations.actions.resolve'],
  ['backtracked', 'reservations.actions.backtrack'],
] as const;

export function useReservationResourceSelection(
  visibleTarget: () => DashboardReservation,
  filter: () => string | undefined,
) {
  const active = ref(false);
  const selected = ref(new Map<string, ReservationResourceState>());
  const eligible = computed(() => {
    const target = visibleTarget();
    const ids = new Set(decisions.flatMap(([decision]) => decisionPivotIds(target, decision)));
    // The primary and backtrack helpers only return one step on a mixed target.
    return new Map(
      target.resources
        .filter(({ pivot }) => ids.has(String(pivot.id)) || pivot.backtrackable)
        .map(({ pivot }) => [String(pivot.id), pivot.state] as const),
    );
  });
  const target = computed<DashboardReservation>(() => {
    const visible = visibleTarget();
    return {
      ...visible,
      resources: visible.resources.filter(
        ({ pivot }) =>
          selected.value.get(String(pivot.id)) === pivot.state &&
          eligible.value.has(String(pivot.id)),
      ),
    };
  });
  const choices = computed(() => {
    const count = target.value.resources.length;
    if (count === 0) return [];

    return decisions.flatMap(([decision, label]) => {
      if (decisionPivotIds(target.value, decision).length !== count) return [];
      const primary = decision === 'approved' ? getPrimaryAction(target.value) : null;
      return [{ decision, label: primary ? getPrimaryActionLabelKey(primary) : label }];
    });
  });

  function toggle(ids: string[]): void {
    const eligibleIds = ids.filter((id) => eligible.value.has(id));
    const next = new Map(selected.value);
    const deselect = eligibleIds.every((id) => next.has(id));
    for (const id of eligibleIds) {
      if (deselect) next.delete(id);
      else next.set(id, eligible.value.get(id)!);
    }
    selected.value = next;
  }

  function clear(): void {
    active.value = false;
    selected.value = new Map();
  }

  watch(filter, clear);
  watch(eligible, (states) => {
    const retained = [...selected.value].filter(([id, state]) => states.get(id) === state);
    if (retained.length !== selected.value.size) selected.value = new Map(retained);
  });

  return { active, selected, eligible, target, choices, toggle, clear };
}
