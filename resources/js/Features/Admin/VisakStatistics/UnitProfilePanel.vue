<template>
  <StatisticsPanel
    :title="$t('visak.statistics.panels.profile.title')"
    :icon="Gauge"
    heading-tag="h2"
    data-testid="unit-profile"
  >
    <RateProfile :rates="unitProfile(comparison, votes)" />
  </StatisticsPanel>
</template>

<script setup lang="ts">
import { Gauge } from '@lucide/vue';

import RateProfile from '@/Components/Statistics/charts/RateProfile.vue';
import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';

import type { VoteCounts } from './statisticsViews';
import type { StatisticsComparison } from './types';
import { unitProfile } from './unitProfile';

defineProps<{ comparison: StatisticsComparison; votes: VoteCounts }>();
</script>
