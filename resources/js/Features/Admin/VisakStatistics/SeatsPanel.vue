<template>
  <ChartPanel
    :title="$t('visak.statistics.panels.seats.title')"
    :icon="Puzzle"
    :views
    :table
    :summary
    data-testid="seats-panel"
  >
    <template #default="{ view }">
      <template v-if="view === 'people'">
        <!-- One duty is often held by several people, so "1 / 1" beside nine faces would only confuse. -->
        <ul class="grid gap-x-8 gap-y-4 sm:grid-cols-2 xl:grid-cols-3">
          <li v-for="body in people" :key="body.id" class="min-w-0">
            <p class="mb-1.5 flex items-baseline justify-between gap-2 text-sm">
              <Link
                :href="route('institutions.show', body.id)"
                class="truncate font-semibold underline-offset-4 hover:underline"
              >
                {{ body.name }}
              </Link>
              <span
                v-if="body.duties_total > 1"
                class="shrink-0 text-xs text-muted-foreground tabular-nums"
                >{{ body.filled }} / {{ body.duties_total }}</span
              >
            </p>
            <p v-if="body.duties_total === 0" class="text-xs text-muted-foreground">
              {{ $t('visak.statistics.panels.seats.none') }}
            </p>
            <span v-else class="flex flex-wrap gap-1.5">
              <UserAvatar
                v-for="rep in peopleOf(body)"
                :key="rep.id"
                :user="rep"
                :size="32"
                :title="rep.name"
              />
              <span
                v-for="seat in body.duties_vacant"
                :key="seat"
                class="size-8 rounded-full border border-dashed border-muted-foreground"
                role="img"
                :aria-label="$t('visak.statistics.panels.seats.free')"
                :title="$t('visak.statistics.panels.seats.free')"
              />
            </span>
          </li>
        </ul>
        <ShowAllRows v-if="long" v-model="expanded" :total="rows.length" />
      </template>
      <template v-else>
        <SeatArc v-if="view === 'arc'" :seats :label="$t('visak.statistics.panels.seats.title')" />
        <StateClusters v-else :groups :label="$t('visak.statistics.panels.seats.title')" />
        <StateKey :items="seatKey" />
      </template>
    </template>
  </ChartPanel>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Puzzle } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, toRef } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import ChartPanel from '@/Components/Statistics/ChartPanel.vue';
import type { MarkState } from '@/Components/Statistics/charts/plotTones';
import SeatArc from '@/Components/Statistics/charts/SeatArc.vue';
import StateClusters from '@/Components/Statistics/charts/StateClusters.vue';
import StateKey from '@/Components/Statistics/charts/StateKey.vue';

import ShowAllRows from './ShowAllRows.vue';
import { filledSeats, peopleOf, seatsOf, type StatisticsRow } from './statisticsViews';
import { useShownRows } from './useShownRows';

const props = defineProps<{ rows: StatisticsRow[]; single: boolean }>();

/** Past this many seats a chamber's dots are too small to point at. */
const ARC_LIMIT = 600;
const seats = computed(() => seatsOf(props.rows.flatMap((row) => row.institutions)));

const views = computed(() => [
  props.single
    ? { id: 'people', label: $t('visak.statistics.panels.seats.people') }
    : { id: 'units', label: $t('visak.statistics.panels.seats.units') },
  ...(seats.value.length > 0 && seats.value.length <= ARC_LIMIT
    ? [{ id: 'arc', label: $t('visak.statistics.panels.seats.arc') }]
    : []),
]);

const { shown, long, expanded } = useShownRows(toRef(props, 'rows'), toRef(props, 'single'));
const people = computed(() =>
  shown.value
    .flatMap((row) => row.institutions)
    .map((institution) => ({
      ...institution,
      filled: institution.duties_total - institution.duties_vacant,
    })),
);

const seatKey = computed(() =>
  (['good', 'open'] as const).map((state) => ({
    state: state as MarkState,
    label: $t(`visak.statistics.panels.seats.${state === 'good' ? 'filled' : 'open'}`),
  })),
);

const groups = computed(() =>
  props.rows.map((row) => {
    const own = seatsOf(row.institutions).sort(
      (a, b) => Number(a.state === 'open') - Number(b.state === 'open'),
    );

    return {
      key: row.key,
      label: row.label,
      figure: `${filledSeats(own)} / ${own.length}`,
      marks: own.map((seat) => ({
        state: seat.state as MarkState,
        title:
          seat.person ??
          $t(`visak.statistics.panels.seats.${seat.state === 'good' ? 'filled' : 'free'}`),
        note: seat.label,
      })),
    };
  }),
);

const table = computed(() => [
  [
    '',
    $t('visak.statistics.panels.seats.filled'),
    $t('visak.statistics.panels.seats.open'),
    $t('common.total'),
  ],
  ...props.rows.map((row) => {
    const own = seatsOf(row.institutions);

    return [row.label, filledSeats(own), own.length - filledSeats(own), own.length];
  }),
]);

const summary = computed(() => {
  const filled = filledSeats(seats.value);
  const total = seats.value.length;

  return $t('visak.statistics.seats.summary', {
    filled: String(filled),
    total: String(total),
    pct: String(total > 0 ? Math.round((filled / total) * 100) : 0),
    vacant: String(total - filled),
  });
});
</script>
