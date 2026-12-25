<template>
  <div class="min-w-0">
    <ul class="divide-y divide-border">
      <li v-for="rate in rates" :key="rate.key" class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 py-2 sm:gap-y-2 sm:py-3 sm:grid-cols-[15rem_minmax(0,1fr)_8rem]" v-on="mark(rate.label, percent(rate.value), details(rate))">
        <span class="flex items-center gap-3">
          <span class="flex size-8 shrink-0 sm:size-9 items-center justify-center rounded-md bg-secondary"><component :is="rate.icon" class="size-4.5" aria-hidden="true" /></span>
          <span class="min-w-0 text-sm font-semibold">{{ rate.label }}</span>
        </span>
        <span class="flex items-baseline justify-end gap-1.5 sm:order-3">
          <span class="text-xl leading-none font-semibold tabular-nums">{{ rate.instead ?? percent(rate.value) }}</span>
          <ChangeMark :by="changeOf(rate)?.by" unit="points" :against="changeOf(rate)?.against" />
        </span>
        <div class="relative col-span-2 mx-2 h-5 sm:h-7 sm:order-2 sm:col-span-1" aria-hidden="true">
          <span class="absolute inset-x-0 top-1/2 h-px bg-border" />
          <span v-if="rate.before !== null && rate.value !== null" class="absolute top-1/2 h-0.5 -translate-y-1/2" :style="{ left: `${Math.min(rate.before, rate.value)}%`, width: `${Math.abs(rate.value - rate.before)}%`, background: 'var(--foreground)' }" />
          <span v-if="rate.average !== null" class="absolute top-0 h-full w-0.5 -translate-x-1/2 bg-muted-foreground" :style="{ left: `${rate.average}%` }" />
          <span v-if="rate.before !== null" class="absolute top-1/2 size-3 -translate-1/2 rounded-full border-2 bg-card" :style="{ left: `${rate.before}%`, borderColor: 'var(--foreground)' }" />
          <span v-if="rate.value !== null" class="absolute top-1/2 size-4.5 -translate-1/2 rounded-full border-2" :style="{ left: `${rate.value}%`, background: 'var(--foreground)', borderColor: 'var(--foreground)' }" />
        </div>
      </li>
    </ul>
    <ul class="flex flex-wrap gap-x-5 gap-y-1 border-t border-border pt-3 text-xs text-muted-foreground">
      <li class="flex items-center gap-1.5">
        <span class="size-3 rounded-full border-2" style="background: var(--foreground); border-color: var(--foreground)" /> {{ $t('charts.this_term') }}
      </li>
      <li v-if="rates.some(rate => rate.before !== null)" class="flex items-center gap-1.5">
        <span class="size-2.5 rounded-full border-2 bg-card" style="border-color: var(--foreground)" /> {{ beforeLabel ?? $t('charts.last_term') }}
      </li>
      <li v-if="rates.some(rate => rate.average !== null)" class="flex items-center gap-1.5">
        <span class="h-3.5 w-0.5 bg-muted-foreground" /> {{ $t('charts.unit_average') }}
      </li>
    </ul>
    <StatisticsTooltip v-bind="tooltip" />
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import type { Component } from 'vue';

import ChangeMark from '@/Components/Patterns/ChangeMark.vue';

import StatisticsTooltip from '../StatisticsTooltip.vue';

import { useMarkTooltip } from './useMarkTooltip';

export interface Rate { key: string; label: string; icon: Component; value: number | null; before: number | null; average: number | null; /** Stands in for the percentage when it would mislead. */ instead?: string; /** The counts behind the percentage, for hover. */ counts?: string; /** Replaces the change since `before`. */ change?: { by: number; against: string } | null }

/** One unit's whole term in one view: where it is, where it was, and where units usually are. */
const props = defineProps<{ rates: Rate[]; beforeLabel?: string }>();

const { tooltip, mark } = useMarkTooltip();
const percent = (value: number | null) => (value === null ? '–' : `${value}%`);

function changeOf(rate: Rate): Rate['change'] {
  if (rate.change !== undefined) return rate.change;

  return rate.value === null || rate.before === null ? null : { by: rate.value - rate.before, against: props.beforeLabel ?? $t('charts.last_term') };
}

const details = (rate: Rate) => [
  ...(rate.counts ? [{ key: 'counts', label: $t('charts.counts'), value: rate.counts }] : []),
  ...(rate.average === null ? [] : [{ key: 'average', label: $t('charts.unit_average'), value: percent(rate.average) }]),
  ...(rate.before === null ? [] : [{ key: 'before', label: props.beforeLabel ?? $t('charts.last_term'), value: percent(rate.before) }]),
];
</script>
