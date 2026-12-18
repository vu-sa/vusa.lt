<template>
  <StatisticsPanel
    :title="$t('visak.statistics.meetings_by_type')"
    :icon="ChartColumn"
    :summary="charts.meetingsByTypeSummary.value"
  >
    <SegmentedBarChart
      :rows="charts.meetingsByTypeRows.value"
      :series="charts.completionSeries.value"
      :totals="charts.meetingsByTypeTotals.value"
      :label="$t('visak.statistics.meetings_by_type')"
      label-width="11.5rem"
      figure-width="4rem"
      data-testid="meetings-by-type-chart"
    />
  </StatisticsPanel>
</template>

<script setup lang="ts">
import { ChartColumn } from '@lucide/vue';
import { toRef } from 'vue';

import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';

import SegmentedBarChart from './SegmentedBarChart.vue';
import type { StatisticsMeetings } from './types';
import { useMeetingStatisticsCharts } from './useStatisticsCharts';

const props = defineProps<{ statistics: StatisticsMeetings }>();
const charts = useMeetingStatisticsCharts(toRef(props, 'statistics'));
</script>
