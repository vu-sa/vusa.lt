<template>
  <CollectionPage
    v-model:selection="selectedIds"
    :row-actions="actionsFor"
    :source
    collection="reservations"
    :title="$t('Rezervacijos')"
    default-view="table"
    :item-key="reservationKey"
    :columns
    table-fixed
    :selectable="managesResources || canMergeAny"
    :can-select
    :quick-filters
    :search-placeholder="entityText('search', 'reservation')"
    @row-action="(item, key) => openDecision(key as ReservationDecision, item)"
    @quick-filter="toggleQuickFilter"
  >
    <template #actions>
      <Button v-if="canCreate" as-child variant="brand">
        <Link v-if="cartItems.length > 0" :href="route('reservations.create')">
          <ArrowRight aria-hidden="true" />
          {{ $t('reservations.cart.continue_with_count', { count: String(cartItems.length) }) }}
        </Link>
        <Link v-else :href="route('reservations.create')">
          <Plus aria-hidden="true" />
          {{ entityText('new', 'reservation') }}
        </Link>
      </Button>
    </template>

    <template #row="{ item, actions, view }">
      <CollectionRow
        :spotlight="item === source?.items.value[0]"
        :actions="view === 'preview' ? [] : actions"
        class="px-3 py-3 sm:px-4"
        @select="key => openDecision(key as ReservationDecision, item)"
      >
        <div class="min-w-0 flex-1">
          <div class="flex items-start justify-between gap-3">
            <CollectionPrimaryCell :title="item.name" :href="route('reservations.show', item.id)" />
            <ReservationStateSummary v-if="view !== 'preview'" :states="statesOf(item)" :unresolved="isUnresolved(item)" class="shrink-0" />
          </div>
          <ReservationResourceChips v-if="view !== 'preview'" class="mt-1.5" :resources="item.resources" :muted-foreign="isAdministrator(item)" />
          <p class="mt-1.5 text-sm tabular-nums text-muted-foreground">
            {{ reservationPeriod(item) }}
          </p>
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell
        v-if="column.key === 'name'"
        :title="item.name"
        :title-lines="2"
        :href="route('reservations.show', item.id)"
      />
      <div v-else-if="column.key === 'requester'" class="flex items-center gap-2">
        <template v-if="item.users?.length">
          <UsersAvatarGroup :users="item.users" :size="24" :max="2" />
          <span class="max-w-30 truncate text-sm">{{ item.users[0].name }}</span>
        </template>
        <span v-else class="text-sm text-muted-foreground">—</span>
      </div>
      <ReservationResourceChips
        v-else-if="column.key === 'resources'"
        :resources="item.resources"
        :muted-foreign="isAdministrator(item)"
      />
      <ReservationPeriod v-else-if="column.key === 'period'" :start-time="item.start_time" :end-time="item.end_time" />
      <ReservationStateSummary
        v-else-if="column.key === 'status'"
        :states="statesOf(item)"
        :unresolved="isUnresolved(item)"
      />
      <span v-else-if="column.key === 'created_at' || column.key === 'updated_at'" class="tabular-nums">{{ formatRecordDate(item[column.key]) }}</span>
    </template>

    <template #preview="{ item, actions }">
      <ReservationPreview :key="item.id" :reservation="item">
        <template #actions>
          <CollectionRowActions :actions layout="preview" full-labels class="flex-wrap" @select="key => openDecision(key as ReservationDecision, item)" />
        </template>
      </ReservationPreview>
    </template>

    <template #empty>
      <EmptyState
        :mode="isFiltered ? 'no-results' : 'empty'"
        :icon="ReservationIcon"
        :title="entityText('empty', 'reservation')"
        :description="$t('reservations.resource.reservations_empty')"
        :action-label="canCreate ? entityText('new', 'reservation') : undefined"
        @action="router.visit(route('reservations.create'))"
      />
    </template>
    <template #bulk-actions>
      <template v-if="selectedReservations.length > 0">
        <Button
          v-if="selectedDecisions.has('approved')"
          variant="brand"
          size="sm"
          voice="sentence"
          @click="openDecision('approved', selectedReservations)"
        >
          <Check aria-hidden="true" />
          {{ $t('reservations.actions.approve') }}
        </Button>
        <Button
          v-if="selectedReservations.some(reservation => getRejectablePivotIds(reservation).length > 0)"
          variant="outline"
          size="sm"
          voice="sentence"
          @click="openDecision('rejected', selectedReservations)"
        >
          <X aria-hidden="true" />
          {{ $t('reservations.actions.reject') }}
        </Button>
        <Button
          v-if="selectedReservations.some(reservation => getUncollectedPivotIds(reservation).length > 0)"
          variant="outline"
          size="sm"
          voice="sentence"
          @click="openDecision('not_collected', selectedReservations)"
        >
          <PackageX aria-hidden="true" />
          {{ $t('reservations.actions.not_collected') }}
        </Button>
        <Button variant="outline" size="sm" voice="sentence" @click="openDecision('resolved', selectedReservations)">
          <CheckCheck aria-hidden="true" />
          {{ $t('reservations.actions.resolve') }}
        </Button>
      </template>
      <Button v-if="validMergeSelection || (canMerge && selectedReservations.length === 0)"
        :disabled="!validMergeSelection" variant="outline" size="sm" voice="sentence" data-testid="merge-selected" @click="openMerge">
        <Merge aria-hidden="true" />
        {{ $t('common.merge') }}
      </Button>
    </template>
  </CollectionPage>

  <ReservationMergeDialog
    v-if="mergeRecords.length"
    :records="mergeRecords"
    :keepable-ids="mergeKeepableIds"
    @close="mergeRecords = []"
    @merged="onMerged"
  />
  <ReservationDecisionDialog
    v-model:open="decisionOpen"
    :decision
    :targets="decisionTargets"
    @done="onDecided"
  />
