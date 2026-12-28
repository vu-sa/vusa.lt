<template>
  <ChartPanel
    :title="
      $t(
        tenantIds.length === 1
          ? 'visak.statistics.panels.status_one'
          : 'visak.institution_summary.title',
      )
    "
    :icon="ChartArea"
    :views
    :table
    :summary="sentence ?? undefined"
  >
    <template #default="{ view }">
      <StatisticsLoadState v-if="statusHistory.error.value" failed @retry="loadHistory" />
      <template v-else>
        <p
          v-if="trend && view !== 'shift'"
          class="flex items-baseline gap-1.5"
          data-testid="trend-headline"
        >
          <span class="text-2xl leading-none font-semibold tabular-nums">{{ trend.to }}</span>
          <ChangeMark
            :by="trend.to - trend.from"
            :from="trend.from"
            lower-is-better
            :against="formatRecordDate(points[0]!.date)"
          />
          <span class="text-sm text-muted-foreground">{{
            $t('visak.statistics.panels.status.overdue')
          }}</span>
        </p>
        <StateShift
          v-if="view === 'shift' && shift"
          :rows="shift.rows"
          :from="shift.from"
          :to="shift.to"
        />
        <InstitutionStatusTrendChart
          v-else
          :data="points"
          :missing-dates="statusHistory.missingDates.value"
          :loading="statusHistory.isFetching.value"
          :baseline-date="statusHistory.baselineDate.value"
        />
      </template>
    </template>

    <template #info>
      <p>{{ $t('visak.statistics.panels.status.how') }}</p>
      <p v-if="points.some((point) => point.reconstructed)">
        {{ $t('visak.statistics.panels.status.rebuilt') }}
      </p>
      <a
        :href="guideHref"
        class="inline-flex items-center font-medium underline underline-offset-4 pointer-coarse:min-h-11"
      >
        {{ $t('visak.institution_summary.trend_guide') }}
      </a>
    </template>
    <template v-if="statusHistory.pending.value || showsAllTypes" #footer>
      <p v-if="statusHistory.pending.value" role="status">
        {{ $t('metrics.history.pending') }}
      </p>
      <p v-if="showsAllTypes" data-testid="trend-all-types-note">
        {{ $t('visak.statistics.trend_all_types_note') }}
      </p>
    </template>
  </ChartPanel>
</template>

<script setup lang="ts">
import { ChartArea } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, watch } from 'vue';

import ChangeMark from '@/Components/Patterns/ChangeMark.vue';
import ChartPanel from '@/Components/Statistics/ChartPanel.vue';
import StateShift from '@/Components/Statistics/charts/StateShift.vue';
import { useDocsHref } from '@/Composables/useDocsHref';
import { formatRecordDate } from '@/Utils/dateTime';

import InstitutionStatusTrendChart from './InstitutionStatusTrendChart.vue';
import { activityStateOrder, activityStates } from './periodStates';
import StatisticsLoadState from './StatisticsLoadState.vue';
import { statusShift } from './statisticsViews';
import { summarizeStatusTrend } from './statusTrend';
import { useTenantStatusHistory } from './useTenantStatusHistory';

const props = defineProps<{
  tenantIds: string[];
  typeIds: string[];
  /** The page's period; `to` is never later than today. */
  from: string;
  to: string;
  canScopeStatusHistoryByType?: boolean;
}>();

const guideHref = useDocsHref('/visak/apzvalga#busenos');
const statusHistory = useTenantStatusHistory();
const historyTypeKeys = computed(() => (props.canScopeStatusHistoryByType ? props.typeIds : []));
const points = computed(() => statusHistory.data.value ?? []);

const showsAllTypes = computed(
  () => !props.canScopeStatusHistoryByType && props.typeIds.length > 0,
);

const trend = computed(() => summarizeStatusTrend(points.value));
const sentence = computed(() =>
  trend.value
    ? $t(`visak.statistics.panels.status.${trend.value.direction}`, {
        from: String(trend.value.from),
        to: String(trend.value.to),
        start: formatRecordDate(points.value[0]?.date) ?? '',
      })
    : null,
);

const shift = computed(() => {
  const ends = statusShift(points.value);
  if (!ends) {
    return null;
  }
  const label = {
    good: 'current',
    mid: 'approaching',
    bad: 'overdue',
    open: 'no_activity',
  } as const;

  return {
    from: formatRecordDate(ends.from) ?? ends.from,
    to: formatRecordDate(ends.to) ?? ends.to,
    rows: (['good', 'mid', 'bad', 'open'] as const).map((state) => ({
      state,
      label: $t(activityStates[label[state]].labelKey),
      before: ends.before[state],
      now: ends.now[state],
    })),
  };
});

const views = computed(() => [
  { id: 'daily', label: $t('visak.statistics.panels.status.daily') },
  ...(shift.value ? [{ id: 'shift', label: $t('visak.statistics.panels.status.shift') }] : []),
]);

const table = computed(() => [
  [
    $t('visak.statistics.panels.status.date'),
    ...activityStateOrder.map((state) => $t(activityStates[state].labelKey)),
  ],
  ...points.value.map((point) => [point.date, ...activityStateOrder.map((state) => point[state])]),
]);

function loadHistory(): void {
  // A term that has not started yet has no history to ask for.
  if (props.tenantIds.length > 0 && props.from <= props.to) {
    void statusHistory.load(props.tenantIds, props.from, props.to, false, historyTypeKeys.value);
  }
}

watch(
  () => [props.tenantIds.join(','), props.from, props.to, historyTypeKeys.value.join(',')],
  loadHistory,
  { immediate: true },
);
</script>
