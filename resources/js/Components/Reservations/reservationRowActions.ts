import { Ban, Check, CheckCheck, PackageCheck, PackageX, Undo2, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import {
  getActionablePivotIds,
  getBacktrackAction,
  getCancellablePivotIds,
  getLendablePivotIds,
  getPrimaryAction,
  getPrimaryActionLabelKey,
  getUncollectedPivotIds,
  type DashboardReservation,
  type ReservationStepDecision,
} from '@/Utils/ReservationStatus';

const DECISION_ICONS: Record<ReservationStepDecision, AdminRecordAction['icon']> = {
  approved: Check,
  rejected: X,
  not_collected: PackageX,
};

export function reservationRowActions(
  reservation: DashboardReservation,
  disabled = false,
  {
    includeOpen = true,
    includeResolve = false,
  }: { includeOpen?: boolean; includeResolve?: boolean } = {},
): AdminRecordAction[] {
  const primary = getPrimaryAction(reservation);
  const isClosing = primary?.kind === 'close';
  const canFastForward =
    includeResolve &&
    !isClosing &&
    getActionablePivotIds(reservation, ['created', 'reserved']).length > 0;

  return [
    ...(includeOpen
      ? [
          {
            key: 'open',
            label: $t('common.open'),
            role: 'open' as const,
            href: route('reservations.show', reservation.id),
            disabled,
          },
        ]
      : []),
    ...(primary
      ? [
          {
            key: primary.decision,
            label: $t(getPrimaryActionLabelKey(primary)),
            icon: DECISION_ICONS[primary.decision],
            primary: true,
            disabled,
          },
        ]
      : []),
    ...(getLendablePivotIds(reservation).length
      ? [
          {
            key: 'lent',
            label: $t('reservations.actions.mark_lent'),
            icon: PackageCheck,
            primary: !primary,
            menuOnly: Boolean(primary),
            disabled,
          },
        ]
      : []),
    ...(isClosing &&
    primary.decision === 'rejected' &&
    getUncollectedPivotIds(reservation).length > 0
      ? [
          {
            key: 'not_collected',
            label: $t('reservations.actions.not_collected'),
            icon: PackageX,
            menuOnly: true,
            disabled,
          },
        ]
      : []),
    ...(isClosing
      ? [
          {
            key: 'resolved',
            label: $t('reservations.actions.mark_returned'),
            icon: CheckCheck,
            menuOnly: true,
            disabled,
          },
        ]
      : []),
    ...(canFastForward
      ? [
          {
            key: 'resolved',
            label: $t('reservations.actions.resolve'),
            icon: CheckCheck,
            menuOnly: true,
            disabled,
          },
        ]
      : []),
    ...(getBacktrackAction(reservation)
      ? [
          {
            key: 'backtracked',
            label: $t('reservations.actions.backtrack'),
            icon: Undo2,
            menuOnly: true,
            disabled,
          },
        ]
      : []),
    ...(primary?.kind === 'approve'
      ? [
          {
            key: 'rejected',
            label: $t('reservations.actions.reject'),
            icon: X,
            destructive: true,
            menuOnly: true,
            disabled,
          },
        ]
      : []),
    ...(getCancellablePivotIds(reservation).length
      ? [
          {
            key: 'cancelled',
            label: $t('reservations.actions.cancel_reservation'),
            icon: Ban,
            destructive: true,
            menuOnly: true,
            disabled,
          },
        ]
      : []),
  ];
}
