<template>
  <StatisticsPanel
    :title="$t('visak.statistics.formats.title')"
    :icon="Video"
    :summary="charts.formatsSummary.value"
  >
    <template #actions>
      <StatisticsModeSwitch
        :options="charts.formatModeFilters.value"
        :label="$t('visak.statistics.formats.title')"
        data-testid="format-mode-toggle"
        @toggle="id => charts.formatMode.value = id as FormatMode"
      />
    </template>

    <DonutShareChart
      v-if="charts.formatMode.value === 'summary'"
      :segments="charts.formatDonutSegments.value"
      :label="$t('visak.statistics.formats.title')"
      :center-label="$t('visak.statistics.numbers.meetings')"
      data-testid="formats-donut-chart"
    />
    <SegmentedBarChart
      v-else-if="charts.formatMode.value === 'type'"
      :rows="charts.formatRows.value"
      :series="charts.formatSeries.value"
      :totals="charts.formatTotalsRow.value"
      mode="normalized"
      :label="$t('visak.statistics.formats.title')"
      label-width="10rem"
      figure-width="3.5rem"
      data-testid="formats-chart"
    />
    <VerticalColumnChart
      v-else
      :rows="charts.formatRows.value"
      :series="charts.formatSeries.value"
      mode="normalized"
      :label="$t('visak.statistics.formats.title')"
      data-testid="formats-column-chart"
    />
  </StatisticsPanel>
</template>

<script setup lang="ts">
import { Video } from '@lucide/vue';
import { toRef } from 'vue';

import StatisticsModeSwitch from '@/Components/Statistics/StatisticsModeSwitch.vue';
import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';

import DonutShareChart from './DonutShareChart.vue';
import SegmentedBarChart from './SegmentedBarChart.vue';
import VerticalColumnChart from './VerticalColumnChart.vue';
import type { StatisticsMeetings } from './types';
import { useMeetingStatisticsCharts, type FormatMode } from './useStatisticsCharts';

const props = defineProps<{ statistics: StatisticsMeetings }>();
const charts = useMeetingStatisticsCharts(toRef(props, 'statistics'));
</script>
