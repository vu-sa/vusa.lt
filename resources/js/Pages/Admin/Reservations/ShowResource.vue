<template>
  <div>
    <RecordPage
      v-model:section="currentSection"
      :title="resource.name || $t('Be pavadinimo')"
      :entity-type="ModelEnum.RESOURCE"
      :status
      facts-density="compact"
      :sections
      :primary-action
      :overflow-actions
      @action="handleAction"
    >
      <!-- Without a photo there is no anchor: the eyebrow already names the type. -->
      <template v-if="resource.images[0]" #identity>
        <button
          type="button"
          class="block cursor-zoom-in border border-border hover:border-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
          :aria-label="$t('reservations.resource.open_photo', { number: '1' })"
          @click="openPhoto(0, $event)"
        >
          <img :src="resource.images[0]" alt="" class="size-16 object-cover sm:size-20" data-testid="resource-identity-image">
        </button>
      </template>

      <template #alert>
        <!-- The one place an overdue return is mentioned: it does not stop anyone reserving. -->
        <RecordAlert
          v-if="overdueLoans.length > 0"
          :icon="Clock"
          :title="$tChoice('reservations.resource.overdue_notice', overdueLoans.length, { count: String(overdueLoans.length), date: overdueSince })"
          data-testid="resource-overdue-alert"
        >
          {{ $t('reservations.resource.overdue_hint') }}
        </RecordAlert>
      </template>

      <template #availability>
        <div class="space-y-10">
          <section v-if="period && resource.is_reservable" data-testid="resource-period-availability">
            <p class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
              {{ $t('reservations.resource.check_period') }}
            </p>
            <p class="mt-1 text-sm text-muted-foreground">
              {{ formatReservationPeriod(period.start, period.end) }}
            </p>
            <p class="mt-2 text-2xl font-semibold tabular-nums" :class="freeInPeriod === 0 && 'text-status-attention'">
              {{ freeInPeriod === undefined ? '…' : $t('reservations.cart.free_of', { available: String(freeInPeriod), capacity: String(resource.capacity) }) }}
            </p>
          </section>

          <div v-if="currentLoans.length > 0 || upcoming.length > 0" class="grid gap-10 xl:grid-cols-2 xl:gap-16">
            <OverviewSection
              v-if="currentLoans.length > 0"
              variant="home"
              :title="$t('reservations.resource.current_loans')"
              :icon="PackageCheck"
              :count="currentLoans.length"
              data-testid="resource-current-loans"
            >
              <ul class="divide-y divide-border">
                <ResourceBookingRow v-for="booking in currentLoans" :key="booking.id" :booking />
              </ul>
            </OverviewSection>

            <OverviewSection
              v-if="upcoming.length > 0"
              variant="home"
              :title="$t('reservations.resource.upcoming')"
              :icon="CalendarClock"
              :count="upcoming.length"
              data-testid="resource-upcoming"
            >
              <ul class="divide-y divide-border">
                <ResourceBookingRow v-for="booking in upcoming" :key="booking.id" :booking />
              </ul>
            </OverviewSection>
          </div>

          <!-- Empty lists gather into one quiet status list, as on Pradžia ("Viskas tvarkoje"). -->
          <OverviewStatusList :entries="emptyBookingLists" />
        </div>
      </template>

      <template #about>
        <div class="grid gap-10 xl:grid-cols-2 xl:gap-16">
          <OverviewSection variant="home" :title="$t('Aprašymas')" :icon="FileText">
            <p v-if="resource.description" class="whitespace-pre-line text-sm text-foreground">
              {{ resource.description }}
            </p>
            <p v-else class="text-sm text-muted-foreground">
              {{ $t('reservations.resource.description_empty') }}
            </p>
          </OverviewSection>

          <OverviewSection v-if="resource.images.length > 0" variant="home" :title="$t('reservations.resource.photos')" :icon="ImageIcon">
            <div class="@container/photos">
              <div class="grid grid-cols-2 gap-2 @sm/photos:grid-cols-3">
                <button
                  v-for="(image, index) in resource.images"
                  :key="image"
                  type="button"
                  class="block cursor-zoom-in border border-border hover:border-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                  :aria-label="$t('reservations.resource.open_photo', { number: String(index + 1) })"
                  @click="openPhoto(index, $event)"
                >
                  <MediaImage :image="resource.images_media?.[index]" sizes="(min-width: 1024px) 240px, 45vw" :src="image" alt="" loading="lazy" class="aspect-square w-full object-cover" />
                </button>
              </div>
            </div>
          </OverviewSection>
        </div>
      </template>

      <template #history>
        <Deferred data="history">
          <template #fallback>
            <div class="max-w-3xl space-y-2" data-testid="resource-history-skeleton">
              <div v-for="n in 3" :key="n" class="h-14 animate-pulse border-b border-border bg-secondary/60" />
            </div>
          </template>

          <p v-if="(history ?? []).length === 0" class="max-w-3xl text-sm text-muted-foreground">
            {{ $t('reservations.resource.history_empty') }}
          </p>
          <ul v-else class="max-w-3xl divide-y divide-border border-y border-border">
            <ResourceBookingRow v-for="booking in history" :key="booking.id" :booking />
          </ul>
        </Deferred>
      </template>
      <template #aside>
        <ReservationInfoCard data-slot="resource-details-aside">
          <dl class="space-y-2.5 px-4 py-3 text-sm">
            <div v-for="detail in details" :key="detail.label" class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] gap-3">
              <dt class="text-muted-foreground">
                {{ detail.label }}
              </dt>
              <dd class="font-medium wrap-anywhere">
                {{ detail.value }}
              </dd>
            </div>
          </dl>
          <div class="space-y-1.5 px-4 py-3">
            <p class="text-sm font-medium">
              {{ $t('reservations.resource.managers') }}
            </p>
            <ResourceManagers :managers hide-label />
          </div>
        </ReservationInfoCard>
      </template>
    </RecordPage>

    <VueEasyLightbox
      v-if="mounted && resource.images.length"
      teleport="body"
      :visible="photoIndex !== null"
      :imgs="resource.images"
      :index="photoIndex ?? 0"
      rotate-disabled
      scroll-disabled
      loop
      @hide="closePhoto"
    >
      <template #close-btn="{ close }">
        <button ref="photoCloseButton" type="button" class="btn__close" :aria-label="$t('Uždaryti')" @click="close">
          <X class="size-6" aria-hidden="true" />
        </button>
      </template>
    </VueEasyLightbox>

    <ReservationCartBar />
    <ReservationCartSheet />

    <ConfirmDialog
      v-model:open="deleteOpen"
      :title="$t('reservations.resource.delete_title')"
      :description="$t('reservations.resource.delete_description')"
      :confirm-label="$t('reservations.resource.delete')"
      destructive
      @confirm="router.delete(route('resources.destroy', resource.id))"
    />
  </div>
