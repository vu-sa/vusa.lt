<template>
  <CollectionRow
    :keep-primary="resourceBooking"
    :actions
    :class="ROW_PADDING_CLASS"
    data-slot="reservation-work-row"
    @select="emit('select', $event)"
  >
    <div
      class="grid gap-x-3 gap-y-1 sm:flex sm:gap-5"
      :class="resourceBooking ? 'grid-cols-1' : 'grid-cols-[auto_minmax(0,1fr)]'"
    >
      <p
        v-if="step"
        :class="!resourceBooking && 'col-start-2'"
        class="flex shrink-0 flex-wrap items-baseline gap-x-1.5 sm:block sm:w-48 sm:pt-px"
        data-slot="reservation-step"
      >
        <span :class="['text-sm font-semibold tabular-nums sm:block', toneClass]">{{
          dateLabel
        }}</span>
        <span class="text-xs text-muted-foreground sm:block">{{ dateCaption }}</span>
      </p>

      <!-- As wide as three photos, so the names line up from row to row; a phone shows one, beside the text. -->
      <div
        v-if="!resourceBooking"
        class="col-start-1 row-span-2 row-start-1 mt-0.5 shrink-0 sm:mt-0 sm:w-22"
      >
        <button
          v-if="photos.length > 0"
          type="button"
          class="relative isolate block cursor-zoom-in rounded-md transition-opacity after:absolute after:-inset-0.5 after:-z-10 hover:opacity-80 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
          :aria-label="`${$t('Padidinti nuotrauką')}: ${itemsLabel}`"
          data-testid="open-photo"
          @click="openPhoto"
        >
          <ResourceThumbStack :photos="photos.map((photo) => photo.thumb)" />
        </button>
        <ResourceThumbStack v-else :photos="[]" />
        <PhotoLightbox v-if="photos.length > 0" ref="lightbox" :images="photos" />
      </div>

      <div class="min-w-0 flex-1" :class="!resourceBooking && 'col-start-2'">
        <Link
          :href="route('reservations.show', reservation.id)"
          prefetch
          :class="[
            ROW_TITLE_CLASS,
            'block break-words hover:text-brand focus-visible:outline-2 focus-visible:outline-ring',
          ]"
        >
          {{ resourceBooking ? reservation.name : itemsLabel }}
        </Link>
        <p :class="[ROW_SUB_CLASS, 'mt-0.5 break-words']">
          {{ subline }}
        </p>
      </div>
    </div>
  </CollectionRow>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, useTemplateRef } from 'vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import { ROW_PADDING_CLASS, ROW_SUB_CLASS, ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import PhotoLightbox from '@/Components/Shared/PhotoLightbox.vue';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { daysUnresolved, getNextStep, type DashboardReservation } from '@/Utils/ReservationStatus';

import ResourceThumbStack from './ResourceThumbStack.vue';
import { SOON_MS, useReservationStepLabel } from './useReservationStepLabel';

const SHOWN_ITEMS = 3;

const props = withDefaults(
  defineProps<{
    reservation: DashboardReservation;
    actions?: AdminRecordAction[];
    resourceBooking?: boolean;
    /** `mine` speaks to the person who made the reservation; `managed` to whoever hands the items over. */
    perspective?: 'managed' | 'mine';
  }>(),
  {
    actions: () => [],
    perspective: 'managed',
  },
);

const emit = defineEmits<{ select: [key: string] }>();

const { shortDate, moment, caption } = useReservationStepLabel();

const mine = computed(() => props.perspective === 'mine');
const step = computed(() =>
  getNextStep(props.reservation, { approvableOnly: !mine.value && !props.resourceBooking }),
);
const isLate = computed(() => step.value?.kind === 'takeBack' && step.value.overdue);

const dateLabel = computed(() => {
  if (!step.value) {
    return '';
  }
  if (isLate.value) {
    const days = Math.max(...step.value.resources.map(({ pivot }) => daysUnresolved(pivot)));

    return $tChoice('reservations.overview.step.late', days, { count: String(days) });
  }

  return step.value.kind === 'close' ? shortDate(step.value.at) : moment(step.value.at);
});

const dateCaption = computed(() => (step.value ? caption(step.value, mine.value) : ''));

const toneClass = computed(() => {
  if (isLate.value) {
    return 'text-status-danger';
  }

  const waitsForPickup = step.value?.kind === 'approve' || step.value?.kind === 'handOver';

  return waitsForPickup && new Date(step.value!.at).getTime() - Date.now() <= SOON_MS
    ? 'text-status-attention'
    : 'text-foreground';
});

/** The items the date is about lead; the rest of a mixed reservation follows them. */
const items = computed(() => {
  const leading = step.value?.resources ?? [];

  return [
    ...leading,
    ...(mine.value
      ? props.reservation.resources.filter((resource) => !leading.includes(resource))
      : []),
  ];
});

const lightbox = useTemplateRef<InstanceType<typeof PhotoLightbox>>('lightbox');

const photos = computed(() =>
  items.value.flatMap(({ name, image_url, photo_url }) =>
    image_url ? [{ thumb: image_url, src: photo_url ?? image_url, title: name, alt: name }] : [],
  ),
);

/** The stack is one button; the photo under the pointer opens first, a keyboard press starts at the front. */
function openPhoto(event: MouseEvent): void {
  const photo =
    event.target instanceof Element ? event.target.closest<HTMLElement>('[data-photo]') : null;
  lightbox.value?.open(Number(photo?.dataset.photo ?? 0), event);
}

const itemsLabel = computed(() => {
  const names = items.value
    .slice(0, SHOWN_ITEMS)
    .map(({ name, pivot }) =>
      pivot.quantity > 1 ? `${name.trim()}\u00A0×${pivot.quantity}` : name.trim(),
    )
    .join(', ');

  return items.value.length > SHOWN_ITEMS
    ? `${names}\u00A0+${items.value.length - SHOWN_ITEMS}`
    : names || props.reservation.name;
});

const subline = computed(() => {
  const { users, name, resources } = props.reservation;
  const count = step.value?.resources.length ?? 0;
  const requester =
    users[0] && (users.length > 1 ? `${users[0].name} +${users.length - 1}` : users[0].name);
  if (props.resourceBooking) {
    const quantity = resources.reduce((sum, { pivot }) => sum + pivot.quantity, 0);

    return [requester, $t('reservations.resource.units', { count: String(quantity) })]
      .filter(Boolean)
      .join(' · ');
  }
  const part =
    count > 0 && count < resources.length
      ? $t('reservations.overview.step.part_of', {
          count: String(count),
          total: String(resources.length),
        })
      : null;

  return (mine.value ? [name, part] : [requester, name]).filter(Boolean).join(' · ');
});
</script>
