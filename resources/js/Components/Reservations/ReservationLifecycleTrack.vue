<template>
  <div class="space-y-1.5" data-slot="reservation-lifecycle-track" :data-state="state">
    <!-- Terminal exceptions leave the 4-step chain; show the single outcome cleanly. -->
    <div v-if="isTerminal" class="flex flex-wrap items-center gap-2 text-xs">
      <StatusText :status="currentStatus" class="font-medium" />
      <span v-if="terminalNote" class="text-muted-foreground">
        „{{ terminalNote }}“
      </span>
    </div>

    <template v-else>
      <div class="flex items-center gap-2 text-xs">
        <StatusText :status="currentStatus" class="font-medium" />
        <span
          v-if="activeIndex < LIFECYCLE_STEPS.length - 1"
          class="text-muted-foreground tabular-nums"
          data-slot="lifecycle-step-count"
        >
          · {{ $t('reservations.record.step_of', { current: String(activeIndex + 1), total: String(LIFECYCLE_STEPS.length) }) }}
        </span>
      </div>

      <ol
        class="flex max-w-44 items-center gap-1"
        :aria-label="$t('reservations.record.lifecycle_aria')"
        data-slot="lifecycle-steps"
      >
        <li
          v-for="(step, index) in LIFECYCLE_STEPS"
          :key="step"
          class="flex-1"
          :aria-current="index === activeIndex ? 'step' : undefined"
          :data-step="step"
          :data-step-status="index < activeIndex ? 'done' : index === activeIndex ? 'current' : 'upcoming'"
          :title="$t(reservationResourceStatuses[step].label)"
        >
          <span
            :class="[
              'block h-1 w-full',
              segmentClass(step, index),
            ]"
            aria-hidden="true"
          />
        </li>
      </ol>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';

import { StatusText } from '@/Components/Patterns';
import { reservationResourceStatuses, type ReservationResourceStatus } from '@/Constants/statusIcons';
import { getStatusDotClass, type ReservationResourceState } from '@/Utils/ReservationStatus';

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

function segmentClass(step: ReservationResourceStatus, index: number): string {
  if (props.state === 'returned') {
    return 'bg-status-success/60';
  }

  if (index === activeIndex.value) {
    return getStatusDotClass(step);
  }

  if (index < activeIndex.value) {
    return 'bg-foreground/30';
  }

  return 'bg-border';
}
</script>
