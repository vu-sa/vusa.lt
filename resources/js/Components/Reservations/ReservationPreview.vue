<template>
  <PreviewPane
    entity-type="reservation"
    :eyebrow="$t('Rezervacija')"
    :title="reservation.name"
    :href="showHref"
  >
    <template #status>
      <ReservationStateSummary
        :states="getReservationStates(reservation, scope)"
        :unresolved="isReservationUnresolved(reservation, scope)"
      />
    </template>

    <template #actions>
      <slot name="actions">
        <Button as-child variant="outline" voice="sentence" size="sm">
          <PreviewLink action :href="showHref">
            {{ entityText('open', 'reservation') }}
          </PreviewLink>
        </Button>
      </slot>
    </template>

    <p v-if="reservation.description" class="text-sm text-muted-foreground">
      {{ reservation.description }}
    </p>

    <PreviewFacts>
      <PreviewFact :label="$t('Laikas')" :value="period" tabular />
    </PreviewFacts>

    <PreviewSection :title="$t('Ištekliai')" :count="reservation.resources.length">
      <ul class="space-y-2">
        <!-- Other units' items stay visible, muted, because they are not this administrator's to act on. -->
        <li
          v-for="resource in reservation.resources"
          :key="resource.pivot.id"
          :class="[
            'flex items-center gap-3 text-sm',
            isForeign(resource) && 'text-muted-foreground',
          ]"
        >
          <ResourceThumb :url="resource.image_url" size="sm" />
          <span class="min-w-0">
            {{ resource.name }}
            <span v-if="resource.pivot.quantity > 1" class="text-muted-foreground tabular-nums"
              >×{{ resource.pivot.quantity }}</span
            >
            <span v-if="isForeign(resource) && resource.tenant" class="block text-xs">{{
              resource.tenant.shortname
            }}</span>
          </span>
        </li>
      </ul>
    </PreviewSection>
  </PreviewPane>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { PreviewFact, PreviewFacts, PreviewPane, PreviewSection } from '@/Components/Patterns';
import PreviewLink from '@/Components/Patterns/PreviewLink.vue';
import ReservationStateSummary from '@/Components/Reservations/ReservationStateSummary.vue';
import { Button } from '@/Components/ui/button';
import { formatDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import {
  getReservationStates,
  isReservationUnresolved,
  type DashboardReservation,
  type ReservationResource,
} from '@/Utils/ReservationStatus';

import ResourceThumb from './ResourceThumb.vue';

const props = defineProps<{
  reservation: DashboardReservation;
}>();

const showHref = computed(() => route('reservations.show', props.reservation.id));

// A resource administrator decides only on their own resources, so the state reads from those.
const scope = computed(() => ({
  approvableOnly: props.reservation.resources.some((resource) => resource.pivot.approvable),
}));

const isForeign = (resource: ReservationResource) =>
  scope.value.approvableOnly && !resource.pivot.approvable;

const period = computed(
  () => `${formatDate(props.reservation.start_time)} – ${formatDate(props.reservation.end_time)}`,
);
</script>
