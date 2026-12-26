<template>
  <div>
    <CollectionPage
      :row-actions
      :can-show-table-action="showCartAction"
      :source
      :quick-filters
      collection="resources"
      :title="capitalize($tChoice('entities.resource.model', 2))"
      :lead="$t('reservations.resource.index_lead')"
      default-view="cards"
      :available-views="['cards', 'rows', 'table', 'preview']"
      :item-key="resourceKey"
      :columns
      table-fixed
      :search-placeholder="entityText('search', 'resource')"
      @quick-filter="toggleQuickFilter"
      @row-action="(_item, key) => collectionActions.select(key)"
    >
      <template #actions>
        <Button
          v-if="canReserve"
          variant="outline"
          voice="sentence"
          class="u-touch"
          :title="periodLabel"
          data-testid="resource-availability-period"
          @click="openSheet"
        >
          <CalendarClock aria-hidden="true" />
          {{ period ? formatReservationPeriod(period.start, period.end) : $t('common.choose_time') }}
        </Button>
        <Button v-if="canCreate" as-child variant="brand">
          <Link :href="route('resources.create')">
            <Plus aria-hidden="true" />
            {{ entityText('new', 'resource') }}
          </Link>
        </Button>
      </template>

      <template #card="{ item, actions: recordActions }">
        <!-- The name link stretches over the whole card; the footer controls sit above it. -->
        <article
          :class="[
            'group relative flex h-full flex-col overflow-hidden u-panel transition-colors hover:border-foreground/40',
            'has-[[data-card-link]:focus-visible]:outline-2 has-[[data-card-link]:focus-visible]:outline-offset-2 has-[[data-card-link]:focus-visible]:outline-ring',
          ]"
          data-slot="resource-collection-card"
        >
          <div
            class="flex aspect-[4/3] items-center justify-center overflow-hidden border-b border-border bg-secondary"
          >
            <img
              v-if="item.image_url"
              :src="item.image_url"
              alt=""
              loading="lazy"
              class="size-full object-cover"
            >
            <EntityTypeMark v-else type="resource" size="xl" icon-only />
          </div>

          <div class="flex flex-1 flex-col gap-1.5 p-4">
            <Link
              :href="route('resources.show', item.id)"
              prefetch
              data-card-link
              class="line-clamp-2 text-base font-medium text-foreground outline-none after:absolute after:inset-0 after:content-[''] group-hover:text-brand"
            >
              <SearchMatch :match="matchTitle(nameOf(item), item._searchTitleMatches)" :title="nameOf(item)" />
            </Link>
            <p class="flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-muted-foreground">
              <span v-if="getSearchTranslation(item, 'category_name')"><SearchMatch :match="highlightText(getSearchTranslation(item, 'category_name'), item._searchFieldMatches?.category_name)" :title="getSearchTranslation(item, 'category_name')" /></span>
              <span v-if="item.tenant_shortname">{{ item.tenant_shortname }}</span>
              <span v-if="item.location">{{ item.location }}</span>
            </p>

            <div class="mt-auto flex min-h-11 flex-wrap items-center gap-2 pt-3 pointer-coarse:min-h-14" data-slot="resource-card-footer">
              <StatusBadge v-if="!item.is_reservable" :status="notReservableStatus" />
              <span
                v-else
                class="text-sm tabular-nums"
                :class="isFullyBooked(item) ? 'font-medium text-status-attention' : 'text-muted-foreground'"
                data-slot="resource-availability"
              >{{ availabilityLabel(item) }}</span>
              <div class="relative z-10 ml-auto flex items-center gap-2 empty:hidden">
                <AddToReservationButton
                  v-if="showCartAction(item)"
                  :resource-id="String(item.id)"
                  size="xs"
                  class="pointer-coarse:h-11"
                />
                <CollectionRowActions :actions="recordActions" @select="key => collectionActions.select(key)" />
              </div>
            </div>
          </div>
        </article>
      </template>

      <template #row="{ item, actions: recordActions, view }">
        <CollectionRow :spotlight="item === source?.items.value[0]" :actions="view === 'preview' ? [] : recordActions" class="px-3 py-3 sm:px-4" data-slot="resource-collection-row" @select="key => collectionActions.select(key)">
          <div class="flex min-w-0 items-center gap-2">
            <Link
              :href="route('resources.show', item.id)"
              prefetch
              data-collection-open
              class="flex min-w-0 flex-1 items-center gap-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
            >
              <img
                v-if="item.image_url"
                :src="item.image_url"
                alt=""
                loading="lazy"
                class="size-12 shrink-0 border border-border object-cover"
              >
              <EntityTypeMark v-else type="resource" size="lg" icon-only class="size-12 justify-center" />
              <span class="min-w-0 flex-1">
                <span class="block truncate text-base font-medium text-foreground">
                  <SearchMatch :match="matchTitle(nameOf(item), item._searchTitleMatches)" :title="nameOf(item)" />
                </span>
                <span class="mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-muted-foreground">
                  <template v-for="(part, index) in rowFacts(item)" :key="index">
                    <span v-if="index > 0" aria-hidden="true">·</span>
                    <span><SearchMatch :match="part.match" :title="part.title" /></span>
                  </template>
                </span>
              </span>
            </Link>
            <AddToReservationButton
              v-if="view !== 'preview' && showCartAction(item)"
              :resource-id="String(item.id)"
              size="xs"
              class="pointer-coarse:h-11"
            />
          </div>
          <StatusBadge v-if="view !== 'preview' && !item.is_reservable" :status="notReservableStatus" class="mt-1.5" />
        </CollectionRow>
      </template>

      <template #cell="{ item, column }">
        <Link
          v-if="column.key === 'name'"
          :href="route('resources.show', item.id)"
          prefetch
          class="font-medium hover:text-brand"
        >
          <SearchMatch :match="matchTitle(nameOf(item), item._searchTitleMatches)" :title="nameOf(item)" />
        </Link>
        <template v-else-if="column.key === 'category'">
          <SearchMatch v-if="getSearchTranslation(item, 'category_name')" :match="highlightText(getSearchTranslation(item, 'category_name'), item._searchFieldMatches?.category_name)" :title="getSearchTranslation(item, 'category_name')" />
          <template v-else>
            —
          </template>
        </template>
        <template v-else-if="column.key === 'tenant'">
          {{ item.tenant_shortname ?? '—' }}
        </template>
        <span v-else-if="column.key === 'availability'" class="tabular-nums" :class="isFullyBooked(item) && 'text-status-attention'">
          {{ item.is_reservable ? availabilityLabel(item) : (item.capacity ?? '—') }}
        </span>
        <StatusBadge v-else-if="column.key === 'status' && !item.is_reservable" :status="notReservableStatus" />
        <span v-else-if="column.key === 'created_at' || column.key === 'updated_at'" class="tabular-nums">{{ formatRecordDate(item[column.key]) }}</span>
      </template>

      <template #table-action="{ item }">
        <AddToReservationButton :resource-id="String(item.id)" size="xs" class="pointer-coarse:h-11" />
      </template>

      <template #preview="{ item, actions: recordActions }">
        <ResourcePreview
          :key="item.id"
          :resource="item"
          :availability="availability.get(String(item.id))"
          show-availability-box
          show-upcoming-reservations
          show-managers
          allow-image-lightbox
        >
          <template #actions>
            <AddToReservationButton
              v-if="item.is_reservable && canReserve"
              :resource-id="String(item.id)"
              size="xs"
              class="pointer-coarse:h-11"
              without-draft="reserve"
              :label="$t('reservations.cart.add_to_reservation')"
            />
            <CollectionRowActions :actions="recordActions" layout="preview" full-labels @select="key => collectionActions.select(key)" />
          </template>
        </ResourcePreview>
      </template>

      <template #empty>
        <EmptyState
          mode="empty"
          :icon="ResourceIcon"
          :title="entityText('empty', 'resource')"
          :description="$t('Čia atsiras rezervuojami ištekliai. Pridėk pirmąjį, kad kiti galėtų jį užsisakyti.')"
          :action-label="canCreate ? entityText('new', 'resource') : undefined"
          :action-href="canCreate ? route('resources.create') : undefined"
        />
      </template>
    </CollectionPage>

    <ReservationCartBar />
    <ReservationCartSheet />
    <CollectionConfirmAction :dialog="collectionActions.dialog.value" @confirm="collectionActions.confirm" @cancel="collectionActions.pending.value = null" />
  </div>
