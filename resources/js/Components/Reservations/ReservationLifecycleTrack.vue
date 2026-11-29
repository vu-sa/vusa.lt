<template>
  <div data-slot="reservation-lifecycle-track" :data-state="state">
    <!-- Terminal exceptions leave the 4-step chain; show the single outcome badge cleanly. -->
    <div v-if="isTerminal" class="flex flex-wrap items-center gap-2">
      <StatusBadge :status="currentStatus" />
      <span v-if="terminalNote" class="text-xs text-muted-foreground">
        „{{ terminalNote }}“
      </span>
    </div>

    <template v-else>
      <!-- Narrow phones: single badge plus step position so 4 labels never wrap awkwardly. -->
      <div class="flex items-center gap-2 sm:hidden" data-slot="lifecycle-compact">
        <StatusBadge :status="currentStatus" />
        <span class="text-xs text-muted-foreground tabular-nums">
          {{ $t('reservations.record.step_of', { current: String(activeIndex + 1), total: String(LIFECYCLE_STEPS.length) }) }}
        </span>
      </div>

      <!-- Tablet & desktop: calm 4-step hairline progress strip. -->
      <ol
        class="hidden flex-wrap items-center gap-y-1 text-xs sm:flex"
        :aria-label="$t('reservations.record.lifecycle_aria')"
        data-slot="lifecycle-steps"
      >
        <li
          v-for="(step, index) in LIFECYCLE_STEPS"
          :key="step"
          class="flex items-center"
          :aria-current="index === activeIndex ? 'step' : undefined"
          :data-step="step"
          :data-step-status="index < activeIndex ? 'done' : index === activeIndex ? 'current' : 'upcoming'"
        >
          <span
            v-if="index > 0"
            aria-hidden="true"
            :class="[
              'mx-2 h-px w-4 shrink-0',
              index <= activeIndex ? 'bg-foreground/40' : 'bg-border',
            ]"
          />
          <span
            v-if="index === activeIndex"
            :class="[
              'inline-flex items-center gap-1.5 border px-2 py-0.5 text-[11px] font-semibold leading-none',
              statusRoleClasses[reservationResourceStatuses[step].role],
            ]"
            data-slot="status-badge"
            :data-status-role="reservationResourceStatuses[step].role"
          >
            <component :is="reservationResourceStatuses[step].icon" class="size-3 shrink-0" aria-hidden="true" />
            <span>{{ $t(reservationResourceStatuses[step].label) }}</span>
          </span>
          <span
            v-else-if="index < activeIndex"
            class="inline-flex items-center gap-1 text-muted-foreground"
          >
            <Check class="size-3 shrink-0 text-status-success" aria-hidden="true" />
            <span>{{ $t(reservationResourceStatuses[step].label) }}</span>
          </span>
          <span
            v-else
            class="text-muted-foreground/60"
          >
            {{ $t(reservationResourceStatuses[step].label) }}
          </span>
        </li>
      </ol>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';
import { Check } from '@lucide/vue';

import { StatusBadge } from '@/Components/Patterns';
import { reservationResourceStatuses, statusRoleClasses, type ReservationResourceStatus } from '@/Constants/statusIcons';
import type { ReservationResourceState } from '@/Utils/ReservationStatus';

const LIFECYCLE_STEPS: readonly ReservationResourceStatus[] = [
  'created',
  'reserved',
  'lent',
  'returned',
];

const props = defineProps<{
  state: ReservationResourceState;
  /** Latest note explaining why the item was rejected or cancelled, if any. */
  terminalNote?: string | null;
}>();

const isTerminal = computed(() => props.state === 'rejected' || props.state === 'cancelled');

const activeIndex = computed(() => {
  const index = LIFECYCLE_STEPS.indexOf(props.state as ReservationResourceStatus);

  return index === -1 ? 0 : index;
});

const currentStatus = computed(() =>
  reservationResourceStatuses[(props.state ?? 'created') as ReservationResourceStatus]
  ?? reservationResourceStatuses.created,
);
</script>
