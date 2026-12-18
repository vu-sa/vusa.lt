<template>
  <StatisticsPanel
    :title="$t('visak.statistics.seats.title')"
    :icon="Briefcase"
    :headline="charts.seatsHeadline.value"
    :headline-tone="charts.seatsHeadlineTone.value"
    :summary="charts.seatsSummary.value"
  >
    <VerticalColumnChart
      :rows="charts.seatRows.value"
      :series="charts.seatSeries.value"
      :label="$t('visak.statistics.seats.title')"
      data-testid="seats-chart"
    />
  </StatisticsPanel>
</template>

<script setup lang="ts">
import { Briefcase } from '@lucide/vue';
import { toRef } from 'vue';

import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';

import VerticalColumnChart from './VerticalColumnChart.vue';
import type { StatisticsOverview } from './types';
import { usePeopleStatisticsCharts } from './useStatisticsCharts';

const props = defineProps<{ statistics: StatisticsOverview }>();
const charts = usePeopleStatisticsCharts(toRef(props, 'statistics'));
</script>
