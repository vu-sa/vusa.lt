<template>
  <StatisticsPanel
    :title="$t('visak.statistics.quality.title')"
    :icon="Clock"
    :headline="charts.qualityHeadline.value"
    :headline-tone="charts.qualityHeadlineTone.value"
    :summary="charts.qualityMode.value === 'requests' && !charts.hasActivityRequests.value ? undefined : charts.qualitySummary.value"
  >
    <template #actions>
      <StatisticsModeSwitch
        :options="charts.qualityModeFilters.value"
        :label="$t('visak.statistics.quality.title')"
        data-testid="quality-mode-toggle"
        @toggle="id => charts.qualityMode.value = id as QualityMode"
      />
    </template>
    <p v-if="charts.qualityMode.value === 'requests' && !charts.hasActivityRequests.value" class="py-4 text-sm text-muted-foreground">
      {{ $t('visak.statistics.quality.requests_empty') }}
    </p>
    <LollipopRateChart
      v-else-if="charts.qualityMode.value === 'timeliness'"
      :items="charts.timelinessLollipopItems.value"
      :label="$t('visak.statistics.quality.title')"
      :average-pct="charts.timelinessBenchmarkPct.value"
      :average-label="charts.timelinessBenchmarkPct.value !== null ? $t('visak.statistics.quality.average', { pct: String(charts.timelinessBenchmarkPct.value) }) : undefined"
      data-testid="quality-chart"
    />
    <VerticalColumnChart
      v-else
      :rows="charts.qualityRows.value"
      :series="charts.qualitySeries.value"
      :label="$t('visak.statistics.quality.title')"
      data-testid="quality-requests-chart"
    />
  </StatisticsPanel>
</template>

<script setup lang="ts">
import { Clock } from '@lucide/vue';
import { toRef } from 'vue';

import StatisticsModeSwitch from '@/Components/Statistics/StatisticsModeSwitch.vue';
import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';

import LollipopRateChart from './LollipopRateChart.vue';
import VerticalColumnChart from './VerticalColumnChart.vue';
import type { StatisticsMeetings } from './types';
import { useMeetingStatisticsCharts, type QualityMode } from './useStatisticsCharts';

const props = defineProps<{ statistics: StatisticsMeetings }>();
const charts = useMeetingStatisticsCharts(toRef(props, 'statistics'));
</script>
