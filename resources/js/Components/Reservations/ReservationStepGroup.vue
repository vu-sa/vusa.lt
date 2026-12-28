<template>
  <section data-slot="reservation-step-group" :data-step="group.key">
    <header class="mb-1 flex flex-wrap items-center justify-between gap-3 px-1">
      <!-- On a phone the date belongs under its heading, so it never drifts towards the first item. -->
      <div
        class="flex min-w-0 flex-1 flex-col gap-0.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
      >
        <h4 class="flex items-center gap-1.5 text-sm font-semibold">
          <StatusText :status />
          <span v-if="group.resources.length > 1" class="text-muted-foreground tabular-nums">{{
            group.resources.length
          }}</span>
        </h4>
        <p
          v-if="due"
          :class="['text-xs tabular-nums', isSoon ? 'text-foreground' : 'text-muted-foreground']"
          data-slot="step-due"
        >
          {{ due }}
        </p>
      </div>
      <slot name="selection" />
      <Button
        v-if="action"
        variant="outline"
        size="sm"
        voice="sentence"
        class="shrink-0 u-touch"
        data-testid="group-action"
        @click="emit('decide', action.decision)"
      >
        <CheckCheck class="size-3.5" aria-hidden="true" />
        {{ action.label }}
      </Button>
    </header>
    <slot />
  </section>
</template>

<script setup lang="ts">
import { CheckCheck } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { StatusText } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { reservationStepStatuses } from '@/Constants/statusIcons';
import type { ReservationStepGroup } from '@/Utils/ReservationStatus';

import type { ReservationDecision } from './types';
import { SOON_MS, useReservationStepLabel } from './useReservationStepLabel';

const props = defineProps<{
  group: ReservationStepGroup;
  /** Speaks to the person who made the reservation. */
  mine?: boolean;
  /** Acts on every item of the group; left out where the same action is already offered above. */
  action?: { label: string; decision: ReservationDecision } | null;
}>();

const emit = defineEmits<{ decide: [decision: ReservationDecision] }>();

const { shortDate, moment, caption } = useReservationStepLabel();

const status = computed(
  () =>
    reservationStepStatuses[
      props.group.key === 'approve' && props.mine ? 'approve_mine' : props.group.key
    ],
);

const due = computed(() => {
  const { kind, at, overdue, resources } = props.group;

  if (kind === null || at === null) {
    return '';
  }
  if (kind === 'close') {
    return $t('reservations.step.ended', { date: shortDate(at) });
  }

  // The heading already says it waits for approval, so the date names the pickup for everyone.
  const text = caption(
    { kind, at, overdue, state: resources[0]!.pivot.state },
    kind !== 'approve' && Boolean(props.mine),
  );

  return kind === 'takeBack' && overdue ? text : `${text} · ${moment(at)}`;
});

const isSoon = computed(() => {
  const { kind, at } = props.group;

  return (
    (kind === 'approve' || kind === 'handOver') &&
    at !== null &&
    new Date(at).getTime() - Date.now() <= SOON_MS
  );
});
</script>
