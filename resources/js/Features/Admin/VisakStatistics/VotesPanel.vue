<template>
  <ChartPanel
    v-if="total > 0"
    :title="$t('visak.statistics.panels.votes.title')"
    :icon="Scale"
    :views
    :table
    :summary
    data-testid="votes-panel"
  >
    <template #default="{ view }">
      <div class="flex flex-wrap items-baseline gap-x-6 gap-y-1">
        <p class="flex items-baseline gap-1.5">
          <span class="text-2xl leading-none font-semibold tabular-nums">{{
            rate === null ? `${counts.good} / ${total}` : `${rate}%`
          }}</span>
          <ChangeMark
            v-if="rate !== null && previous?.rates.aligned != null"
            :by="rate - Math.round(previous.rates.aligned)"
            unit="points"
            :against="previous.label"
          />
        </p>
        <Link
          v-if="counts.open > 0"
          :href="fillHref"
          class="inline-flex items-center gap-1.5 text-sm text-muted-foreground underline-offset-4 hover:underline pointer-coarse:min-h-11"
          data-testid="votes-open"
        >
          {{ $t('visak.statistics.panels.votes.open') }}
          <span class="font-semibold text-foreground tabular-nums">{{ counts.open }}</span>
          <ChevronRight class="size-4" aria-hidden="true" />
        </Link>
      </div>

      <UnitLine
        v-if="view === 'compare'"
        :units="units.placed"
        :average
        :label="$t('visak.statistics.panels.votes.title')"
        @select="emit('selectUnit', Number($event))"
      />
      <template v-else-if="view === 'change'">
        <ChangeLines
          v-if="changes.length > 0"
          :units="changes"
          :from="previous?.label ?? ''"
          :to="period"
          :label="$t('visak.statistics.panels.votes.change')"
        />
        <p v-else class="py-4 text-sm text-muted-foreground">
          {{ $t('visak.statistics.panels.votes.no_change') }}
        </p>
      </template>
      <template v-else>
        <StateKey :items="stateKey" square />
        <StateClusters
          :groups
          square
          :wide="single"
          :size="single ? 20 : 13"
          :label="$t('visak.statistics.panels.votes.each')"
        />
        <ShowAllRows v-if="long" v-model="expanded" :total="voting.length" />
      </template>
    </template>
    <template #info>
      <p>{{ $t('visak.statistics.panels.votes.about') }}</p>
      <p v-if="counts.open > 0">
        {{ $t('visak.statistics.panels.votes.open_note') }}
      </p>
    </template>
    <!-- A unit missing from the line would otherwise look like it never voted. -->
    <template v-if="!single && units.few.length > 0" #footer>
      <p data-testid="votes-few">
        {{ $t('visak.statistics.panels.votes.few', { min: String(MIN_VOTES), units: fewUnits }) }}
      </p>
    </template>
  </ChartPanel>
  <StatisticsPanel v-else :title="$t('visak.statistics.panels.votes.title')" :icon="Scale">
    <p class="py-4 text-sm text-muted-foreground">
      {{ entityText('none', 'vote') }}
    </p>
  </StatisticsPanel>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight, Scale } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, toRef } from 'vue';

import ChangeMark from '@/Components/Patterns/ChangeMark.vue';
import ChartPanel from '@/Components/Statistics/ChartPanel.vue';
import ChangeLines from '@/Components/Statistics/charts/ChangeLines.vue';
import StateClusters from '@/Components/Statistics/charts/StateClusters.vue';
import StateKey from '@/Components/Statistics/charts/StateKey.vue';
import UnitLine from '@/Components/Statistics/charts/UnitLine.vue';
import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';
import { formatRecordDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

import ShowAllRows from './ShowAllRows.vue';
import {
  markStates,
  MIN_VOTES,
  unitChanges,
  unitRates,
  voteCounts,
  voteRate,
  votesTotal,
  type StatisticsRow,
} from './statisticsViews';
import type { StatisticsComparison, StatisticsMeetingRecord } from './types';
import { useShownRows } from './useShownRows';

const props = defineProps<{
  rows: StatisticsRow[];
  /** Every meeting once: a joint one is in several rows. */
  records: StatisticsMeetingRecord[];
  single: boolean;
  period: string;
  average: number | null;
  previous: StatisticsComparison['previous'];
  fillHref: string;
}>();

const emit = defineEmits<{ selectUnit: [tenantId: number] }>();

const counts = computed(() => voteCounts(props.records));
const total = computed(() => votesTotal(counts.value));
const rate = computed(() => voteRate(counts.value));
const units = computed(() => unitRates(props.rows));
const changes = computed(() => unitChanges(props.rows, props.previous));
const fewUnits = computed(() =>
  units.value.few
    .map((unit) => `${unit.label} ${unit.counts.good} / ${votesTotal(unit.counts)}`)
    .join(' · '),
);

const views = computed(() => [
  ...(props.single || units.value.placed.length === 0
    ? []
    : [{ id: 'compare', label: $t('visak.statistics.panels.votes.compare') }]),
  ...(props.single || !props.previous
    ? []
    : [{ id: 'change', label: $t('visak.statistics.panels.votes.change') }]),
  { id: 'each', label: $t('visak.statistics.panels.votes.each') },
]);

const stateKey = computed(() =>
  markStates.map((state) => ({ state, label: $t(`visak.statistics.panels.votes.${state}`) })),
);

const voting = computed(() => props.rows.filter((row) => votesTotal(voteCounts(row.meetings)) > 0));
const { shown, long, expanded } = useShownRows(voting, toRef(props, 'single'));

const groups = computed(() =>
  shown.value.map((row) => {
    const names = new Map(
      row.institutions.map((institution) => [institution.id, institution.name]),
    );
    const own = voteCounts(row.meetings);

    return {
      key: row.key,
      label: row.label,
      figure: `${own.good} / ${votesTotal(own)}`,
      marks: markStates.flatMap((state) =>
        row.meetings.flatMap((meeting) =>
          Array.from({ length: voteCounts([meeting])[state] }, () => ({
            state,
            title:
              names.get(meeting.institution_ids.find((id) => names.has(id)) ?? '') ?? row.label,
            note: `${formatRecordDate(meeting.date)} · ${$t(`visak.statistics.panels.votes.${state}`)}`,
          })),
        ),
      ),
    };
  }),
);

const table = computed(() => [
  [
    '',
    ...markStates.map((state) => $t(`visak.statistics.panels.votes.${state}`)),
    $t('common.total'),
  ],
  ...voting.value.map((row) => {
    const own = voteCounts(row.meetings);

    return [row.label, ...markStates.map((state) => own[state]), votesTotal(own)];
  }),
]);

const summary = computed(() =>
  $t('visak.statistics.panels.votes.summary', {
    good: String(counts.value.good),
    total: String(total.value),
    open: String(counts.value.open),
  }),
);
</script>
