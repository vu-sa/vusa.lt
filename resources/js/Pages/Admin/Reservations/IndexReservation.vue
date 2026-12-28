<template>
  <CollectionPage
    v-model:selection="selectedIds"
    :create-action
    :row-actions="actionsFor"
    :source
    collection="reservations"
    :title="$t('Rezervacijos')"
    default-view="table"
    :item-key="reservationKey"
    :columns
    record-dates
    table-fixed
    :selectable="managesResources || canMergeAny"
    :can-select
    :quick-filters
    :search-placeholder="entityText('search', 'reservation')"
    @row-action="(item, key) => openDecision(key as ReservationDecision, item)"
    @quick-filter="toggleQuickFilter"
  >
    <template #row="{ item, actions, view }">
      <CollectionRow
        :actions="view === 'preview' ? [] : actions"
        class="px-3 py-3 sm:px-4"
        @select="(key) => openDecision(key as ReservationDecision, item)"
      >
        <div class="grid min-w-0 gap-y-1.5 sm:grid-cols-[minmax(0,1fr)_auto] sm:gap-x-4">
          <CollectionPrimaryCell :title="item.name" :href="route('reservations.show', item.id)" />
          <div
            v-if="view !== 'preview'"
            class="sm:col-start-2 sm:row-span-2 sm:row-start-1 sm:self-center"
          >
            <ReservationStateSummary :states="statesOf(item)" :unresolved="isUnresolved(item)" />
          </div>
          <div class="min-w-0 sm:col-start-1">
            <ReservationResourceChips
              v-if="view !== 'preview'"
              :resources="item.resources"
              :muted-foreign="isAdministrator(item)"
            />
            <p class="mt-1 flex items-center gap-1.5 text-sm text-muted-foreground tabular-nums">
              <Calendar class="size-4 shrink-0" aria-hidden="true" />
              {{ reservationPeriod(item) }}
            </p>
          </div>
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
          <span class="max-w-28 truncate text-sm">{{ item.users[0].name }}</span>
        </template>
        <span v-else class="text-sm text-muted-foreground">—</span>
      </div>
      <ReservationResourceChips
        v-else-if="column.key === 'resources'"
        :resources="item.resources"
        :muted-foreign="isAdministrator(item)"
      />
      <ReservationPeriod
        v-else-if="column.key === 'period'"
        :start-time="item.start_time"
        :end-time="item.end_time"
      />
      <ReservationStateSummary
        v-else-if="column.key === 'status'"
        :states="statesOf(item)"
        :unresolved="isUnresolved(item)"
      />
    </template>

    <template #preview="{ item, actions }">
      <ReservationPreview :key="item.id" :reservation="item">
        <template #actions>
          <CollectionRowActions
            :actions
            layout="preview"
            full-labels
            class="flex-wrap"
            @select="(key) => openDecision(key as ReservationDecision, item)"
          />
        </template>
      </ReservationPreview>
    </template>

    <template #empty>
      <EmptyState
        :mode="isFiltered ? 'no-results' : 'empty'"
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
          v-if="
            selectedReservations.some(
              (reservation) => getRejectablePivotIds(reservation).length > 0,
            )
          "
          variant="outline"
          size="sm"
          voice="sentence"
          @click="openDecision('rejected', selectedReservations)"
        >
          <X aria-hidden="true" />
          {{ $t('reservations.actions.reject') }}
        </Button>
        <Button
          v-if="
            selectedReservations.some(
              (reservation) => getUncollectedPivotIds(reservation).length > 0,
            )
          "
          variant="outline"
          size="sm"
          voice="sentence"
          @click="openDecision('not_collected', selectedReservations)"
        >
          <PackageX aria-hidden="true" />
          {{ $t('reservations.actions.not_collected') }}
        </Button>
        <Button
          variant="outline"
          size="sm"
          voice="sentence"
          @click="openDecision('resolved', selectedReservations)"
        >
          <CheckCheck aria-hidden="true" />
          {{ $t('reservations.actions.resolve') }}
        </Button>
      </template>
      <Button
        v-if="validMergeSelection || (canMerge && selectedReservations.length === 0)"
        :disabled="!validMergeSelection"
        variant="outline"
        size="sm"
        voice="sentence"
        data-testid="merge-selected"
        @click="openMerge"
      >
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
import { router, usePage } from '@inertiajs/vue3';
import { ArrowRight, Calendar, Check, CheckCheck, Merge, PackageX, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import UsersAvatarGroup from '@/Components/Avatars/UsersAvatarGroup.vue';
import { collectionCopyLinkAction } from '@/Components/Collection/collectionCopyLinkAction';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionCreateAction } from '@/Components/Collection/CollectionTitleBand.vue';
import type { CollectionColumn, CollectionQuickFilter } from '@/Components/Collection/types';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import type { MergeRecord } from '@/Components/Merge/MergeRecordsDialog.vue';
import { EmptyState } from '@/Components/Patterns';
import ReservationDecisionDialog from '@/Components/Reservations/ReservationDecisionDialog.vue';
import ReservationMergeDialog from '@/Components/Reservations/ReservationMergeDialog.vue';
import ReservationPeriod from '@/Components/Reservations/ReservationPeriod.vue';
import ReservationPreview from '@/Components/Reservations/ReservationPreview.vue';
import ReservationResourceChips from '@/Components/Reservations/ReservationResourceChips.vue';
import { reservationRowActions } from '@/Components/Reservations/reservationRowActions';
import ReservationStateSummary from '@/Components/Reservations/ReservationStateSummary.vue';
import type { ReservationDecision, ReservationTableRow } from '@/Components/Reservations/types';
import { useReservationCart } from '@/Components/Reservations/useReservationCart';
import { Button } from '@/Components/ui/button';
import { useAdminNavigation } from '@/Composables/useAdminNavigation';
import {
  useDatabaseCollectionSource,
  type DatabaseFacetDefinition,
} from '@/Composables/useCollectionSource';
import { formatEventDateSpan } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import {
  getPrimaryAction,
  getReservationStates,
  getRejectablePivotIds,
  getUncollectedPivotIds,
  isReservationSelectable,
  isReservationUnresolved,
  type DashboardReservation,
} from '@/Utils/ReservationStatus';
import { capitalize } from '@/Utils/String';