</template>

<script setup lang="ts">
import { Trash2, Pencil, CalendarClock, Plus } from '@lucide/vue';
import { Link, usePage } from '@inertiajs/vue3';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { capitalize, computed, onMounted, watch } from 'vue';

import { collectionCopyLinkAction } from '@/Components/Collection/collectionCopyLinkAction';
import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { getSearchTranslation } from '@/Composables/useTranslatedTitle';
import { highlightText, matchTitle } from '@/Search/core/matches';
import SearchMatch from '@/Components/ui/SearchMatch.vue';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import { ResourceIcon } from '@/Components/icons';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState, StatusBadge } from '@/Components/Patterns';
import AddToReservationButton from '@/Components/Reservations/AddToReservationButton.vue';
import ResourcePreview from '@/Components/Reservations/ResourcePreview.vue';
import ReservationCartBar from '@/Components/Reservations/ReservationCartBar.vue';
import ReservationCartSheet from '@/Components/Reservations/ReservationCartSheet.vue';
import { formatReservationPeriod } from '@/Components/Reservations/reservationPeriod';
import type { ReservationCart } from '@/Components/Reservations/types';
import { useReservationCart } from '@/Components/Reservations/useReservationCart';
import { Button } from '@/Components/ui/button';
import { useTypesenseCollectionSource } from '@/Composables/useCollectionSource';
import { notReservableStatus } from '@/Constants/statusIcons';
import { useResourceAvailability } from '@/Search/admin/Composables/useResourceAvailability';
import type { ResourceSearchResult } from '@/Search/core/types';
import { formatRecordDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

const props = defineProps<{
  reservationCart: ReservationCart | null;
  mainTenantId: number | null;
  managedTenantIds: number[];
}>();

const page = usePage();

const canCreate = computed(() => Boolean(page.props.auth?.can?.create?.resource));
const canReserve = computed(() => Boolean(page.props.auth?.can?.create?.reservation));

const source = useTypesenseCollectionSource<ResourceSearchResult>({
  collection: 'resources',
  preserveUrlKeys: ['view', 'item', 'cart'],
  // The facet chip reads "Ar skolinamas: Taip" — name the value as the badge does (U10).
  valueLabel: (field, value) => {
    if (field === 'tenant_id') {
      return page.props.tenants?.find(tenant => String(tenant.id) === value)?.shortname;
    }

    return field === 'is_reservable' ? (value === 'true' ? $t('Rezervuojamas') : $t('Nerezervuojamas')) : undefined;
  },
});

const managedIds = computed(() => props.managedTenantIds.map(String));
const managedActive = computed(() => {
  const selected = source.filters.value.tenant_id;

  return Array.isArray(selected) && selected.length === managedIds.value.length
    && managedIds.value.every(id => selected.map(String).includes(id));
});
const quickFilters = computed<CollectionQuickFilter[]>(() => managedIds.value.length > 0
  ? [{
      id: 'managed',
      label: $t('Mano administruojami'),
      active: managedActive.value,
      spotlight: {
        id: 'managed-resources-v1',
        title: $t('Mano administruojami'),
        description: $t('Rodyk išteklius tų padalinių, kurių rezervacijas administruoji.'),
      },
    }]
  : []);

function toggleQuickFilter(id: string): void {
  if (id === 'managed' && managedIds.value.length > 0) {
    source.setFilter('tenant_id', managedActive.value ? undefined : managedIds.value);
  }
}

const resourceKey = (resource: ResourceSearchResult) => String(resource.id);
const nameOf = (resource: ResourceSearchResult) => getSearchTranslation(resource, 'name') || $t('Be pavadinimo');

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: capitalize($tChoice('entities.resource.model', 1)), sortField: 'name_lt' },
  { key: 'category', label: $t('Kategorija'), class: 'w-44' },
  { key: 'tenant', label: $t('forms.fields.tenant'), class: 'w-32' },
  { key: 'availability', label: $t('reservations.cart.free_column'), class: 'w-32' },
  { key: 'status', label: '', class: 'w-48' },
  { key: 'created_at', label: $t('Sukurta'), class: 'w-36', defaultHidden: true, sortField: 'created_at' },
  { key: 'updated_at', label: $t('Atnaujinta'), class: 'w-36', defaultHidden: true, sortField: 'updated_at' },
]);

