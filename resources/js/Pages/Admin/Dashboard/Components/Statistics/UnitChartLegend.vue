<template>
  <ul class="flex flex-wrap gap-x-5 gap-y-2 text-xs text-muted-foreground" data-slot="unit-chart-legend">
    <li v-for="state in periodStateOrder" :key="state" class="inline-flex items-center gap-1.5">
      <span :class="['size-3 border', statusRoleParts[periodStates[state].role].surface, statusRoleParts[periodStates[state].role].border]" aria-hidden="true" />
      {{ $t(periodStates[state].labelKey) }}
    </li>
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
        <rect x="1" y="1" width="12" height="12" rx="2" fill="none" stroke-width="1.5" stroke-dasharray="3 2" class="stroke-foreground/70" />
      </svg>
      {{ $t('visak.statistics.vacancy.unstaffed') }}
    </li>
    <li class="inline-flex items-center gap-1.5">
      <span class="relative size-3 border border-muted-foreground" aria-hidden="true">
        <span class="absolute -top-px -right-px size-1.5 bg-status-danger" />
      </span>
      {{ $t('visak.statistics.vacancy.some_vacant') }}
    </li>
    <li class="inline-flex items-center gap-1.5">
      <span class="text-xs font-semibold tabular-nums text-foreground" aria-hidden="true">3</span>
      {{ $t('visak.statistics.legend_figure') }}
    </li>
  </ul>
</template>

<script setup lang="ts">
import { statusRoleParts } from '@/Constants/statuses';

import { periodStateOrder, periodStates } from './periodStates';
</script>