const actionsFor = (reservation: DashboardReservation) => {
  const actions = reservationRowActions(reservation);
  const hasDecision = actions.some((action) => action.primary);

  return [
    ...actions.map((action) =>
      action.role === 'open' ? { ...action, primary: !hasDecision, menuOnly: hasDecision } : action,
    ),
    collectionCopyLinkAction(route('reservations.show', reservation.id)),
  ];
};

const props = defineProps<{
  reservations: {
    data: ReservationTableRow[];
    meta: {
      total: number;
      per_page: number;
      current_page: number;
      last_page: number;
      from: number | null;
      to: number | null;
    };
  };
  managesResources?: boolean;
  /** No list permission: every row is already the user's own, so "Mano rezervacijos" filters nothing. */
  onlyOwn?: boolean;
}>();

const page = usePage();
const canCreate = computed(() => Boolean(page.props.auth?.can?.create?.reservation));

const { items: cartItems } = useReservationCart();
const createAction = computed<CollectionCreateAction | undefined>(() => {
  if (!canCreate.value) return undefined;

  const href = route('reservations.create');
  return cartItems.value.length > 0
    ? {
        label: $t('reservations.cart.continue_with_count', {
          count: String(cartItems.value.length),
        }),
        href,
        icon: ArrowRight,
        showLabelOnPhone: true,
      }
    : { label: entityText('new', 'reservation'), href };
});
const selectedIds = ref<string[]>([]);

const STATES = ['created', 'reserved', 'lent', 'returned', 'rejected', 'cancelled'] as const;

