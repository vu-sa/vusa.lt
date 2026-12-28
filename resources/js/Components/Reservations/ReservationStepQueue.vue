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
    <p v-if="description" class="-mt-1 text-sm text-muted-foreground">
      {{ description }}
    </p>
    <CollectionRowList
      :items="reservations"
      :item-key="(item) => item.id"
      frame="panel"
      :row-hover="() => false"
      :data-slot="listSlot"
    >
      <template #default="{ item }">
        <ReservationWorkRow
          :reservation="item"
          :perspective
          :actions="
            perspective === 'managed'
              ? reservationRowActions(item)
              : reservationRowActions(item).filter((action) => action.key === 'lent')
          "
          @select="(key) => emit('decide', key as ReservationDecision, item)"
        />
      </template>
    </CollectionRowList>
  </OverviewSection>
</template>

<script setup lang="ts">
import type { Component } from 'vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { OverviewSection } from '@/Components/Patterns';
import type { DashboardReservation } from '@/Utils/ReservationStatus';

import { reservationRowActions } from './reservationRowActions';
import ReservationWorkRow from './ReservationWorkRow.vue';
import type { ReservationDecision } from './types';

withDefaults(
  defineProps<{
    title: string;
    description?: string;
    icon: Component;
    /** Everything in the queue; `reservations` holds only its first rows. */
    count: number;
    reservations: DashboardReservation[];
    perspective?: 'managed' | 'mine';
    emptyText?: string;
    /** Leave the section out when empty instead of listing it in the page's status list. */
    hideWhenEmpty?: boolean;
    href?: string;
    hrefLabel?: string;
    listSlot?: string;
  }>(),
  {
    description: undefined,
    perspective: 'managed',
    emptyText: undefined,
    href: undefined,
    hrefLabel: undefined,
    listSlot: 'reservation-queue',
  },
);

const emit = defineEmits<{
  decide: [decision: ReservationDecision, reservation: DashboardReservation];
}>();
</script>