</template>

<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ArrowRight, Check, CheckCheck, Merge, PackageX, Plus, X } from '@lucide/vue';
import { computed, ref } from 'vue';

import { collectionCopyLinkAction } from '@/Components/Collection/collectionCopyLinkAction';
import UsersAvatarGroup from '@/Components/Avatars/UsersAvatarGroup.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState } from '@/Components/Patterns';
import type { MergeRecord } from '@/Components/Merge/MergeRecordsDialog.vue';
import ReservationMergeDialog from '@/Components/Reservations/ReservationMergeDialog.vue';
import ReservationDecisionDialog from '@/Components/Reservations/ReservationDecisionDialog.vue';
import ReservationPreview from '@/Components/Reservations/ReservationPreview.vue';
import ReservationResourceChips from '@/Components/Reservations/ReservationResourceChips.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import { reservationRowActions } from '@/Components/Reservations/reservationRowActions';
import type { ReservationDecision, ReservationTableRow } from '@/Components/Reservations/types';
import { useReservationCart } from '@/Components/Reservations/useReservationCart';
import ReservationPeriod from '@/Components/Reservations/ReservationPeriod.vue';
import ReservationStateSummary from '@/Components/Reservations/ReservationStateSummary.vue';
import { Button } from '@/Components/ui/button';
import { ReservationIcon } from '@/Components/icons';
import { useAdminNavigation } from '@/Composables/useAdminNavigation';
import { useDatabaseCollectionSource, type DatabaseFacetDefinition } from '@/Composables/useCollectionSource';
import { formatRecordDate, formatDate } from '@/Utils/dateTime';
import { capitalize } from '@/Utils/String';
import {
  getPrimaryAction,
  getReservationStates,
  getRejectablePivotIds,
  getUncollectedPivotIds,
  isReservationSelectable,
  isReservationUnresolved,
  type DashboardReservation,
} from '@/Utils/ReservationStatus';
import { entityText } from '@/Utils/entityText';

const actionsFor = (reservation: DashboardReservation) => {
  const actions = reservationRowActions(reservation);
  const hasDecision = actions.some(action => action.primary);

  return [
    ...actions.map(action => action.role === 'open'
      ? { ...action, primary: !hasDecision, menuOnly: hasDecision }
      : action),
    collectionCopyLinkAction(route('reservations.show', reservation.id)),
  ];
};

