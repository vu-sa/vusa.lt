<template>
  <OverviewSection
    v-if="!(hideWhenEmpty && reservations.length === 0)"
    :title
    :icon
    :count="count || undefined"
    :empty="reservations.length === 0"
    :empty-text
    :href
    :href-label
  >
    <p v-if="description && reservations.length > 0" class="-mt-1 text-xs text-muted-foreground">
      {{ description }}
    </p>
    <CollectionRowList
      :items="reservations"
      :item-key="item => item.id"
      frame="panel"
      :row-hover="() => false"
      :data-slot="listSlot"
    >
      <template #default="{ item: reservation }">
        <div class="flex flex-col gap-2.5 px-3 py-3 sm:flex-row sm:items-center sm:gap-4 sm:px-4">
          <div class="min-w-0 flex-1 space-y-1">
            <Link
              :href="route('reservations.show', reservation.id)"
              prefetch
              :class="[ROW_TITLE_CLASS, 'block truncate hover:text-brand']"
            >
              {{ reservation.name }}
            </Link>

            <p class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-muted-foreground">
              <span v-if="reservation.users?.[0]" class="inline-flex min-w-0 items-center gap-1.5 font-medium text-foreground/85">
                <UserAvatar :user="reservation.users[0]" size="xxs" class="shrink-0" />
                <span class="truncate">{{ requesterSummary(reservation) }}</span>
              </span>
              <span v-if="reservation.users?.[0]" aria-hidden="true">·</span>
              <span class="truncate">{{ resourceSummary(reservation) }}</span>
            </p>

            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-xs">
              <span class="text-muted-foreground">
                {{ periodSummary(reservation) }}
              </span>

              <span
                v-if="isOverdue(reservation)"
                class="inline-flex items-center gap-1 font-medium text-status-danger tabular-nums"
                data-slot="queue-overdue-badge"
              >
                <TriangleAlert class="size-3.5 shrink-0" aria-hidden="true" />
                {{ overdueLabel(reservation) }}
              </span>
              <span
                v-else-if="isStartingSoon(reservation)"
                class="inline-flex items-center gap-1 font-medium text-status-attention"
              >
                <Clock class="size-3.5 shrink-0" aria-hidden="true" />
                {{ $t('reservations.overview.starting_soon') }}
              </span>

              <StatusText v-if="showStatus && primaryStatusOf(reservation)" :status="primaryStatusOf(reservation)!" />
            </div>
          </div>

          <ReservationRowActions
            :reservation
            :include-resolve
            class="shrink-0"
            @decide="(decision, target) => emit('decide', decision, target)"
          />
        </div>
      </template>
    </CollectionRowList>
  </OverviewSection>
</template>

<script setup lang="ts">
import { computed, type Component } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { Clock, TriangleAlert } from '@lucide/vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import { OverviewSection, StatusText } from '@/Components/Patterns';
import { reservationResourceStatuses, type StatusPresentation } from '@/Constants/statusIcons';
import { formatEventDateSpan } from '@/Utils/dateTime';
import {
  getPrimaryAction,
  getReservationStates,
  isReservationStartingSoon,
  isReservationUnresolved,
  reservationDaysUnresolved,
  type DashboardReservation,
} from '@/Utils/ReservationStatus';

import ReservationRowActions from './ReservationRowActions.vue';
import type { ReservationDecision } from './types';

withDefaults(defineProps<{
  title: string;
  description?: string;
  icon: Component;
  /** Everything in the queue; `reservations` holds only its first rows. */
  count: number;
  reservations: DashboardReservation[];
  emptyText?: string;
  /** Omit the section completely when empty instead of registering in OverviewStatusList. */
  hideWhenEmpty?: boolean;
  href?: string;
  hrefLabel?: string;
  listSlot?: string;
  includeResolve?: boolean;
  showStatus?: boolean;
}>(), {
  description: undefined,
  emptyText: undefined,
  href: undefined,
  hrefLabel: undefined,
  listSlot: 'reservation-queue',
});

const emit = defineEmits<{
  decide: [decision: ReservationDecision, reservation: DashboardReservation];
}>();

const page = usePage();
const locale = computed(() => (page.props as { app?: { locale?: string } }).app?.locale ?? 'lt');

function periodSummary(reservation: DashboardReservation): string {
  return formatEventDateSpan(reservation.start_time, reservation.end_time, { locale: locale.value }).primary;
}

function requesterSummary(reservation: DashboardReservation): string {
  const users = reservation.users ?? [];

  if (users.length === 0) {
    return '';
  }

  return users.length === 1 ? users[0]!.name : `${users[0]!.name} +${users.length - 1}`;
}

function resourceSummary(reservation: DashboardReservation): string {
  const managed = reservation.resources.filter(resource => resource.pivot.approvable);
  const items = managed.length > 0 ? managed : reservation.resources;
  const shown = items.slice(0, 2).map(resource =>
    resource.pivot.quantity > 1 ? `${resource.name} ×${resource.pivot.quantity}` : resource.name);

  return items.length > 2 ? `${shown.join(', ')} +${items.length - 2}` : shown.join(', ');
}

const isOverdue = (reservation: DashboardReservation) =>
  isReservationUnresolved(reservation, { approvableOnly: true });

const isStartingSoon = (reservation: DashboardReservation) =>
  isReservationStartingSoon(reservation);

function overdueLabel(reservation: DashboardReservation): string {
  const days = reservationDaysUnresolved(reservation, { approvableOnly: true });

  return days > 0
    ? $tChoice('reservations.unresolved_days', days, { count: String(days) })
    : $t('reservations.record.overdue_today');
}

function primaryStatusOf(reservation: DashboardReservation): StatusPresentation | null {
  const primary = getPrimaryAction(reservation);

  if (primary) {
    return reservationResourceStatuses[primary.state];
  }

  const states = getReservationStates(reservation, { approvableOnly: true });

  return states[0] ? reservationResourceStatuses[states[0].state] : null;
}
</script>
