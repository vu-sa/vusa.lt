<template>
  <div class="min-w-0">
    <ol class="grid grid-cols-7 gap-1" :aria-label="label">
      <li
        v-for="day in ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']"
        :key="day"
        class="text-center text-2xs text-muted-foreground"
        aria-hidden="true"
      >
        {{ $t(`charts.weekdays.${day}`) }}
      </li>
      <li v-for="blank in offset" :key="`blank-${blank}`" aria-hidden="true" />
      <li
        v-for="day in days"
        :key="day.date"
        :class="[
          'flex flex-col justify-between rounded-md border p-1',
          compact ? 'h-8' : 'h-12 sm:h-14',
          day.views === peak ? 'border-2 border-foreground' : 'border-transparent',
        ]"
        :style="{
          background: `color-mix(in oklab, var(--foreground) ${day.strength}%, var(--card))`,
          color: day.strength > 55 ? 'var(--card)' : 'var(--foreground)',
        }"
        v-on="mark(day.date, $t('charts.views_count', { count: String(day.views) }))"
      >
        <span v-if="!compact" class="text-2xs leading-none">{{ Number(day.date.slice(8)) }}</span>
        <span
          :class="[
            'leading-none font-semibold tabular-nums',
            compact ? 'm-auto text-2xs' : 'text-right text-xs',
          ]"
          >{{ day.views }}</span
        >
      </li>
    </ol>
    <StatisticsTooltip v-bind="tooltip" />
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import type { AnalyticsSeriesPoint } from '@/Types/api.d';

import StatisticsTooltip from '../StatisticsTooltip.vue';
import { useMarkTooltip } from './useMarkTooltip';

/** A month page: weekly habits and single busy days show at once. */
const props = defineProps<{ series: AnalyticsSeriesPoint[]; label: string; compact?: boolean }>();

const { tooltip, mark } = useMarkTooltip();
const peak = computed(() => Math.max(1, ...props.series.map((point) => point.pageviews)));
const offset = computed(
  () => (new Date(`${props.series[0]?.date.slice(0, 10)}T12:00:00Z`).getUTCDay() + 6) % 7,
);
const days = computed(() =>
  props.series.map((point) => {
    // The band around 50–68 % takes neither dark nor light text well, so it is skipped.
    const strength = Math.round((point.pageviews / peak.value) * 100);

    return {
      date: point.date.slice(0, 10),
      views: point.pageviews,
      strength: strength > 50 ? Math.max(68, strength) : Math.max(6, strength * 0.7),
    };
  }),
);
</script>