</template>

<script setup lang="ts">
import { Deferred, router } from '@inertiajs/vue3';
import { useClipboard, useMounted } from '@vueuse/core';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { Ban, CalendarClock, CalendarPlus, Check, Clock, Edit3, FileText, Image as ImageIcon, Link2, PackageCheck, PackageX, Plus, Trash2, X } from '@lucide/vue';
import VueEasyLightbox from 'vue-easy-lightbox';
import { toast } from 'vue-sonner';
import { capitalize, computed, nextTick, ref, watch } from 'vue';

import type { ImageData } from '@/Types/media';
import MediaImage from '@/Components/Brand/MediaImage.vue';
import RecordPage, { type RecordAction, type RecordPageSection } from '@/Components/Layouts/RecordPage.vue';
import { ConfirmDialog, OverviewSection, OverviewStatusList, RecordAlert } from '@/Components/Patterns';
import ReservationCartBar from '@/Components/Reservations/ReservationCartBar.vue';
import ReservationInfoCard from '@/Components/Reservations/ReservationInfoCard.vue';
import ResourceManagers from '@/Components/Reservations/ResourceManagers.vue';
import ReservationCartSheet from '@/Components/Reservations/ReservationCartSheet.vue';
import { formatReservationPeriod } from '@/Components/Reservations/reservationPeriod';
import ResourceBookingRow, { type ResourceBooking } from '@/Components/Reservations/ResourceBookingRow.vue';
import type { ReservationCart, ResourceManager } from '@/Components/Reservations/types';
import { useReservationCart } from '@/Components/Reservations/useReservationCart';
import type { StatusPresentation } from '@/Constants/statusIcons';
import { useResourceAvailability } from '@/Search/admin/Composables/useResourceAvailability';
import { ModelEnum } from '@/Types/enums';
import { formatDate } from '@/Utils/dateTime';

interface ShowResourcePayload {
  id: string;
  name: string | null;
  description: string | null;
  location: string | null;
  identifier: string | null;
  capacity: number;
  is_reservable: boolean;
  tenant: { id: number; shortname: string } | null;
  category: string | null;
  images: string[];
  images_media?: ImageData[];
}

const props = defineProps<{
  resource: ShowResourcePayload;
  availableNow: number;
  currentLoans: ResourceBooking[];
  upcoming: ResourceBooking[];
  managers: ResourceManager[];
  /** Deferred: only the Istorija tab needs it. */
  history?: ResourceBooking[];
  reservationCart: ReservationCart | null;
  can: { update: boolean; delete: boolean; reserve: boolean };
}>();

const currentSection = ref('availability');
const deleteOpen = ref(false);
const mounted = useMounted();
const photoIndex = ref<number | null>(null);
const photoCloseButton = ref<HTMLButtonElement | null>(null);
let photoTrigger: HTMLButtonElement | null = null;

