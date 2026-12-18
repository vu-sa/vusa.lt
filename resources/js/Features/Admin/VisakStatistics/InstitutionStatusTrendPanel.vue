<template>
  <StatisticsPanel
    :title="$t('visak.institution_summary.title')"
    :icon="ChartArea"
  >
    <template #actions>
      <StatisticsModeSwitch
        :options="historyRangeOptions.map(option => ({ id: String(option), label: $t('visak.institution_summary.trend_range_days', { days: String(option) }), active: historyDays === option }))"
        :label="$t('visak.overview.trend.title')"
        test-id-prefix="trend-range"
        @toggle="id => historyDays = Number(id)"
      />
    </template>

    <InstitutionStatusTrendChart
      :data="statusHistory.data.value ?? []"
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

    <template v-if="!canScopeStatusHistoryByType && hasTypeFilter" #footer>
      <p data-testid="trend-all-types-note">
        {{ $t('visak.statistics.trend_all_types_note') }}
      </p>
    </template>
  </StatisticsPanel>
</template>

<script setup lang="ts">
import { ChartArea } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

import StatisticsModeSwitch from '@/Components/Statistics/StatisticsModeSwitch.vue';
import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';

import InstitutionStatusTrendChart from './InstitutionStatusTrendChart.vue';
import StatisticsLoadState from './StatisticsLoadState.vue';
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
