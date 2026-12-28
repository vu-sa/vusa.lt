<template>
  <span class="inline-flex items-center gap-1.5" data-slot="reservation-resource-state-tag">
    <StatusBadge :status />
    <span
      v-if="unresolved"
      :title="$t('reservations.unresolved_help')"
      class="inline-flex items-center text-status-danger"
      data-slot="reservation-unresolved-indicator"
    >
      <TriangleAlert class="size-3.5 shrink-0" aria-hidden="true" />
      <span class="sr-only">{{ $t('reservations.unresolved_help') }}</span>
    </span>
    <InfoPopover v-if="state_properties">
      {{ state_properties.description }}
    </InfoPopover>
  </span>
</template>

<script setup lang="ts">
import { TriangleAlert } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { StatusBadge } from '@/Components/Patterns';
import {
  reservationResourceStatuses,
  type ReservationResourceStatus,
} from '@/Constants/statusIcons';
import type { ReservationResourceState } from '@/Utils/ReservationStatus';

import InfoPopover from '../Shared/InfoPopover.vue';

const props = defineProps<{
  state: ReservationResourceState;
  unresolved?: boolean;
  state_properties?: App.Entities.ReservationResource['state_properties'];
}>();

const status = computed(
  () =>
    reservationResourceStatuses[(props.state ?? 'created') as ReservationResourceStatus] ??
    reservationResourceStatuses.created,
);
</script>
