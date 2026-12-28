<template>
  <ChartLegend :items="stateItems" data-slot="unit-chart-legend">
    <li class="inline-flex items-center gap-1.5">
      <span class="relative mt-0.5 size-3" aria-hidden="true">
        <span class="absolute -top-0.5 left-0.5 size-3 border border-muted-foreground/70" />
        <span class="absolute inset-0 border border-muted-foreground bg-background" />
      </span>
      {{ $t('visak.statistics.square.summed') }}
    </li>
    <li class="inline-flex items-center gap-1.5">
      <!-- The chart's own dash: a CSS dashed border on a 12px box reads as solid. -->
      <svg class="size-3.5" viewBox="0 0 14 14" aria-hidden="true">
        <rect
          x="1"
          y="1"
          width="12"
          height="12"
          rx="2"
          fill="none"
          stroke-width="1.5"
          stroke-dasharray="3 2"
          class="stroke-foreground/70"
        />
      </svg>
      {{ $t('visak.statistics.vacancy.unstaffed') }}
    </li>
    <li class="inline-flex items-center gap-1.5">
      <svg class="size-3.5" viewBox="0 0 14 14" aria-hidden="true">
        <rect
          x="1"
          y="1"
          width="12"
          height="12"
          rx="2"
          class="fill-secondary stroke-muted-foreground/50"
        />
        <path d="M4 0H14V10Z" class="fill-card" />
        <path
          d="M6.5 0.5H12Q13.5 0.5 13.5 2V7.5Z"
          :class="colorMode === 'status' ? 'fill-foreground' : 'fill-status-attention'"
        />
      </svg>
      {{ $t('visak.statistics.vacancy.some_vacant') }}
    </li>
    <li class="inline-flex items-center gap-1.5">
      <span class="text-xs font-semibold text-foreground tabular-nums" aria-hidden="true">3</span>
      {{ $t('visak.statistics.legend_figure') }}
    </li>
  </ChartLegend>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import ChartLegend from '@/Components/Statistics/ChartLegend.vue';

import { activityStateOrder, activityStates, periodStateOrder, periodStates } from './periodStates';
import type { ChartLegendItem, GridColorMode } from './types';

const props = withDefaults(
  defineProps<{
    colorMode?: GridColorMode;
  }>(),
  {
    colorMode: 'period',
  },
);

const stateItems = computed<ChartLegendItem[]>(() =>
  props.colorMode === 'status'
    ? activityStateOrder.map((state) => ({
        key: state,
        label: $t(activityStates[state].labelKey),
        tone: activityStates[state].role,
      }))
    : periodStateOrder.map((state) => ({
        key: state,
        label: $t(periodStates[state].labelKey),
        tone: periodStates[state].role,
      })),
);
</script>
