<template>
  <div>
    <RecordPage
      v-model:section="currentSection"
      :title="resource.name || $t('Be pavadinimo')"
      :entity-type="ModelEnum.RESOURCE"
      :status
      :status-detail="archivedOn"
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
          class="block cursor-zoom-in overflow-hidden rounded-md border border-border hover:border-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
          :aria-label="$t('reservations.resource.open_photo', { number: '1' })"
          @click="lightbox?.open(0, $event)"
        >
          <img
            :src="resource.images[0]"
            alt=""
            class="size-16 object-cover sm:size-20"
            data-testid="resource-identity-image"
          />
        </button>
      </template>

      <template #alert>
        <ArchivedRecordAlert v-if="can.unarchive" entity="resources" :record-id="resource.id" />
        <!-- The one place an overdue return is mentioned: it does not stop anyone reserving. -->
        <RecordAlert
          v-if="overdueLoans.length > 0"
          :icon="Clock"
          :title="
            $tChoice('reservations.resource.overdue_notice', overdueLoans.length, {
              count: String(overdueLoans.length),
              date: overdueSince,
            })
          "
          data-testid="resource-overdue-alert"
        >
          {{ $t('reservations.resource.overdue_hint') }}
        </RecordAlert>
      </template>

      <template #availability>
        <div class="space-y-10">
          <section
            v-if="period && resource.is_reservable"
            data-testid="resource-period-availability"
          >
            <p class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
              {{ $t('reservations.resource.check_period') }}
            </p>
            <p class="mt-1 text-sm text-muted-foreground">
              {{ formatReservationPeriod(period.start, period.end) }}
            </p>
            <p
              class="mt-2 text-2xl font-semibold tabular-nums"
              :class="freeInPeriod === 0 && 'text-status-attention'"
            >
              {{
                freeInPeriod === undefined
                  ? '…'
                  : $t('reservations.cart.free_of', {
                      available: String(freeInPeriod),
                      capacity: String(resource.capacity),
                    })
              }}
            </p>
          </section>

          <div
            v-if="currentLoans.length > 0 || upcoming.length > 0"
            class="grid gap-10 xl:gap-16"
            :class="{ 'xl:grid-cols-2': currentLoans.length > 0 && upcoming.length > 0 }"
          >
            <OverviewSection
              v-if="currentLoans.length > 0"
              variant="home"
              content-ruled
              :title="$t('reservations.resource.current_loans')"
              :icon="PackageCheck"
              :count="currentLoans.length"
              data-testid="resource-current-loans"
            >
              <CollectionRowList
                :items="currentLoans"
                :item-key="(booking) => booking.id"
                frame="panel"
              >
                <template #default="{ item: booking }">
                  <ReservationWorkRow
                    v-if="booking.reservation"
                    :reservation="booking.reservation"
                    :actions="returnActions(booking.reservation)"
                    resource-booking
                    @select="returnTarget = booking.reservation ?? null"
                  />
                  <ResourceBookingRow v-else :booking />
                </template>
              </CollectionRowList>
            </OverviewSection>

            <OverviewSection
              v-if="upcoming.length > 0"
              variant="home"
              content-ruled
              :title="$t('reservations.resource.upcoming')"
              :icon="CalendarClock"
              :count="upcoming.length"
              data-testid="resource-upcoming"
            >
              <CollectionRowList
                :items="upcoming"
                :item-key="(booking) => booking.id"
                frame="panel"
              >
                <template #default="{ item: booking }">
                  <ResourceBookingRow :booking />
                </template>
              </CollectionRowList>
            </OverviewSection>
          </div>

          <!-- Empty lists gather into one quiet status list, as on Pradžia ("Viskas tvarkoje"). -->
          <OverviewStatusList :entries="emptyBookingLists" />
        </div>
      </template>

      <template #about>
        <div class="grid gap-10 xl:grid-cols-2 xl:gap-16">
          <OverviewSection variant="home" :title="$t('Aprašymas')" :icon="FileText">
            <p v-if="resource.description" class="text-sm whitespace-pre-line text-foreground">
              {{ resource.description }}
            </p>
            <EmptyState v-else compact :title="$t('reservations.resource.description_empty')" />
          </OverviewSection>

          <OverviewSection
            v-if="resource.images.length > 0"
            variant="home"
            :title="$t('reservations.resource.photos')"
            :icon="ImageIcon"
          >
            <div class="@container/photos">
              <div class="grid grid-cols-2 gap-2 @sm/photos:grid-cols-3">
                <button
                  v-for="(image, index) in resource.images"
                  :key="image"
                  type="button"
                  class="block cursor-zoom-in overflow-hidden rounded-md border border-border hover:border-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                  :aria-label="
                    $t('reservations.resource.open_photo', { number: String(index + 1) })
                  "
                  @click="lightbox?.open(index, $event)"
                >
                  <MediaImage
                    :image="resource.images_media?.[index]"
                    sizes="(min-width: 1024px) 240px, 45vw"
                    :src="image"
                    alt=""
                    loading="lazy"
                    class="aspect-square w-full object-cover"
                  />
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
              <Skeleton v-for="n in 3" :key="n" class="h-14" />
            </div>
          </template>

          <EmptyState
            v-if="(history ?? []).length === 0"
            compact
            class="max-w-3xl"
            :title="$t('reservations.resource.history_empty')"
          />
          <CollectionRowList
            v-else
            :items="history ?? []"
            :item-key="(booking) => booking.id"
            frame="panel"
          >
            <template #default="{ item: booking }">
              <ResourceBookingRow :booking />
            </template>
          </CollectionRowList>
        </Deferred>
      </template>
      <template #aside>
        <ReservationInfoCard data-slot="resource-details-aside">
          <dl class="space-y-2.5 px-4 py-3 text-sm">
            <div
              v-for="detail in details"
              :key="detail.label"
              class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] gap-3"
            >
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

    <ReservationDecisionDialog
      :open="returnTarget !== null"
      decision="approved"
      :targets="returnTarget ? [returnTarget] : []"
      @update:open="!$event && (returnTarget = null)"
    />
    <PhotoLightbox ref="lightbox" :images="resource.images" />

    <ReservationCartBar />
    <ReservationCartSheet />

    <ArchiveRecordDialog
      v-if="can.update"
      v-model:open="archiveOpen"
      entity="resources"
      :record-id="resource.id"
      :name="resource.name ?? ''"
    />
    <DeleteOrArchiveDialog
      v-model:open="deleteOpen"
      entity="resources"
      :record-id="resource.id"
      :name="resource.name ?? ''"
      @delete="router.delete(route('resources.destroy', resource.id))"
    />
  </div>
