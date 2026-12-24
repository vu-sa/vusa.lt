<template>
  <StatisticsPanel :title="$t('visak.statistics.panels.profile.title')" :icon="Gauge" heading-tag="h2" data-testid="unit-profile">
    <RateProfile :rates />
  </StatisticsPanel>
</template>

<script setup lang="ts">
import { CircleCheck, Gauge, Puzzle, UserRoundCheck, UsersRound } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import RateProfile, { type Rate } from '@/Components/Statistics/charts/RateProfile.vue';
import StatisticsPanel from '@/Components/Statistics/StatisticsPanel.vue';

import { MIN_VOTES, votesTotal, type VoteCounts } from './statisticsViews';
import type { StatisticsComparison } from './types';

/** One unit beside the average of all and its own last term. */
const props = defineProps<{ comparison: StatisticsComparison; votes: VoteCounts }>();

const icons = { met: UsersRound, aligned: CircleCheck, filled: Puzzle, active: UserRoundCheck };

const rates = computed<Rate[]>(() => (['met', 'aligned', 'filled', 'active'] as const).map((key) => {
  const { rates: own, averages, previous } = props.comparison;
  const total = votesTotal(props.votes);
  const few = key === 'aligned' && total > 0 && total < MIN_VOTES;

  return {
    key,
    label: $t(`visak.statistics.panels.profile.${key}`),
    hint: $t(`visak.statistics.panels.profile.${key}_hint`),
    icon: icons[key],
    value: few ? null : own[key],
    before: key === 'active' ? null : previous?.rates[key] ?? null,
    average: averages.rates[key],
    note: few ? $t('visak.statistics.panels.profile.few_votes', { good: String(props.votes.good), total: String(total) }) : undefined,
  };
}));
</script>
