<template>
  <div
    v-if="states.length > 0"
    class="flex flex-wrap items-center gap-x-6 gap-y-3"
    data-slot="reservation-progress"
  >
    <ol
      v-if="onPath > 0"
      class="grid min-w-0 flex-1 basis-80 grid-cols-4 sm:flex sm:max-w-3xl sm:items-center"
      :aria-label="$t('reservations.step.progress')"
    >
      <li
        v-for="(state, index) in PATH"
        :key="state"
        class="relative flex flex-col items-center gap-1 text-center sm:flex-row sm:gap-2 sm:text-left sm:not-last:flex-1"
        :data-step="state"
        :data-count="countOf(state)"
      >
        <span
          :class="[
            'flex size-8 shrink-0 items-center justify-center rounded-md border',
            countOf(state) > 0
              ? statusRoleClasses[reservationResourceStatuses[state].role]
              : 'border-border text-muted-foreground/70',
            countOf(state) > 0 && 'max-sm:border-border max-sm:bg-transparent',
          ]"
        >
          <component
            :is="reservationResourceStatuses[state].icon"
            class="size-4"
            aria-hidden="true"
          />
        </span>
        <span
          :class="[
            'text-xs whitespace-nowrap',
            countOf(state) > 0 ? 'font-semibold text-foreground' : 'text-muted-foreground',
          ]"
        >
          {{ $t(reservationResourceStatuses[state].label) }}
          <span class="tabular-nums">{{ countOf(state) }}</span>
        </span>
        <!-- One line behind the icons on a phone, between the words on wider screens. -->
        <span
          v-if="index < PATH.length - 1"
          class="absolute top-4 left-[calc(50%+1.25rem)] h-px w-[calc(100%-2.5rem)] bg-input sm:static sm:mr-3 sm:ml-1 sm:w-auto sm:min-w-4 sm:flex-1"
          aria-hidden="true"
        />
      </li>
    </ol>

    <!-- Rejected and cancelled items left the path, so they stand beside it. -->
    <ul
      v-if="offPath.length > 0"
      class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground"
    >
      <li
        v-for="{ state, count } in offPath"
        :key="state"
        class="inline-flex items-center gap-1"
        :data-step="state"
        :data-count="count"
      >
        <component
          :is="reservationResourceStatuses[state].icon"
          class="size-3.5 shrink-0"
          aria-hidden="true"
        />
        {{ $t(reservationResourceStatuses[state].label) }}
        <span class="tabular-nums">{{ count }}</span>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { reservationResourceStatuses, statusRoleClasses } from '@/Constants/statusIcons';
import type { ReservationResourceState, ReservationStateCount } from '@/Utils/ReservationStatus';

const PATH = ['created', 'reserved', 'lent', 'returned'] as const;

/** The four steps in order and how many items are at each. On a phone only the icon is coloured: the step headings stand right below. */
const props = defineProps<{ states: ReservationStateCount[] }>();

const countOf = (state: ReservationResourceState) =>
  props.states.find((entry) => entry.state === state)?.count ?? 0;
const onPath = computed(() => PATH.reduce((sum, state) => sum + countOf(state), 0));
const offPath = computed(() =>
  props.states.filter(({ state }) => state === 'rejected' || state === 'cancelled'),
);
</script>
