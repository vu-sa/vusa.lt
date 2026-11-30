<template>
  <OverviewPage
    :title="$t('reservations.overview.title')"
    :head-title="`${$t('shell.workspaces.rezervacijos.title')} · ${$t('shell.sections.apzvalga')}`"
    :lead="managesResources ? $t('reservations.overview.lead') : $t('reservations.overview.lead_requester')"
  >
    <template #actions>
      <Button as-child variant="ghost" voice="sentence" class="pointer-coarse:h-11">
        <a :href="rulesHref" target="_blank" rel="noopener noreferrer">
          <Info aria-hidden="true" />
          {{ $t('reservations.overview.rules') }}
        </a>
      </Button>
      <Button as-child variant="outline" voice="sentence" class="pointer-coarse:h-11">
        <Link :href="route('resources.index')">
          <PackageSearch aria-hidden="true" />
          {{ $t('reservations.cart.browse') }}
        </Link>
      </Button>
      <Button as-child variant="brand" class="pointer-coarse:h-11">
        <Link :href="route('reservations.create')">
          <ArrowRight v-if="startedDraft" aria-hidden="true" />
          <Plus v-else aria-hidden="true" />
          {{ startedDraft ? $t('reservations.cart.continue') : $t('Nauja rezervacija') }}
        </Link>
      </Button>
    </template>

    <OverviewNumbers v-if="numbers.length > 0" :numbers :two-columns="!managesResources" />

    <!-- Administrator view: operational queues first in main column, personal bookings in sidebar. -->
    <div
      v-if="managesResources"
      class="grid gap-10 lg:grid-cols-[1.45fr_1fr] lg:gap-14"
      data-slot="reservations-overview-columns"
    >
      <div class="flex min-w-0 flex-col gap-10 lg:gap-12" data-slot="admin-queues-column">
        <Deferred data="overdueForMe">
          <template #fallback>
            <CollectionSkeleton v-if="counts.overdue > 0" :rows="2" />
          </template>
          <ReservationQueueSection
            :title="$t('reservations.overview.overdue_section')"
            :icon="TriangleAlert"
            :count="counts.overdue"
            :reservations="overdueForMe ?? []"
            hide-when-empty
            include-resolve
            show-status
            list-slot="reservations-overdue"
            :href="route('reservations.index', { scope: 'administered', period: 'late' })"
            :href-label="$t('Visos')"
            @decide="openDecision"
          />
        </Deferred>

        <Deferred data="waitingForMe">
          <template #fallback>
            <CollectionSkeleton v-if="counts.waitingForMe > 0" :rows="2" />
          </template>
          <ReservationQueueSection
            :title="$t('reservations.overview.attention')"
            :icon="Inbox"
            :count="counts.waitingForMe"
            :reservations="waitingForMe ?? []"
            :empty-text="$t('reservations.overview.attention_empty')"
            list-slot="reservations-needing-decision"
            :href="route('reservations.index', { scope: 'administered', state: 'created', period: 'open' })"
            :href-label="$t('Visos')"
            @decide="openDecision"
          />
        </Deferred>

        <Deferred data="activeLoansForMe">
          <template #fallback>
            <CollectionSkeleton v-if="counts.activeLoans > 0" :rows="2" />
          </template>
          <ReservationQueueSection
            :title="$t('reservations.overview.active_loans_section')"
            :icon="PackageOpen"
            :count="counts.activeLoans"
            :reservations="activeLoansForMe ?? []"
            :empty-text="$t('reservations.overview.active_loans_empty')"
            show-status
            list-slot="reservations-active-loans"
            :href="route('reservations.index', { scope: 'administered', state: 'reserved,lent', period: 'open' })"
            :href-label="$t('Visos')"
            @decide="openDecision"
          />
        </Deferred>

        <Deferred data="cleanupForMe">
          <template #fallback>
            <CollectionSkeleton v-if="counts.cleanup > 0" :rows="2" />
          </template>
          <ReservationQueueSection
            :title="$t('reservations.overview.cleanup_section')"
            :description="$t('reservations.overview.cleanup_description')"
            :icon="Archive"
            :count="counts.cleanup"
            :reservations="cleanupForMe ?? []"
            hide-when-empty
            include-resolve
            show-status
            list-slot="reservations-cleanup"
            :href="route('reservations.index', { scope: 'administered', period: 'stale' })"
            :href-label="$t('Visos')"
            @decide="openDecision"
          />
        </Deferred>
      </div>

      <aside class="flex min-w-0 flex-col gap-10 lg:gap-12" data-slot="admin-sidebar">
        <ReservationDraftSummary v-if="startedDraft" :draft="startedDraft" variant="home" />

        <Deferred data="myUpcoming">
          <template #fallback>
            <CollectionSkeleton v-if="counts.mine > 0" :rows="2" />
          </template>
          <OverviewSection
            :title="$t('reservations.overview.mine')"
            :icon="CalendarClock"
            :count="counts.mine || undefined"
            variant="home"
            content-ruled
            :empty="(myUpcoming ?? []).length === 0"
            :empty-text="$t('reservations.overview.mine_empty')"
            :href="route('reservations.index', { scope: 'mine' })"
            :href-label="$t('reservations.overview.mine_link')"
          >
            <CollectionRowList
              :items="myUpcoming ?? []"
              :item-key="item => item.id"
              frame="box"
              data-slot="my-reservations"
            >
              <template #default="{ item: reservation }">
                <Link
                  :href="route('reservations.show', reservation.id)"
                  prefetch
                  :class="ROW_LINK_CLASS"
                >
                  <span class="min-w-0 flex-1 space-y-0.5">
                    <span class="block truncate text-sm font-semibold text-foreground">{{ reservation.name }}</span>
                    <span class="block truncate text-xs text-muted-foreground">
                      {{ ownResourceSummary(reservation) }}
                    </span>
                    <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5 pt-0.5 text-xs">
                      <span class="text-muted-foreground">{{ ownPeriodSummary(reservation) }}</span>
                      <StatusText v-if="ownStatusOf(reservation)" :status="ownStatusOf(reservation)!" />
                      <span v-if="isReservationUnresolved(reservation)" class="inline-flex items-center gap-1 font-medium text-status-danger tabular-nums">
                        <TriangleAlert class="size-3 shrink-0" aria-hidden="true" />
                        {{ ownOverdueLabel(reservation) }}
                      </span>
                    </span>
                  </span>
                </Link>
              </template>
            </CollectionRowList>
          </OverviewSection>
        </Deferred>

        <OverviewSection
          :title="$t('reservations.overview.quick_links')"
          :icon="Compass"
          variant="home"
          content-ruled
          data-slot="admin-quick-links"
        >
          <CollectionRowList :items="quickLinks" :item-key="item => item.key" frame="box">
            <template #default="{ item }">
              <Link :href="item.href" prefetch :class="[ROW_LINK_CLASS, 'items-center justify-between']">
                <span class="flex min-w-0 items-center gap-2.5">
                  <component :is="item.icon" class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                  <span class="truncate text-sm font-medium text-foreground">{{ item.label }}</span>
                </span>
                <ArrowRight class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
              </Link>
            </template>
          </CollectionRowList>
        </OverviewSection>
      </aside>
    </div>

    <!-- Requester view: draft & active bookings + category discovery, with a concise 3-step guide. -->
    <div
      v-else
      class="grid gap-10 lg:grid-cols-[1.45fr_1fr] lg:gap-14"
      data-slot="reservations-overview-columns"
    >
      <div class="flex min-w-0 flex-col gap-10 lg:gap-12">
        <ReservationDraftSummary v-if="startedDraft" :draft="startedDraft" variant="home" />

        <Deferred data="myUpcoming">
          <template #fallback>
            <CollectionSkeleton v-if="counts.mine > 0" :rows="2" />
          </template>
          <OverviewSection
            v-if="(myUpcoming ?? []).length > 0"
            :title="$t('reservations.overview.mine')"
            :icon="CalendarClock"
            :count="counts.mine"
            variant="home"
            content-ruled
            :href="route('reservations.index', { scope: 'mine' })"
            :href-label="$t('reservations.overview.mine_link')"
          >
            <CollectionRowList
              :items="myUpcoming ?? []"
              :item-key="item => item.id"
              frame="box"
              data-slot="my-reservations"
            >
              <template #default="{ item: reservation }">
                <Link
                  :href="route('reservations.show', reservation.id)"
                  prefetch
                  :class="ROW_LINK_CLASS"
                >
                  <span class="min-w-0 flex-1 space-y-0.5">
                    <span class="block truncate text-sm font-semibold text-foreground">{{ reservation.name }}</span>
                    <span class="block truncate text-xs text-muted-foreground">
                      {{ ownResourceSummary(reservation) }}
                    </span>
                    <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5 pt-0.5 text-xs">
                      <span class="text-muted-foreground">{{ ownPeriodSummary(reservation) }}</span>
                      <StatusText v-if="ownStatusOf(reservation)" :status="ownStatusOf(reservation)!" />
                      <span v-if="isReservationUnresolved(reservation)" class="inline-flex items-center gap-1 font-medium text-status-danger tabular-nums">
                        <TriangleAlert class="size-3 shrink-0" aria-hidden="true" />
                        {{ ownOverdueLabel(reservation) }}
                      </span>
                    </span>
                  </span>
                </Link>
              </template>
            </CollectionRowList>
          </OverviewSection>
          <EmptyState
            v-else-if="!startedDraft"
            :icon="CalendarClock"
            :title="$t('reservations.overview.requester_empty_title')"
            :description="$t('reservations.overview.requester_empty_description')"
            :action-label="$t('reservations.cart.browse')"
            @action="router.visit(route('resources.index'))"
          />
        </Deferred>

        <ReservationBrowseCategories :categories="browseCategories" />
      </div>

      <aside class="min-w-0" data-slot="requester-guide-sidebar">
        <OverviewSection
          :title="$t('reservations.overview.how_it_works.title')"
          :icon="BookOpen"
          variant="home"
          content-ruled
        >
          <div class="divide-y divide-border/60 rounded-md border border-border">
            <ol class="divide-y divide-border/60">
              <li v-for="(step, index) in howItWorksSteps" :key="step.key" class="flex items-start gap-3 px-4 py-3.5">
                <span class="flex size-6 shrink-0 items-center justify-center border border-border bg-secondary text-xs font-semibold tabular-nums text-foreground">
                  {{ index + 1 }}
                </span>
                <div class="min-w-0">
                  <p class="text-sm font-medium text-foreground">
                    {{ step.title }}
                  </p>
                  <p class="mt-0.5 text-xs text-muted-foreground">
                    {{ step.description }}
                  </p>
                </div>
              </li>
            </ol>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 text-xs">
              <a
                :href="rulesHref"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1 text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand pointer-coarse:min-h-11"
              >
                {{ $t('reservations.dashboard.rules') }}
              </a>
              <Link
                :href="route('reservations.index', { scope: 'mine' })"
                :class="[
                  'inline-flex items-center gap-1 text-muted-foreground underline decoration-border underline-offset-4',
                  'hover:text-foreground hover:decoration-foreground pointer-coarse:min-h-11',
                ]"
              >
                {{ $t('reservations.overview.mine_link') }}
              </Link>
            </div>
          </div>
        </OverviewSection>
      </aside>
    </div>

    <ReservationDecisionDialog
      v-model:open="decisionOpen"
      :decision
      :targets="decisionTargets"
      @done="reload"
    />
  </OverviewPage>