const props = defineProps<{
  reservations: {
    data: ReservationTableRow[];
    meta: { total: number; per_page: number; current_page: number; last_page: number; from: number | null; to: number | null };
  };
  managesResources?: boolean;
  /** No list permission: every row is already the user's own, so "Mano rezervacijos" filters nothing. */
  onlyOwn?: boolean;
}>();

const canCreate = computed(() => Boolean(usePage().props.auth?.can?.create?.reservation));

const { items: cartItems } = useReservationCart();
const selectedIds = ref<string[]>([]);

const STATES = ['created', 'reserved', 'lent', 'returned', 'rejected', 'cancelled'] as const;

const facets = computed<DatabaseFacetDefinition[]>(() => [
  ...(props.onlyOwn
    ? []
    : [{
        field: 'scope',
        label: $t('Rodyti'),
        single: true,
        values: [
          { value: 'mine', label: $t('Mano rezervacijos') },
          ...(props.managesResources ? [{ value: 'administered', label: $t('Administruoju') }] : []),
        ],
      }]),
  {
    field: 'state',
    label: $t('Būsena'),
    values: STATES.map(state => ({ value: state, label: capitalize($t(`reservations.status.${state}`)) })),
  },
  { field: 'overdue', label: $t('Terminas'), single: true, values: [{ value: '1', label: $t('reservations.period_filter.ended') }] },
  {
    field: 'period',
    label: $t('reservations.period_filter.label'),
    single: true,
    values: ['open', 'late', 'stale'].map(value => ({ value, label: $t(`reservations.period_filter.${value}`) })),
  },
]);

const source = useDatabaseCollectionSource<ReservationTableRow>({
  endpoint: route('api.v1.admin.reservations.index'),
  initial: {
    items: props.reservations.data,
    total: props.reservations.meta.total,
    perPage: props.reservations.meta.per_page,
    currentPage: props.reservations.meta.current_page,
    lastPage: props.reservations.meta.last_page,
  },
  defaultSort: 'start_time:desc',
  sortOptions: () => [
    { value: 'start_time:desc', label: $t('Naujausios pirmiausia') },
    { value: 'start_time:asc', label: $t('Anksčiausios pirmiausia') },
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)') },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)') },
    { value: 'created_at:desc', label: $t('Naujausios sukurtos') },
    { value: 'created_at:asc', label: $t('Seniausios pirmiausia') },
    { value: 'updated_at:desc', label: $t('Paskutiniai atnaujinti') },
    { value: 'updated_at:asc', label: $t('Seniausios atnaujintos') },
  ],
  facets,
});

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('Rezervacija'), sortField: 'name' },
  { key: 'requester', label: $t('Prašytojas'), class: 'w-48' },
  { key: 'resources', label: $t('Ištekliai'), class: 'w-72' },
  { key: 'period', label: $t('Laikas'), class: 'w-40', sortField: 'start_time' },
  { key: 'status', label: $t('Būsena'), class: 'w-36' },
  { key: 'created_at', label: $t('Sukurta'), class: 'w-36', defaultHidden: true, sortField: 'created_at' },
  { key: 'updated_at', label: $t('Atnaujinta'), class: 'w-36', defaultHidden: true, sortField: 'updated_at' },
]);

// --- Quick filters: the URL state an overview number links to ---------------------------------

const asList = (value: unknown): string[] => (Array.isArray(value) ? value.map(String) : value ? [String(value)] : []);

const quickFilters = computed<CollectionQuickFilter[]>(() => {
  const filters = source.filters.value;
  const scope = asList(filters.scope);
  const states = asList(filters.state);

  return [
    ...(props.managesResources
      ? [{
          id: 'waiting',
          label: $t('Laukia sprendimo'),
          active: scope.includes('administered') && states.length === 1 && states[0] === 'created',
        }]
      : []),
    ...(props.onlyOwn ? [] : [{ id: 'mine', label: $t('Mano rezervacijos'), active: scope.includes('mine') }]),
    ...(props.managesResources
      ? [{ id: 'administered', label: $t('Administruoju'), active: scope.includes('administered') && states.length === 0 }]
      : []),
  ];
});