const facets = computed<DatabaseFacetDefinition[]>(() => [
  ...(props.onlyOwn
    ? []
    : [
        {
          field: 'scope',
          label: $t('Rodyti'),
          single: true,
          values: [
            { value: 'mine', label: $t('Mano rezervacijos') },
            ...(props.managesResources
              ? [{ value: 'administered', label: $t('Administruoju') }]
              : []),
          ],
        },
      ]),
  {
    field: 'state',
    label: $t('Būsena'),
    values: STATES.map((state) => ({
      value: state,
      label: capitalize($t(`reservations.status.${state}`)),
    })),
  },
  {
    field: 'overdue',
    label: $t('Terminas'),
    single: true,
    values: [{ value: '1', label: $t('reservations.period_filter.ended') }],
  },
  {
    field: 'period',
    label: $t('reservations.period_filter.label'),
    single: true,
    values: ['open', 'late', 'stale'].map((value) => ({
      value,
      label: $t(`reservations.period_filter.${value}`),
    })),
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
  { key: 'requester', label: $t('Prašytojas'), class: 'w-44' },
  { key: 'resources', label: $t('Ištekliai'), class: 'w-44' },
  { key: 'period', label: $t('Laikas'), class: 'w-40', sortField: 'start_time' },
  { key: 'status', label: $t('Būsena'), class: 'w-36' },
]);

// --- Quick filters: the URL state an overview number links to ---------------------------------

const asList = (value: unknown): string[] =>
  Array.isArray(value) ? value.map(String) : value ? [String(value)] : [];

const quickFilters = computed<CollectionQuickFilter[]>(() => {
  const filters = source.filters.value;
  const scope = asList(filters.scope);
  const states = asList(filters.state);

  return [
    ...(props.managesResources
      ? [
          {
            id: 'waiting',
            label: $t('Laukia sprendimo'),
            active:
              scope.includes('administered') && states.length === 1 && states[0] === 'created',
          },
        ]
      : []),
    ...(props.onlyOwn
      ? []
      : [{ id: 'mine', label: $t('Mano rezervacijos'), active: scope.includes('mine') }]),
    ...(props.managesResources
      ? [
          {
            id: 'administered',
            label: $t('Administruoju'),
            active: scope.includes('administered') && states.length === 0,
          },
        ]
      : []),
  ];
});

function toggleQuickFilter(id: string): void {
  const active = quickFilters.value.find((filter) => filter.id === id)?.active ?? false;

  if (id === 'waiting') {
    source.setFilter('scope', active ? undefined : 'administered');
    source.setFilter('state', active ? undefined : ['created']);
  } else {
    source.setFilter('state', undefined);
    source.toggleFilter('scope', id);
  }
}

const isFiltered = computed(
  () => source.query.value.trim() !== '' || source.activeFilterCount.value > 0,
);

// --- Row presentation ---------------------------------------------------------------------------

const reservationKey = (reservation: DashboardReservation) => String(reservation.id);
function reservationPeriod(reservation: DashboardReservation): string {
  const { primary, secondary } = formatEventDateSpan(reservation.start_time, reservation.end_time, {
    locale: page.props.app?.locale ?? 'lt',
  });

  return [primary, secondary].filter(Boolean).join(' · ');
}

/** An administrator's row is scoped to the items they manage; a requester sees the whole reservation. */
const isAdministrator = (reservation: DashboardReservation) =>
  reservation.resources.some((resource) => resource.pivot.approvable);
const statesOf = (reservation: DashboardReservation) =>
  getReservationStates(reservation, { approvableOnly: isAdministrator(reservation) });
const isUnresolved = (reservation: DashboardReservation) =>
  isReservationUnresolved(reservation, { approvableOnly: isAdministrator(reservation) });

// --- Selection and decisions ---------------------------------------------------------------------

const selectedReservations = computed(() =>
  source.items.value.filter(
    (reservation) =>
      selectedIds.value.includes(reservationKey(reservation)) &&
      isReservationSelectable(reservation),
  ),
);

const { hasCollectionAction } = useAdminNavigation();
const canMerge = computed(() => hasCollectionAction('reservations.index', 'merge'));
/** A row that may only be kept needs another one that may be merged into it. */
const isMergeable = (reservation: ReservationTableRow) =>
  canMerge.value &&
  Boolean(
    reservation.merge?.remove ||
    (reservation.merge?.keep &&
      source.items.value.some((other) => other.id !== reservation.id && other.merge?.remove)),
  );
const canMergeAny = computed(() => source.items.value.some(isMergeable));
const mergeRecords = ref<MergeRecord[]>([]);
const mergeKeepableIds = ref<string[]>([]);
const mergeSelection = computed(() =>
  source.items.value.filter((item) => selectedIds.value.includes(reservationKey(item))),
);
const eligibleKeepers = computed(() =>
  mergeSelection.value.filter(
    (target) =>
      target.merge?.keep &&
      mergeSelection.value.every((source) => source.id === target.id || source.merge?.remove),
  ),
);
const validMergeSelection = computed(
  () =>
    canMerge.value &&
    (mergeSelection.value.length === 1
      ? Boolean(mergeSelection.value[0]?.merge?.remove)
      : mergeSelection.value.length <= 21 && eligibleKeepers.value.length > 0),
);

function canSelect(reservation: ReservationTableRow): boolean {
  return isReservationSelectable(reservation) || isMergeable(reservation);
}

function openMerge(): void {
  if (!validMergeSelection.value) return;
  mergeKeepableIds.value = eligibleKeepers.value.map(reservationKey);
  mergeRecords.value = mergeSelection.value.map((reservation) => ({
    id: reservationKey(reservation),
    label: reservation.name,
    context: reservationPeriod(reservation),
    photos: reservation.resources.flatMap((resource) => resource.image_url ?? []),
  }));
}

function onMerged(): void {
  mergeRecords.value = [];
  selectedIds.value = [];
  source.refresh();
}

const decisionOpen = ref(false);
const decision = ref<ReservationDecision>('approved');
const selectedDecisions = computed(
  () => new Set(selectedReservations.value.map((row) => getPrimaryAction(row)?.decision)),
);
const decisionTargets = ref<DashboardReservation[]>([]);

function openDecision(
  next: ReservationDecision,
  target: DashboardReservation | DashboardReservation[],
): void {
  decision.value = next;
  decisionTargets.value = Array.isArray(target) ? target : [target];
  decisionOpen.value = true;
}

function onDecided(): void {
  selectedIds.value = [];
  source.refresh();
}
</script>