// --- Availability: for the cart's period, or right now until one is picked ---------------------

const { period, hasDraft, hasPeriod, openSheet } = useReservationCart();
const showCartAction = (item: ResourceSearchResult) => item.is_reservable && canReserve.value && hasDraft.value;

// Captured once: a "now" that ticked would invalidate the availability cache on every render.
const openedAt = Date.now();
const availabilityRange = computed(() => period.value ?? { start: openedAt, end: openedAt + 60_000 });

const { availability, ensure } = useResourceAvailability(() => availabilityRange.value);

const reservableIds = computed(() => source.items.value.filter(item => item.is_reservable).map(item => String(item.id)));

watch([reservableIds, availabilityRange], ([ids]) => {
  if (canReserve.value && ids.length > 0) {
    void ensure(ids.slice(0, 100));
  }
}, { immediate: true });

const freeOf = (item: ResourceSearchResult) => availability.value.get(String(item.id))?.lowestCapacityAtDateTimeRange;

const isFullyBooked = (item: ResourceSearchResult) => {
  const free = freeOf(item);

  return free !== undefined && free <= 0;
};

const availabilityLabel = (item: ResourceSearchResult) => {
  const free = freeOf(item);

  return free === undefined
    ? $t('reservations.cart.total', { capacity: String(item.capacity ?? '—') })
    : $t('reservations.cart.free_of', { available: String(Math.max(0, free)), capacity: String(item.capacity) });
};