</template>

<script setup lang="ts">
import { Deferred, Link, router, usePage } from '@inertiajs/vue3';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import {
  Archive,
  ArrowRight,
  BookOpen,
  CalendarClock,
  Compass,
  Inbox,
  Info,
  ListChecks,
  PackageOpen,
  PackageSearch,
  Plus,
  TriangleAlert,
} from '@lucide/vue';
import { computed, ref } from 'vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS } from '@/Components/Collection/rowList';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import OverviewNumbers, { type OverviewNumberItem } from '@/Components/Overview/OverviewNumbers.vue';
import { CollectionSkeleton, EmptyState, OverviewSection, StatusText } from '@/Components/Patterns';
import ReservationBrowseCategories from '@/Components/Reservations/ReservationBrowseCategories.vue';
import ReservationDecisionDialog from '@/Components/Reservations/ReservationDecisionDialog.vue';
import ReservationDraftSummary from '@/Components/Reservations/ReservationDraftSummary.vue';
import ReservationQueueSection from '@/Components/Reservations/ReservationQueueSection.vue';
import type {
  BrowseCategoryItem,
  ReservationCart,
  ReservationDecision,
  ReservationTableRow,
} from '@/Components/Reservations/types';
import { Button } from '@/Components/ui/button';
import { useDocsHref } from '@/Composables/useDocsHref';
import { reservationResourceStatuses, type StatusPresentation } from '@/Constants/statusIcons';
import { formatEventDateSpan } from '@/Utils/dateTime';
import {
  getReservationStates,
  isReservationUnresolved,
  reservationDaysUnresolved,
  type DashboardReservation,
} from '@/Utils/ReservationStatus';

