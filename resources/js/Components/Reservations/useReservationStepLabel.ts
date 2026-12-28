import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { formatDate, formatDateWith, formatNearDate, formatTime } from '@/Utils/dateTime';
import type { ReservationResourceState, ReservationStepKind } from '@/Utils/ReservationStatus';

export const SOON_MS = 48 * 60 * 60 * 1000;
const HALF_YEAR_MS = 182 * 24 * 60 * 60 * 1000;

/** The dates and captions of a reservation's steps, worded the same on the overview and on the record. */
export function useReservationStepLabel() {
  const page = usePage();
  const locale = computed(() => (page.props as { app?: { locale?: string } }).app?.locale ?? 'lt');

  /** The year is only worth its width when the month alone could be misread. */
  function shortDate(value: string): string {
    const isFar = Math.abs(new Date(value).getTime() - Date.now()) > HALF_YEAR_MS;

    return isFar
      ? formatDate(value, { format: 'iso', locale: locale.value })
      : formatDateWith(value, { month: 'long', day: 'numeric' }, { locale: locale.value });
  }

  function moment(value: string): string {
    const near = formatNearDate(value, {
      granularity: 'day',
      thresholdDays: 1,
      locale: locale.value,
    });
    const isNear = Math.abs(new Date(value).getTime() - Date.now()) < SOON_MS && !/\d/.test(near);
    const day = isNear ? near.charAt(0).toUpperCase() + near.slice(1) : shortDate(value);

    return `${day}, ${formatTime(value, { locale: locale.value })}`;
  }

  /** `mine` speaks to the person who made the reservation. */
  function caption(
    step: {
      kind: ReservationStepKind;
      state: ReservationResourceState;
      at: string;
      overdue: boolean;
    },
    mine: boolean,
  ): string {
    const key = () => {
      switch (step.kind) {
        case 'approve':
          return mine ? 'mine_approve' : 'pickup';
        case 'handOver':
          if (step.overdue) {
            return mine ? 'mine_pickup_missed' : 'pickup_missed';
          }
          return mine ? 'mine_pickup' : 'pickup';
        case 'takeBack':
          if (step.overdue) {
            return mine ? 'mine_return_was_due' : 'return_was_due';
          }
          return mine ? 'mine_return' : 'return';
        default:
          return step.state === 'reserved' ? 'not_collected' : 'not_approved';
      }
    };

    return $t(`reservations.overview.step.${key()}`, { date: shortDate(step.at) });
  }

  return { shortDate, moment, caption };
}
