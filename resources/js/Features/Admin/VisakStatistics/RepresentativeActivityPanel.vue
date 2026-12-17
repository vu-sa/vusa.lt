<template>
  <StatisticsPanel
    :title="$t('visak.statistics.representatives_title')"
    :icon="Users"
    :badge="$t('visak.statistics.live_badge')"
    :headline="charts.representativesHeadline.value"
    :headline-tone="charts.representativesHeadlineTone.value"
    :summary="charts.representativesSummary(statistics.totals.representatives)"
  >
    <div class="flex flex-col gap-4">
      <RepresentativeShareBar
        v-if="charts.representativeShareSegments.value.length > 0"
        :segments="charts.representativeShareSegments.value"
      />
      <VerticalColumnChart
        :rows="charts.representativeRows.value"
        :series="charts.representativeSeries.value"
        mode="normalized"
        hide-legend
        :reference-value="charts.representativesBenchmarkPct.value"
        :reference-label="repsAverageLabel"
        :label="$t('visak.statistics.representatives_title')"
        data-testid="representatives-chart"
      />
    </div>

    <template #footer>
      <p data-testid="reps-live-note">
        {{ $t('visak.statistics.live_snapshot_note') }}
      </p>
    </template>
  </StatisticsPanel>
</template>

<script setup lang="ts">
import { Users } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, toRef } from 'vue';

import RepresentativeShareBar from '@/Features/Admin/Representatives/RepresentativeShareBar.vue';

import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';
import VerticalColumnChart from './VerticalColumnChart.vue';
import type { StatisticsOverview } from './types';
import { usePeopleStatisticsCharts } from './useStatisticsCharts';

const props = defineProps<{ statistics: StatisticsOverview }>();
const charts = usePeopleStatisticsCharts(toRef(props, 'statistics'));

const repsAverageLabel = computed(() => (
  charts.representativesBenchmarkPct.value !== null
    ? $t('visak.statistics.reps.average_active', { pct: String(charts.representativesBenchmarkPct.value) })
    : undefined
));
</script>