</template>

<script setup lang="ts">
import { Deferred, router } from '@inertiajs/vue3';
import {
  Archive,
  Ban,
  CalendarClock,
  CalendarPlus,
  Check,
  Clock,
  Edit3,
  FileText,
  Image as ImageIcon,
  Link2,
  PackageCheck,
  PackageX,
  Plus,
  Trash2,
} from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { capitalize, computed, ref, useTemplateRef, watch } from 'vue';
import { toast } from 'vue-sonner';

import {
  ArchivedRecordAlert,
  ArchiveRecordDialog,
  DeleteOrArchiveDialog,
} from '@/Components/Archive';
import MediaImage from '@/Components/Brand/MediaImage.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import RecordPage, {
  type RecordAction,
  type RecordPageSection,
} from '@/Components/Layouts/RecordPage.vue';
import { OverviewSection, OverviewStatusList, RecordAlert } from '@/Components/Patterns';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import ReservationCartBar from '@/Components/Reservations/ReservationCartBar.vue';
import ReservationCartSheet from '@/Components/Reservations/ReservationCartSheet.vue';
import ReservationDecisionDialog from '@/Components/Reservations/ReservationDecisionDialog.vue';
import ReservationInfoCard from '@/Components/Reservations/ReservationInfoCard.vue';
import { formatReservationPeriod } from '@/Components/Reservations/reservationPeriod';
import ReservationWorkRow from '@/Components/Reservations/ReservationWorkRow.vue';
import ResourceBookingRow, {
  type ResourceBooking,
} from '@/Components/Reservations/ResourceBookingRow.vue';
import ResourceManagers from '@/Components/Reservations/ResourceManagers.vue';
import type { ReservationCart, ResourceManager } from '@/Components/Reservations/types';
import { useReservationCart } from '@/Components/Reservations/useReservationCart';
import PhotoLightbox from '@/Components/Shared/PhotoLightbox.vue';
import { Skeleton } from '@/Components/ui/skeleton';
import { archivedStatus, type StatusPresentation } from '@/Constants/statusIcons';
import { useResourceAvailability } from '@/Search/admin/Composables/useResourceAvailability';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { ModelEnum } from '@/Types/enums';
import type { ImageData } from '@/Types/media';
import { formatDate } from '@/Utils/dateTime';
import { getPrimaryAction, type DashboardReservation } from '@/Utils/ReservationStatus';

interface ShowResourcePayload {
  id: string;
  name: string | null;
  description: string | null;
  location: string | null;
  identifier: string | null;
  capacity: number;
  is_reservable: boolean;
  is_archived: boolean;
  archived_at: string | null;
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
  // eslint-disable-next-line vue/no-unused-properties -- useReservationCart reads it from the page.
  reservationCart: ReservationCart | null;
  can: { update: boolean; unarchive: boolean; delete: boolean; reserve: boolean };
}>();

const currentSection = ref(props.resource.is_archived ? 'about' : 'availability');
const deleteOpen = ref(false);
const archiveOpen = ref(false);

// Archived has no availability to show; the page stays mounted when it is archived in place.
watch(
  () => props.resource.is_archived,
  (archived) => {
    currentSection.value = archived ? 'about' : 'availability';
  },
);
const lightbox = useTemplateRef<InstanceType<typeof PhotoLightbox>>('lightbox');

const { period, hasDraft, quantityOf, add, startWith, openSheet } = useReservationCart();

const inCart = computed(() => quantityOf(props.resource.id));
const returnTarget = ref<DashboardReservation | null>(null);

