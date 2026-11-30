import { trans as $t } from 'laravel-vue-i18n';
import { ArrowUpRight, Ban, Check, CheckCheck, Undo2, X } from '@lucide/vue';

import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import {
  getActionablePivotIds,
  getBacktrackAction,
  getCancellablePivotIds,
  getPrimaryAction,
  getPrimaryActionLabelKey,
  type DashboardReservation,
} from '@/Utils/ReservationStatus';

export function reservationRowActions(
  reservation: DashboardReservation,
  disabled = false,
  { includeOpen = true, includeResolve = false }: { includeOpen?: boolean; includeResolve?: boolean } = {},
): AdminRecordAction[] {
  const primary = getPrimaryAction(reservation);
  const canFastForward = includeResolve
    && getActionablePivotIds(reservation, ['created', 'reserved']).length > 0;

  return [
    ...(includeOpen ? [{ key: 'open', label: $t('Atidaryti'), icon: ArrowUpRight, role: 'open' as const, href: route('reservations.show', reservation.id), disabled }] : []),
    ...(primary ? [{ key: 'approved', label: $t(getPrimaryActionLabelKey(primary.state)), icon: Check, primary: true, disabled }] : []),
    ...(canFastForward ? [{ key: 'resolved', label: $t('reservations.actions.resolve'), icon: CheckCheck, menuOnly: true, disabled }] : []),
    ...(getBacktrackAction(reservation) ? [{ key: 'backtracked', label: $t('reservations.actions.backtrack'), icon: Undo2, menuOnly: true, disabled }] : []),
    ...(primary?.state === 'created' ? [{ key: 'rejected', label: $t('reservations.actions.reject'), icon: X, destructive: true, menuOnly: true, disabled }] : []),
    ...(getCancellablePivotIds(reservation).length ? [{ key: 'cancelled', label: $t('reservations.actions.cancel_reservation'), icon: Ban, destructive: true, menuOnly: true, disabled }] : []),
  ];
}
