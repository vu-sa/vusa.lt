<template>
  <StatisticsPanel
    :title="$t('visak.statistics.outcomes.title')"
    :icon="Scale"
    :headline="charts.hasVotingOutcomes.value ? charts.outcomesHeadline.value : undefined"
    :headline-tone="charts.hasVotingOutcomes.value ? charts.outcomesHeadlineTone.value : undefined"
    :summary="charts.hasVotingOutcomes.value ? charts.outcomesSummary.value : undefined"
    :footnote="charts.hasVotingOutcomes.value ? charts.outcomesFootnote.value : undefined"
  >
    <template v-if="charts.hasVotingOutcomes.value" #actions>
      <StatisticsModeSwitch
        :options="charts.outcomeModeFilters.value"
        :label="$t('visak.statistics.outcomes.title')"
        data-testid="outcome-mode-toggle"
        @toggle="id => charts.outcomeMode.value = id as BreakdownMode"
      />
    </template>
    <p v-if="!charts.hasVotingOutcomes.value" class="py-4 text-sm text-muted-foreground">
      {{ $t('visak.statistics.outcomes.empty') }}
    </p>
    <VerticalColumnChart
      v-else-if="charts.outcomeMode.value === 'tenant'"
      :rows="charts.outcomeRows.value"
      :series="charts.outcomeSeries.value"
      :label="$t('visak.statistics.outcomes.title')"
      data-testid="outcomes-chart"
    />
    <SegmentedBarChart
      v-else
      :rows="charts.outcomeRows.value"
      :series="charts.outcomeSeries.value"
      :totals="charts.outcomeTotalsRow.value"
      :label="$t('visak.statistics.outcomes.title')"
      label-width="13rem"
      figure-width="4.5rem"
      data-testid="outcomes-type-chart"
    />
  </StatisticsPanel>
</template>

<script setup lang="ts">
import { Scale } from '@lucide/vue';
import { toRef } from 'vue';

import StatisticsModeSwitch from '@/Components/Statistics/StatisticsModeSwitch.vue';
import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';

import SegmentedBarChart from './SegmentedBarChart.vue';
import VerticalColumnChart from './VerticalColumnChart.vue';
import type { StatisticsMeetings } from './types';
import { useMeetingStatisticsCharts, type BreakdownMode } from './useStatisticsCharts';

const props = defineProps<{ statistics: StatisticsMeetings }>();
const charts = useMeetingStatisticsCharts(toRef(props, 'statistics'));
</script>