function returnActions(reservation: DashboardReservation): AdminRecordAction[] {
  return getPrimaryAction(reservation)?.kind === 'takeBack'
    ? [
        {
          key: 'return',
          label: $t('reservations.actions.mark_returned'),
          icon: PackageCheck,
          primary: true,
        },
      ]
    : [];
}

const overdueLoans = computed(() => props.currentLoans.filter((booking) => booking.overdue));

// The oldest due date: the one a manager should chase first.
const overdueSince = computed(() =>
  formatDate(Math.min(...overdueLoans.value.map((booking) => booking.end_time ?? Date.now()))),
);

const emptyBookingLists = computed(() => [
  ...(props.currentLoans.length === 0
    ? [
        {
          id: 'current',
          title: $t('reservations.resource.not_taken'),
          emptyText: $t('reservations.resource.current_loans_empty'),
          icon: PackageCheck,
        },
      ]
    : []),
  ...(props.upcoming.length === 0
    ? [
        {
          id: 'upcoming',
          title: $t('reservations.resource.upcoming'),
          emptyText: $t('reservations.resource.upcoming_empty'),
          icon: CalendarClock,
        },
      ]
    : []),
]);

// --- Availability for the cart's period ------------------------------------------------------

const { availability, ensure } = useResourceAvailability(
  () => period.value ?? { start: 0, end: 0 },
);

watch(
  period,
  (value) => {
    if (value && props.resource.is_reservable && props.can.reserve) {
      void ensure([props.resource.id]);
    }
  },
  { immediate: true },
);

const freeInPeriod = computed(() => {
  const free = availability.value.get(props.resource.id)?.lowestCapacityAtDateTimeRange;

  return free === undefined ? undefined : Math.max(0, free);
});

// --- Identity band ----------------------------------------------------------------------------

// Only the exception is painted: free and reservable is the healthy default.
const status = computed<StatusPresentation | undefined>(() => {
  if (props.resource.is_archived) {
    return archivedStatus;
  }

  if (!props.resource.is_reservable) {
    return { label: $t('reservations.resource.status_not_reservable'), role: 'neutral', icon: Ban };
  }

  if (props.availableNow <= 0) {
    return { label: $t('reservations.resource.status_all_out'), role: 'attention', icon: PackageX };
  }

  return undefined;
});

const archivedOn = computed(() =>
  props.resource.archived_at
    ? $t('archive.archived_on', {
        date: formatDate(props.resource.archived_at, { format: 'full' }),
      })
    : null,
);

const details = computed(() =>
  [
    props.resource.is_archived
      ? { label: $t('forms.fields.quantity'), value: String(props.resource.capacity) }
      : {
          label: $t('reservations.resource.available_now'),
          value: `${props.availableNow} / ${props.resource.capacity}`,
        },
    { label: $t('forms.fields.tenant'), value: props.resource.tenant?.shortname },
    { label: $t('reservations.resource.category'), value: props.resource.category },
    { label: $t('reservations.resource.location'), value: props.resource.location },
    { label: $t('reservations.resource.identifier'), value: props.resource.identifier },
  ].filter((detail) => detail.value),
);

const sections = computed<RecordPageSection[]>(() => [
  ...(props.resource.is_archived
    ? []
    : [
        {
          value: 'availability',
          label: $t('reservations.resource.sections.availability'),
          count: props.currentLoans.length + props.upcoming.length,
        },
      ]),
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
    ? {
        key: 'reserve',
        label: $t('reservations.cart.in_cart', { count: String(inCart.value) }),
        icon: Check,
      }
    : { key: 'reserve', label: $t('reservations.cart.add_to_reservation'), icon: Plus };
});

const overflowActions = computed<RecordAction[]>(() => {
  const actions: RecordAction[] = [
    { key: 'copy-link', group: 'view' as const, label: $t('common.copy_link'), icon: Link2 },
  ];

  if (props.can.update) {
    actions.push({
      key: 'edit',
      group: 'edit',
      label: $t('common.edit'),
      icon: Edit3,
      href: route('resources.edit', props.resource.id),
    });
  }

  if (props.can.update) {
    actions.push({ key: 'archive', group: 'change', label: $t('archive.archive'), icon: Archive });
  }

  if (props.can.delete) {
    actions.push({
      key: 'delete',
      group: 'delete',
      role: 'delete',
      label: $t('common.delete'),
      icon: Trash2,
      destructive: true,
    });
  }

  return actions;
});

const { copy: copyUrl } = useClipboard({ legacy: true });

const handleAction = async (key: string) => {
  switch (key) {
    case 'reserve':
      if (!hasDraft.value) {
        startWith(props.resource.id);
      } else if (inCart.value > 0) {
        openSheet();
      } else {
        add(props.resource.id);
      }
      break;
    case 'copy-link':
      await copyUrl(window.location.href);
      toast.success($t('common.link_copied'));
      break;
    case 'archive':
      archiveOpen.value = true;
      break;
    case 'delete':
      deleteOpen.value = true;
      break;
  }
};
</script>