function openPhoto(index: number, event: MouseEvent): void {
  photoTrigger = event.currentTarget instanceof HTMLButtonElement ? event.currentTarget : null;
  photoIndex.value = index;
  void nextTick(() => photoCloseButton.value?.focus());
}

function closePhoto(): void {
  photoIndex.value = null;
  photoTrigger?.focus();
  photoTrigger = null;
}

const { period, hasDraft, quantityOf, add, startWith, openSheet } = useReservationCart();

const inCart = computed(() => quantityOf(props.resource.id));
const overdueLoans = computed(() => props.currentLoans.filter(booking => booking.overdue));

// The oldest due date: the one a manager should chase first.
const overdueSince = computed(() => formatDate(Math.min(...overdueLoans.value.map(booking => booking.end_time ?? Date.now()))));

const emptyBookingLists = computed(() => [
  ...(props.currentLoans.length === 0
    ? [{ id: 'current', title: $t('reservations.resource.not_taken'), emptyText: $t('reservations.resource.current_loans_empty'), icon: PackageCheck }]
    : []),
  ...(props.upcoming.length === 0
    ? [{ id: 'upcoming', title: $t('reservations.resource.upcoming'), emptyText: $t('reservations.resource.upcoming_empty'), icon: CalendarClock }]
    : []),
]);

// --- Availability for the cart's period ------------------------------------------------------

const { availability, ensure } = useResourceAvailability(() => period.value ?? { start: 0, end: 0 });

watch(period, (value) => {
  if (value && props.resource.is_reservable && props.can.reserve) {
    void ensure([props.resource.id]);
  }
}, { immediate: true });

const freeInPeriod = computed(() => {
  const free = availability.value.get(props.resource.id)?.lowestCapacityAtDateTimeRange;

  return free === undefined ? undefined : Math.max(0, free);
});

// --- Identity band ----------------------------------------------------------------------------

// Only the exception is painted: free and reservable is the healthy default.
const status = computed<StatusPresentation | undefined>(() => {
  if (!props.resource.is_reservable) {
    return { label: $t('reservations.resource.status_not_reservable'), role: 'neutral', icon: Ban };
  }

  if (props.availableNow <= 0) {
    return { label: $t('reservations.resource.status_all_out'), role: 'attention', icon: PackageX };
  }

  return undefined;
});

const details = computed(() => [
  { label: $t('reservations.resource.available_now'), value: `${props.availableNow} / ${props.resource.capacity}` },
  { label: $t('Padalinys'), value: props.resource.tenant?.shortname },
  { label: $t('reservations.resource.category'), value: props.resource.category },
  { label: $t('reservations.resource.location'), value: props.resource.location },
  { label: $t('reservations.resource.identifier'), value: props.resource.identifier },
].filter(detail => detail.value));

const sections = computed<RecordPageSection[]>(() => [
  { value: 'availability', label: $t('reservations.resource.sections.availability'), count: props.currentLoans.length + props.upcoming.length },
  { value: 'about', label: $t('reservations.resource.sections.about') },
  { value: 'history', label: $t('reservations.resource.sections.history') },
]);

const primaryAction = computed<RecordAction | undefined>(() => {
  if (!props.can.reserve) {
    return undefined;
  }

  if (!hasDraft.value) {
    return { key: 'reserve', label: $t('reservations.cart.reserve'), icon: CalendarPlus };
  }

  return inCart.value > 0
    ? { key: 'reserve', label: $t('reservations.cart.in_cart', { count: String(inCart.value) }), icon: Check }
    : { key: 'reserve', label: $t('reservations.cart.add_to_reservation'), icon: Plus };
});

const overflowActions = computed<RecordAction[]>(() => {
  const actions: RecordAction[] = [
    { key: 'copy-link', group: 'view' as const, label: $t('reservations.resource.copy_link'), icon: Link2 },
  ];

  if (props.can.update) {
    actions.push({ key: 'edit', group: 'edit', label: $t('reservations.resource.edit'), icon: Edit3, href: route('resources.edit', props.resource.id) });
  }

  if (props.can.delete) {
    actions.push({ key: 'delete', group: 'delete', role: 'delete', label: $t('reservations.resource.delete'), icon: Trash2, destructive: true });
  }

  return actions;
});

const { copy: copyUrl } = useClipboard({ legacy: true });

const handleAction = async (key: string) => {
  switch (key) {
    case 'reserve':
      if (!hasDraft.value) {
        startWith(props.resource.id);
      }
      else if (inCart.value > 0) {
        openSheet();
      }
      else {
        add(props.resource.id);
      }
      break;
    case 'copy-link':
      await copyUrl(window.location.href);
      toast.success($t('reservations.resource.link_copied'));
      break;
    case 'delete':
      deleteOpen.value = true;
      break;
  }
};

</script>
