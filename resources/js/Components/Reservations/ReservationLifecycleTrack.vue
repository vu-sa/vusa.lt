<template>
  <div data-slot="reservation-lifecycle-track" :data-state="state">
    <!-- Terminal exceptions leave the 4-step chain; show the single outcome cleanly. -->
    <div v-if="isTerminal" class="flex flex-wrap items-center gap-2 text-xs">
      <StatusText :status="currentStatus" class="font-medium" />
      <span v-if="terminalNote" class="text-muted-foreground">
        „{{ terminalNote }}“
      </span>
    </div>

    <TooltipProvider v-else :delay-duration="150">
      <ol
        class="flex max-w-md items-center gap-1.5"
        :aria-label="$t('reservations.record.lifecycle_aria')"
        data-slot="lifecycle-steps"
      >
        <li
          v-for="(step, index) in LIFECYCLE_STEPS"
          :key="step"
          :class="index === activeIndex ? 'flex min-w-0 flex-[2] items-center' : 'flex min-w-8 flex-1 items-center'"
          :aria-current="index === activeIndex ? 'step' : undefined"
          :data-step="step"
          :data-step-status="stepStatus(index)"
        >
          <div
            v-if="index === activeIndex"
            class="flex w-full items-center gap-1.5 py-0.5"
          >
            <span :class="['h-0.5 min-w-2 flex-1', lineClass(step, index)]" aria-hidden="true" />
            <span
              :class="['inline-flex shrink-0 items-center gap-1 text-xs font-medium', statusRoleParts[reservationResourceStatuses[step].role].text]"
              data-slot="status-text"
              :data-status-role="reservationResourceStatuses[step].role"
            >
              <component
                :is="reservationResourceStatuses[step].icon"
                class="size-3.5 shrink-0"
                data-slot="lifecycle-step-icon"
                aria-hidden="true"
              />
              <span class="whitespace-nowrap">{{ $t(reservationResourceStatuses[step].label) }}</span>
            </span>
            <span :class="['h-0.5 min-w-2 flex-1', lineClass(step, index)]" aria-hidden="true" />
          </div>

          <Tooltip v-else>
            <TooltipTrigger as-child>
              <button
                type="button"
                :class="[
                  'flex w-full items-center gap-1 py-1 pointer-coarse:min-h-11',
                  'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
                ]"
                :aria-label="$t(reservationResourceStatuses[step].label)"
              >
                <span :class="['h-0.5 flex-1', lineClass(step, index)]" aria-hidden="true" />
                <component
                  :is="reservationResourceStatuses[step].icon"
                  :class="['size-3.5 shrink-0', nonCurrentIconClass(index)]"
                  data-slot="lifecycle-step-icon"
                  aria-hidden="true"
                />
                <span :class="['h-0.5 flex-1', lineClass(step, index)]" aria-hidden="true" />
              </button>
            </TooltipTrigger>
            <TooltipContent>
              {{ $t(reservationResourceStatuses[step].label) }}
            </TooltipContent>
          </Tooltip>
        </li>
      </ol>
    </TooltipProvider>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';

import { StatusText } from '@/Components/Patterns';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { reservationResourceStatuses, statusRoleParts, type ReservationResourceStatus } from '@/Constants/statusIcons';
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

function stepStatus(index: number): 'done' | 'current' | 'upcoming' {
  if (index < activeIndex.value) {
    return 'done';
  }

  if (index === activeIndex.value) {
    return 'current';
  }

  return 'upcoming';
}

function lineClass(step: ReservationResourceStatus, index: number): string {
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

function nonCurrentIconClass(index: number): string {
  return index < activeIndex.value ? 'text-muted-foreground' : 'text-muted-foreground/45';
}
</script>
