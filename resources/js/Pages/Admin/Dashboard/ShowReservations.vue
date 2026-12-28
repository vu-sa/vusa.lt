<template>
  <OverviewPage
    :eyebrow="$t('shell.workspaces.rezervacijos.title')"
    :title="$t('reservations.overview.title')"
    :head-title="`${$t('shell.workspaces.rezervacijos.title')} · ${$t('reservations.overview.title')}`"
  >
    <template #actions>
      <Button as-child variant="ghost" voice="sentence">
        <a :href="rulesHref" target="_blank" rel="noopener noreferrer">
          <Info aria-hidden="true" />
          {{ $t('reservations.overview.rules') }}
        </a>
      </Button>
      <Button as-child variant="outline" voice="sentence">
        <Link :href="route('resources.index')">
          <PackageSearch aria-hidden="true" />
          {{ $t('reservations.cart.browse') }}
        </Link>
      </Button>
      <Button as-child variant="brand">
        <Link :href="route('reservations.create')">
          <ArrowRight v-if="startedDraft" aria-hidden="true" />
          <Plus v-else aria-hidden="true" />
          {{ startedDraft ? $t('reservations.cart.continue') : entityText('new', 'reservation') }}
        </Link>
      </Button>
    </template>

    <template v-if="managesResources">
      <ReservationDraftSummary v-if="startedDraft" :draft="startedDraft" />

      <Deferred v-for="queue in queues" :key="queue.key" :data="queue.key">
        <template #fallback>
          <CollectionSkeleton v-if="counts[queue.key] > 0" :rows="2" />
        </template>
        <ReservationStepQueue
          :title="queue.title"
          :description="queue.description"
          :icon="queue.icon"
          :count="counts[queue.key]"
          :reservations="props[queue.key] ?? []"
          :empty-text="queue.emptyText"
          :hide-when-empty="!queue.emptyText"
          :href="queue.href"
          :href-label="$t('Visos')"
          :list-slot="`reservations-${queue.key}`"
          @decide="openDecision"
        />
      </Deferred>

      <Deferred data="myUpcoming">
        <template #fallback>
          <CollectionSkeleton v-if="counts.mine > 0" :rows="2" />
        </template>
        <ReservationStepQueue
          perspective="mine"
          :title="$t('reservations.overview.mine')"
          :icon="CalendarClock"
          :count="counts.mine"
          :reservations="myUpcoming ?? []"
          :empty-text="$t('reservations.overview.mine_empty')"
          :href="myUnfinishedHref"
          :href-label="$t('Visos')"
          list-slot="my-reservations"
          @decide="openDecision"
        />
      </Deferred>
    </template>

    <!-- Requester view: their bookings and what they can borrow, with a concise 3-step guide. -->
    <div
      v-else
      class="grid gap-10 lg:grid-cols-[1.45fr_1fr] lg:gap-14"
      data-slot="reservations-overview-columns"
    >
      <div class="flex min-w-0 flex-col gap-10 lg:gap-12">
        <ReservationDraftSummary v-if="startedDraft" :draft="startedDraft" />

        <Deferred data="myUpcoming">
          <template #fallback>
            <CollectionSkeleton v-if="counts.mine > 0" :rows="2" />
          </template>
          <ReservationStepQueue
            v-if="(myUpcoming ?? []).length > 0"
            perspective="mine"
            :title="$t('reservations.overview.mine')"
            :icon="CalendarClock"
            :count="counts.mine"
            :reservations="myUpcoming ?? []"
            :href="myUnfinishedHref"
            :href-label="$t('Visos')"
            list-slot="my-reservations"
            @decide="openDecision"
          />
          <OverviewSection v-else-if="!startedDraft" :title="$t('reservations.overview.mine')">
            <EmptyState
              :title="$t('reservations.overview.requester_empty_title')"
              :description="$t('reservations.overview.requester_empty_description')"
              :action-icon="null"
              :action-label="$t('reservations.cart.browse')"
              @action="router.visit(route('resources.index'))"
            />
          </OverviewSection>
        </Deferred>

        <ReservationBrowseCategories :categories="browseCategories" />
      </div>

      <aside class="min-w-0" data-slot="requester-guide-sidebar">
        <OverviewSection :title="$t('reservations.overview.how_it_works.title')" :icon="BookOpen">
          <div :class="[PANEL_CLASS, 'divide-y divide-border/60']">
            <ol class="divide-y divide-border/60">
              <li
                v-for="(step, index) in howItWorksSteps"
                :key="step.key"
                class="flex items-start gap-3 px-4 py-3.5"
              >
                <span
                  class="flex size-6 shrink-0 items-center justify-center border border-border bg-secondary text-xs font-semibold text-foreground tabular-nums"
                >
                  {{ index + 1 }}
                </span>
                <div class="min-w-0">
                  <p :class="ROW_TITLE_CLASS">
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
import { Deferred, Link, router } from '@inertiajs/vue3';
import {
  Archive,
  ArrowRight,
  BookOpen,
  CalendarClock,
  ClipboardCheck,
  Info,
  PackageCheck,
  PackageOpen,
  PackageSearch,
  Plus,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, type Component } from 'vue';

import { ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import { CollectionSkeleton, EmptyState, OverviewSection } from '@/Components/Patterns';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import ReservationBrowseCategories from '@/Components/Reservations/ReservationBrowseCategories.vue';
import ReservationDecisionDialog from '@/Components/Reservations/ReservationDecisionDialog.vue';
import ReservationDraftSummary from '@/Components/Reservations/ReservationDraftSummary.vue';
import ReservationStepQueue from '@/Components/Reservations/ReservationStepQueue.vue';
import type {
  BrowseCategoryItem,
  ReservationCart,
  ReservationDecision,
  ReservationTableRow,
} from '@/Components/Reservations/types';
import { Button } from '@/Components/ui/button';
import { useDocsHref } from '@/Composables/useDocsHref';
import { entityText } from '@/Utils/entityText';
import type { DashboardReservation, ReservationStepKind } from '@/Utils/ReservationStatus';

const props = withDefaults(
  defineProps<{
    managesResources: boolean;
    reservationCart: ReservationCart | null;
    browseCategories?: BrowseCategoryItem[];
    counts: Record<ReservationStepKind | 'lateReturns' | 'mine', number>;
    takeBack?: ReservationTableRow[];
    approve?: ReservationTableRow[];
    handOver?: ReservationTableRow[];
    close?: ReservationTableRow[];
    myUpcoming?: ReservationTableRow[];
  }>(),
  {
    browseCategories: () => [],
    takeBack: undefined,
    approve: undefined,
    handOver: undefined,
    close: undefined,
    myUpcoming: undefined,
  },
);

// A draft opened only to browse, with nothing in it yet, is nothing to come back to.
const startedDraft = computed(() =>
  props.reservationCart && (props.reservationCart.count > 0 || props.reservationCart.name)
    ? props.reservationCart
    : null,
);

interface Queue {
  key: ReservationStepKind;
  title: string;
  description?: string;
  /** A queue without one is left out while empty. */
  emptyText?: string;
  icon: Component;
  href: string;
}

const myUnfinishedHref = computed(() =>
  route('reservations.index', { scope: 'mine', state: 'created,reserved,lent' }),
);

const administeredHref = (filters: Record<string, string | number>) =>
  route('reservations.index', { scope: 'administered', ...filters });

// Every link opens the list its count counts (O17). Late returns come first; otherwise requests do.
const queues = computed<Queue[]>(() => {
  const takeBack: Queue = {
    key: 'takeBack',
    title: $t('reservations.overview.queues.take_back'),
    emptyText: $t('reservations.overview.queues.take_back_empty'),
    icon: PackageCheck,
    href: administeredHref({ state: 'lent' }),
  };
  const upcoming: Queue[] = [
    {
      key: 'approve',
      title: $t('reservations.overview.queues.approve'),
      emptyText: $t('reservations.overview.queues.approve_empty'),
      icon: ClipboardCheck,
      href: administeredHref({ state: 'created', period: 'open' }),
    },
    {
      key: 'handOver',
      title: $t('reservations.overview.queues.hand_over'),
      emptyText: $t('reservations.overview.queues.hand_over_empty'),
      icon: PackageOpen,
      href: administeredHref({ state: 'reserved', period: 'open' }),
    },
  ];

  return [
    ...(props.counts.lateReturns > 0 ? [takeBack, ...upcoming] : [...upcoming, takeBack]),
    {
      key: 'close',
      title: $t('reservations.overview.queues.close'),
      description: $t('reservations.overview.queues.close_description'),
      icon: Archive,
      href: administeredHref({ state: 'created,reserved', overdue: 1 }),
    },
  ];
});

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
  router.reload({ only: ['counts', 'takeBack', 'approve', 'handOver', 'close', 'myUpcoming'] });
}
</script>