const props = withDefaults(defineProps<{
  managesResources: boolean;
  reservationCart: ReservationCart | null;
  browseCategories?: BrowseCategoryItem[];
  counts: {
    waitingForMe: number;
    readyForPickup: number;
    lentOut: number;
    activeLoans: number;
    overdue: number;
    cleanup: number;
    mine: number;
    myOverdue: number;
  };
  overdueForMe?: ReservationTableRow[];
  waitingForMe?: ReservationTableRow[];
  activeLoansForMe?: ReservationTableRow[];
  cleanupForMe?: ReservationTableRow[];
  myUpcoming?: ReservationTableRow[];
}>(), {
  browseCategories: () => [],
  overdueForMe: undefined,
  waitingForMe: undefined,
  activeLoansForMe: undefined,
  cleanupForMe: undefined,
  myUpcoming: undefined,
});

// A draft opened only to browse, with nothing in it yet, is nothing to come back to.
const startedDraft = computed(() => (props.reservationCart && (props.reservationCart.count > 0 || props.reservationCart.name)
  ? props.reservationCart
  : null));

// Every number lands on the filtered list it counts (O17), so the page agrees with the rows.
const numbers = computed<OverviewNumberItem[]>(() => {
  if (!props.managesResources) {
    if (props.counts.mine === 0 && props.counts.myOverdue === 0) {
      return [];
    }

    return [
      {
        key: 'mine',
        label: $t('reservations.overview.numbers.mine'),
        value: props.counts.mine,
        href: route('reservations.index', { scope: 'mine' }),
      },
      {
        key: 'my_overdue',
        label: $t('reservations.overview.numbers.my_overdue'),
        value: props.counts.myOverdue,
        href: route('reservations.index', { scope: 'mine', overdue: 1 }),
        tone: 'danger',
      },
    ];
  }

  return [
    {
      key: 'waiting',
      label: $t('reservations.overview.numbers.waiting'),
      value: props.counts.waitingForMe,
      href: route('reservations.index', { scope: 'administered', state: 'created', period: 'open' }),
      tone: 'attention',
    },
    {
      key: 'ready',
      label: $t('reservations.overview.numbers.ready'),
      value: props.counts.readyForPickup,
      href: route('reservations.index', { scope: 'administered', state: 'reserved', period: 'open' }),
      tone: 'info',
    },
    {
      key: 'lent',
      label: $t('reservations.overview.numbers.lent'),
      value: props.counts.lentOut,
      href: route('reservations.index', { scope: 'administered', state: 'lent' }),
      tone: 'progress',
    },
    {
      key: 'overdue',
      label: $t('reservations.overview.numbers.overdue'),
      value: props.counts.overdue,
      href: route('reservations.index', { scope: 'administered', period: 'late' }),
      tone: 'danger',
    },
  ];
});