function toggleQuickFilter(id: string): void {
  const active = quickFilters.value.find(filter => filter.id === id)?.active ?? false;

  if (id === 'waiting') {
    source.setFilter('scope', active ? undefined : 'administered');
    source.setFilter('state', active ? undefined : ['created']);
  }
  else {
    source.setFilter('state', undefined);
    source.toggleFilter('scope', id);
  }
}

const isFiltered = computed(() => source.query.value.trim() !== '' || source.activeFilterCount.value > 0);

// --- Row presentation ---------------------------------------------------------------------------

const reservationKey = (reservation: DashboardReservation) => String(reservation.id);
const reservationPeriod = (reservation: DashboardReservation) => `${formatDate(new Date(reservation.start_time))} – ${formatDate(new Date(reservation.end_time))}`;

/** An administrator's row is scoped to the items they manage; a requester sees the whole reservation. */
const isAdministrator = (reservation: DashboardReservation) => reservation.resources.some(resource => resource.pivot.approvable);
const statesOf = (reservation: DashboardReservation) => getReservationStates(reservation, { approvableOnly: isAdministrator(reservation) });
const isUnresolved = (reservation: DashboardReservation) => isReservationUnresolved(reservation, { approvableOnly: isAdministrator(reservation) });

// --- Selection and decisions ---------------------------------------------------------------------

const selectedReservations = computed(() =>
  source.items.value.filter(reservation => selectedIds.value.includes(reservationKey(reservation)) && isReservationSelectable(reservation)));

const { hasCollectionAction } = useAdminNavigation();
const canMerge = computed(() => hasCollectionAction('reservations.index', 'merge'));
/** A row that may only be kept needs another one that may be merged into it. */
const isMergeable = (reservation: ReservationTableRow) => canMerge.value && Boolean(reservation.merge?.remove
  || (reservation.merge?.keep && source.items.value.some(other => other.id !== reservation.id && other.merge?.remove)));
const canMergeAny = computed(() => source.items.value.some(isMergeable));
const mergeRecords = ref<MergeRecord[]>([]);
const mergeKeepableIds = ref<string[]>([]);
const mergeSelection = computed(() => source.items.value.filter(item => selectedIds.value.includes(reservationKey(item))));
const eligibleKeepers = computed(() => mergeSelection.value.filter(target =>
  target.merge?.keep && mergeSelection.value.every(source => source.id === target.id || source.merge?.remove)));
const validMergeSelection = computed(() => canMerge.value && (mergeSelection.value.length === 1
  ? Boolean(mergeSelection.value[0]?.merge?.remove)
  : mergeSelection.value.length <= 21 && eligibleKeepers.value.length > 0));

function canSelect(reservation: ReservationTableRow): boolean {
  return isReservationSelectable(reservation) || isMergeable(reservation);
}

function openMerge(): void {
  if (!validMergeSelection.value) return;
  mergeKeepableIds.value = eligibleKeepers.value.map(reservationKey);
  mergeRecords.value = mergeSelection.value.map(reservation => ({
    id: reservationKey(reservation),
    label: reservation.name,
    context: reservationPeriod(reservation),
    photos: reservation.resources.flatMap(resource => resource.image_url ?? []),
  }));
}

function onMerged(): void {
  mergeRecords.value = [];
  selectedIds.value = [];
  source.refresh();
}

const decisionOpen = ref(false);
const decision = ref<ReservationDecision>('approved');
const selectedDecisions = computed(() => new Set(selectedReservations.value.map(row => getPrimaryAction(row)?.decision)));
const decisionTargets = ref<DashboardReservation[]>([]);

function openDecision(next: ReservationDecision, target: DashboardReservation | DashboardReservation[]): void {
  decision.value = next;
  decisionTargets.value = Array.isArray(target) ? target : [target];
  decisionOpen.value = true;
}

function onDecided(): void {
  selectedIds.value = [];
  source.refresh();
}
</script>
