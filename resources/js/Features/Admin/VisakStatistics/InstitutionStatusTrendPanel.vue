<template>
  <ChartPanel
    :title="$t(tenantIds.length === 1 ? 'visak.statistics.panels.status_one' : 'visak.institution_summary.title')"
    :icon="ChartArea"
    :views
    :table
  >
    <template #actions>
      <StatisticsModeSwitch
        data-export="hide"
        :options="historyRangeOptions.map(option => ({ id: String(option), label: $t('visak.institution_summary.trend_range_days', { days: String(option) }), active: historyDays === option }))"
        :label="$t('visak.overview.trend.title')"
        test-id-prefix="trend-range"
        @toggle="id => historyDays = Number(id)"
      />
    </template>

    <template #default="{ view }">
      <StateShift v-if="view === 'shift' && shift" :rows="shift.rows" :from="shift.from" :to="shift.to" />
      <InstitutionStatusTrendChart
        v-else
        :data="points"
        :missing-dates="statusHistory.missingDates.value"
        :days="historyDays"
        :loading="statusHistory.isFetching.value"
        :baseline-date="statusHistory.baselineDate.value"
        hide-range-controls
        summary-placement="top"
        @update:days="historyDays = $event"
      />
      <p v-if="statusHistory.pending.value" class="mt-2 text-sm text-muted-foreground" role="status">
        {{ $t('metrics.history.pending') }}
      </p>
      <StatisticsLoadState v-if="statusHistory.error.value" failed @retry="loadHistory" />
    </template>

    <template v-if="!canScopeStatusHistoryByType && hasTypeFilter" #footer>
      <p data-testid="trend-all-types-note">
        {{ $t('visak.statistics.trend_all_types_note') }}
      </p>
    </template>
  </ChartPanel>
</template>

<script setup lang="ts">
import { ChartArea } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import StatisticsModeSwitch from '@/Components/Statistics/StatisticsModeSwitch.vue';
import StateShift from '@/Components/Statistics/charts/StateShift.vue';
import ChartPanel from '@/Components/Statistics/ChartPanel.vue';
import { formatRecordDate } from '@/Utils/dateTime';

import InstitutionStatusTrendChart from './InstitutionStatusTrendChart.vue';
import StatisticsLoadState from './StatisticsLoadState.vue';
import { activityStateOrder, activityStates } from './periodStates';
import { statusShift } from './statisticsViews';
import { useTenantStatusHistory } from './useTenantStatusHistory';

const props = defineProps<{
  tenantIds: string[];
  typeIds: string[];
  canScopeStatusHistoryByType?: boolean;
}>();

const hasTypeFilter = computed(() => props.typeIds.length > 0);

const historyRangeOptions = [30, 90, 180] as const;
const historyDays = ref(90);
const statusHistory = useTenantStatusHistory();
const historyTypeKeys = computed(() => (props.canScopeStatusHistoryByType ? props.typeIds : []));

const points = computed(() => statusHistory.data.value ?? []);

const shift = computed(() => {
  const ends = statusShift(points.value);
  if (!ends) {
    return null;
  }
  const label = { good: 'current', mid: 'approaching', bad: 'overdue', open: 'no_activity' } as const;

  return {
    from: formatRecordDate(ends.from) ?? ends.from,
    to: formatRecordDate(ends.to) ?? ends.to,
    rows: (['good', 'mid', 'bad', 'open'] as const).map(state => ({ state, label: $t(activityStates[label[state]].labelKey), before: ends.before[state], now: ends.now[state] })),
  };
});

const views = computed(() => [
  { id: 'daily', label: $t('visak.statistics.panels.status.daily') },
  ...(shift.value ? [{ id: 'shift', label: $t('visak.statistics.panels.status.shift') }] : []),
]);

const table = computed(() => [
  [$t('visak.statistics.panels.status.date'), ...activityStateOrder.map(state => $t(activityStates[state].labelKey))],
  ...points.value.map(point => [point.date, ...activityStateOrder.map(state => point[state])]),
]);

function loadHistory(): void {
  if (props.tenantIds.length > 0) {
    void statusHistory.load(props.tenantIds, historyDays.value, false, historyTypeKeys.value);
  }
}

watch(
  () => [props.tenantIds.join(','), historyDays.value, historyTypeKeys.value.join(',')] as const,
  loadHistory,
  { immediate: true },
);
</script>