const quickLinks = computed(() => [
  {
    key: 'resources',
    label: $t('reservations.overview.all_resources'),
    icon: PackageSearch,
    href: route('resources.index'),
  },
  {
    key: 'all-reservations',
    label: $t('reservations.overview.all_reservations'),
    icon: ListChecks,
    href: route('reservations.index'),
  },
]);

const howItWorksSteps = computed(() => [
  {
    key: 'pick',
    title: $t('reservations.overview.how_it_works.step_1_title'),
    description: $t('reservations.overview.how_it_works.step_1_description'),
  },
  {
    key: 'approve',
    title: $t('reservations.overview.how_it_works.step_2_title'),
    description: $t('reservations.overview.how_it_works.step_2_description'),
  },
  {
    key: 'return',
    title: $t('reservations.overview.how_it_works.step_3_title'),
    description: $t('reservations.overview.how_it_works.step_3_description'),
  },
]);

const page = usePage();
const locale = computed(() => (page.props as { app?: { locale?: string } }).app?.locale ?? 'lt');

function ownPeriodSummary(reservation: DashboardReservation): string {
  return formatEventDateSpan(reservation.start_time, reservation.end_time, { locale: locale.value }).primary;
}

function ownResourceSummary(reservation: DashboardReservation): string {
  const shown = reservation.resources.slice(0, 2).map(resource =>
    resource.pivot.quantity > 1 ? `${resource.name} ×${resource.pivot.quantity}` : resource.name,
  );

  return reservation.resources.length > 2
    ? `${shown.join(', ')} +${reservation.resources.length - 2}`
    : shown.join(', ');
}

function ownStatusOf(reservation: DashboardReservation): StatusPresentation | null {
  const states = getReservationStates(reservation);

  if (states.length === 0) {
    return null;
  }

  return reservationResourceStatuses[states[0]!.state];
}

function ownOverdueLabel(reservation: DashboardReservation): string {
  const days = reservationDaysUnresolved(reservation);

  return days > 0
    ? $tChoice('reservations.unresolved_days', days, { count: String(days) })
    : $t('reservations.record.overdue_today');
}

const rulesHref = useDocsHref('/rezervacijos/rezervacijos#susitarimai');

const decisionOpen = ref(false);
const decision = ref<ReservationDecision>('approved');
const decisionTargets = ref<DashboardReservation[]>([]);

function openDecision(next: ReservationDecision, target: DashboardReservation): void {
  decision.value = next;
  decisionTargets.value = [target];
  decisionOpen.value = true;
}

function reload(): void {
  router.reload({ only: ['counts', 'overdueForMe', 'waitingForMe', 'activeLoansForMe', 'cleanupForMe', 'myUpcoming'] });
}
</script>
