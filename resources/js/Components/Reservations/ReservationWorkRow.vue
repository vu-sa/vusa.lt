<template>
  <CollectionRow :actions :class="ROW_PADDING_CLASS" data-slot="reservation-work-row" @select="emit('select', $event)">
    <div class="flex flex-col gap-1 sm:flex-row sm:gap-5">
      <p v-if="step" class="flex shrink-0 flex-wrap items-baseline gap-x-1.5 sm:block sm:w-48 sm:pt-px" data-slot="reservation-step">
        <span :class="['text-sm font-semibold tabular-nums sm:block', toneClass]">{{ dateLabel }}</span>
        <span class="text-xs text-muted-foreground sm:block">{{ dateCaption }}</span>
      </p>

      <div class="min-w-0 flex-1">
        <Link
          :href="route('reservations.show', reservation.id)"
          prefetch
          :class="[ROW_TITLE_CLASS, 'block break-words hover:text-brand focus-visible:outline-2 focus-visible:outline-ring']"
        >
          {{ itemsLabel }}
        </Link>
        <p :class="[ROW_SUB_CLASS, 'mt-0.5 break-words']">
          {{ subline }}
        </p>
      </div>
    </div>
  </CollectionRow>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import { ROW_PADDING_CLASS, ROW_SUB_CLASS, ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { formatDate, formatDateWith, formatNearDate, formatTime } from '@/Utils/dateTime';
import { daysUnresolved, getNextStep, type DashboardReservation } from '@/Utils/ReservationStatus';

const SHOWN_ITEMS = 3;
const SOON_MS = 48 * 60 * 60 * 1000;
const HALF_YEAR_MS = 182 * 24 * 60 * 60 * 1000;

const props = withDefaults(defineProps<{
  reservation: DashboardReservation;
  actions?: AdminRecordAction[];
  /** `mine` speaks to the person who made the reservation; `managed` to whoever hands the items over. */
  perspective?: 'managed' | 'mine';
}>(), {
  actions: () => [],
  perspective: 'managed',
});

const emit = defineEmits<{ select: [key: string] }>();

const page = usePage();
const locale = computed(() => (page.props as { app?: { locale?: string } }).app?.locale ?? 'lt');

const mine = computed(() => props.perspective === 'mine');
const step = computed(() => getNextStep(props.reservation, { approvableOnly: !mine.value }));
const isLate = computed(() => step.value?.kind === 'takeBack' && step.value.overdue);

/** The year is only worth its width when the month alone could be misread. */
function shortDate(value: string): string {
  const isFar = Math.abs(new Date(value).getTime() - Date.now()) > HALF_YEAR_MS;

  return isFar
    ? formatDate(value, { format: 'iso', locale: locale.value })
    : formatDateWith(value, { month: 'long', day: 'numeric' }, { locale: locale.value });
}

function moment(value: string): string {
  const near = formatNearDate(value, { granularity: 'day', thresholdDays: 1, locale: locale.value });
  const isNear = Math.abs(new Date(value).getTime() - Date.now()) < SOON_MS && !/\d/.test(near);
  const day = isNear ? near.charAt(0).toUpperCase() + near.slice(1) : shortDate(value);

  return `${day}, ${formatTime(value, { locale: locale.value })}`;
}

const dateLabel = computed(() => {
  if (!step.value) {
    return '';
  }
  if (isLate.value) {
    const days = Math.max(...step.value.resources.map(({ pivot }) => daysUnresolved(pivot)));

    return $tChoice('reservations.overview.step.late', days, { count: String(days) });
  }

  return step.value.kind === 'close' ? shortDate(step.value.at) : moment(step.value.at);
});

const captionKey = computed(() => {
  const own = mine.value;

  switch (step.value?.kind) {
    case 'approve':
      return own ? 'mine_approve' : 'pickup';
    case 'handOver':
      if (step.value.overdue) {
        return own ? 'mine_pickup_missed' : 'pickup_missed';
      }
      return own ? 'mine_pickup' : 'pickup';
    case 'takeBack':
      if (step.value.overdue) {
        return own ? 'mine_return_was_due' : 'return_was_due';
      }
      return own ? 'mine_return' : 'return';
    default:
      return step.value?.state === 'reserved' ? 'not_collected' : 'not_approved';
  }
});

const dateCaption = computed(() => {
  if (!step.value) {
    return '';
  }

  return $t(`reservations.overview.step.${captionKey.value}`, { date: shortDate(step.value.at) });
});

const toneClass = computed(() => {
  if (isLate.value) {
    return 'text-status-danger';
  }

  const waitsForPickup = step.value?.kind === 'approve' || step.value?.kind === 'handOver';

  return waitsForPickup && new Date(step.value!.at).getTime() - Date.now() <= SOON_MS
    ? 'text-status-attention'
    : 'text-foreground';
});

const itemsLabel = computed(() => {
  // The items the date is about lead; the rest of a mixed reservation follows them.
  const leading = step.value?.resources ?? [];
  const items = [...leading, ...(mine.value ? props.reservation.resources.filter(resource => !leading.includes(resource)) : [])];
  const names = items.slice(0, SHOWN_ITEMS)
    .map(({ name, pivot }) => (pivot.quantity > 1 ? `${name.trim()}\u00A0×${pivot.quantity}` : name.trim()))
    .join(', ');

  return items.length > SHOWN_ITEMS ? `${names}\u00A0+${items.length - SHOWN_ITEMS}` : names || props.reservation.name;
});

const subline = computed(() => {
  const { users, name, resources } = props.reservation;
  const count = step.value?.resources.length ?? 0;
  const requester = users[0] && (users.length > 1 ? `${users[0].name} +${users.length - 1}` : users[0].name);
  const part = count > 0 && count < resources.length
    ? $t('reservations.overview.step.part_of', { count: String(count), total: String(resources.length) })
    : null;

  return (mine.value ? [name, part] : [requester, name]).filter(Boolean).join(' · ');
});
</script>