const rowFacts = (item: ResourceSearchResult) => [
  { title: getSearchTranslation(item, 'category_name'), match: item._searchFieldMatches?.category_name },
  { title: item.tenant_shortname },
  { title: item.location },
  { title: item.is_reservable ? availabilityLabel(item) : (item.capacity ? $t('Kiekis: :count', { count: String(item.capacity) }) : undefined) },
].filter(part => Boolean(part.title));

const periodLabel = computed(() => (period.value
  ? $t('reservations.cart.availability_for', { period: formatReservationPeriod(period.value.start, period.value.end) })
  : $t('reservations.cart.availability_now')));

// Notifications and "+ Sukurti" land here with `?cart=open` to continue a started reservation.
onMounted(() => {
  const params = new URLSearchParams(window.location.search);

  if (params.get('cart') !== 'open') {
    return;
  }

  openSheet();
  params.delete('cart');
  const query = params.toString();
  window.history.replaceState(window.history.state, '', `${window.location.pathname}${query ? `?${query}` : ''}`);
});
const rowActions = (item: ResourceSearchResult): AdminRecordAction[] => [
  collectionCopyLinkAction(route('resources.show', item.id)),
  ...(rowAbilities.can(item.id, 'update') ? [{ key: 'edit', label: $t('common.edit'), icon: Pencil, role: 'edit' as const, href: route('resources.edit', item.id) }] : []),
  ...(rowAbilities.can(item.id, 'delete') ? [{ key: `delete:${item.id}:${nameOf(item)}`, label: $t('common.delete'), icon: Trash2, destructive: true }] : []),
];

const rowAbilities = useRowAbilities('resources', () => source.items.value.map(item => item.id));
const collectionActions = useCollectionRecordActions({
  source,
  routePrefix: 'resources',
  onMutated: id => rowAbilities.invalidate([id]),
});
</script>
