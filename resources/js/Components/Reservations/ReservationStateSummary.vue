<template>
  <span v-if="states.length === 0" class="text-muted-foreground">—</span>

  <!-- One state: nothing to summarise, so show the item tag itself. -->
  <ReservationResourceStateTag
    v-else-if="states.length === 1"
    :state="states[0].state"
    :unresolved
  />

  <Popover v-else>
    <PopoverTrigger as-child>
      <button
        type="button"
        :class="[
          'inline-flex w-fit items-center gap-1.5 rounded-sm border border-border u-tag px-2 py-1',
          'text-2xs leading-none font-semibold text-foreground transition-colors hover:bg-accent',
          'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
          'pointer-coarse:min-h-11 pointer-coarse:px-3',
        ]"
        data-slot="reservation-mixed-state-trigger"
      >
        <span class="flex shrink-0 items-center gap-0.5">
          <span
            v-for="{ state } in states"
            :key="state"
            :class="['size-2 shrink-0', getStatusDotClass(state)]"
            data-slot="reservation-state-dot"
          />
        </span>
        <span>{{ $t('reservations.status_mixed') }}</span>
        <TriangleAlert
          v-if="unresolved"
          :title="$t('reservations.unresolved_help')"
          class="size-3.5 shrink-0 text-status-danger"
          aria-hidden="true"
        />
      </button>
    </PopoverTrigger>
    <PopoverContent
      align="start"
      class="w-auto min-w-52 p-3"
      data-slot="reservation-mixed-state-content"
    >
      <ul class="flex flex-col gap-1.5">
        <li
          v-for="{ state, count } in states"
          :key="state"
          class="flex items-center justify-between gap-4 text-sm"
        >
          <StatusText :status="reservationResourceStatuses[state]" />
          <span class="text-muted-foreground tabular-nums">{{ count }}</span>
        </li>
      </ul>
    </PopoverContent>
  </Popover>
</template>

<script setup lang="ts">
import { TriangleAlert } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { StatusText } from '@/Components/Patterns';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { reservationResourceStatuses } from '@/Constants/statusIcons';
import type { ReservationStateCount } from '@/Utils/ReservationStatus';
import { getStatusDotClass } from '@/Utils/ReservationStatus';

import ReservationResourceStateTag from './ReservationResourceStateTag.vue';

/**
 * A reservation's overall state. Its items can sit in several states at once, so more than one
 * collapses into a tap-friendly "mixed" badge whose dots and popover breakdown show each state
 * and how many items sit in it — working identically on touch devices and desktop.
 */
defineProps<{
  states: ReservationStateCount[];
  /** Any of the items is past its reserved window and still open. */
  unresolved?: boolean;
}>();
</script>
