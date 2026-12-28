<template>
  <div class="min-w-0">
    <ul class="divide-y divide-border">
      <li
        v-for="rate in rates"
        :key="rate.key"
        class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 py-2 sm:grid-cols-[15rem_minmax(0,1fr)_8rem]"
        v-on="mark(rate.label, percent(rate.value), details(rate))"
      >
        <span class="flex items-center gap-2.5">
          <component
            :is="rate.icon"
            class="size-4 shrink-0 text-muted-foreground"
            aria-hidden="true"
          />
          <span class="min-w-0 text-sm font-semibold">{{ rate.label }}</span>
        </span>
        <span class="flex items-baseline justify-end gap-1.5 sm:order-3">
          <span class="text-base leading-none font-semibold tabular-nums">{{
            rate.instead ?? percent(rate.value)
          }}</span>
          <ChangeMark :by="changeOf(rate)?.by" unit="points" :against="changeOf(rate)?.against" />
        </span>
        <div class="relative col-span-2 mx-2 h-10 sm:order-2 sm:col-span-1" aria-hidden="true">
          <span class="absolute inset-x-0 top-1/2 h-px bg-border" />
          <span
            v-if="rate.before !== null && rate.value !== null"
            class="absolute top-1/2 h-px -translate-y-1/2"
            :style="{
              left: `${Math.min(rate.before, rate.value)}%`,
              width: `${Math.abs(rate.value - rate.before)}%`,
              background: 'var(--foreground)',
            }"
          />
          <span
            v-if="rate.average !== null"
            class="absolute top-1/2 h-3 w-0.5 -translate-1/2 bg-muted-foreground"
            :style="{ left: `${rate.average}%` }"
          />
          <span
            v-if="rate.before !== null"
            class="absolute top-1/2 size-2.5 -translate-1/2 rounded-full border-2 bg-card"
            :style="{ left: `${rate.before}%`, borderColor: 'var(--foreground)' }"
          />
          <span
            v-if="rate.value !== null"
            data-slot="rate-now"
            class="absolute top-1/2 size-3 -translate-1/2 rounded-full bg-foreground"
            :style="{ left: `${rate.value}%` }"
          />
          <span
            v-if="rate.value !== null"
            class="absolute top-0 text-2xs leading-none whitespace-nowrap"
            :style="beside(rate.value)"
            >{{ $t('charts.this_term') }}</span
          >
          <span
            v-if="rate.before !== null"
            class="absolute bottom-0 text-2xs leading-none whitespace-nowrap text-muted-foreground"
            :style="beside(rate.before)"
            >{{ beforeLabel ?? $t('charts.last_term') }}</span
          >
        </div>
      </li>
    </ul>
    <p
      v-if="rates.some((rate) => rate.average !== null)"
      class="flex items-center gap-1.5 border-t border-border pt-3 text-xs text-muted-foreground"
    >
      <span class="h-3 w-0.5 bg-muted-foreground" aria-hidden="true" />
      {{ $t('charts.unit_average') }}
    </p>
    <StatisticsTooltip v-bind="tooltip" />
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import type { Component } from 'vue';

import ChangeMark from '@/Components/Patterns/ChangeMark.vue';

import StatisticsTooltip from '../StatisticsTooltip.vue';
import { useMarkTooltip } from './useMarkTooltip';

export interface Rate {
  key: string;
  label: string;
  icon: Component;
  value: number | null;
  before: number | null;
  average: number | null;
  /** Stands in for the percentage when it would mislead. */ instead?: string;
  /** The counts behind the percentage, for hover. */ counts?: string;
  /** Replaces the change since `before`. */ change?: { by: number; against: string } | null;
}

/** One unit's whole term in one view: where it is, where it was, and where units usually are. */
const props = defineProps<{ rates: Rate[]; beforeLabel?: string }>();

const { tooltip, mark } = useMarkTooltip();
const percent = (value: number | null) => (value === null ? '–' : `${value}%`);

/** Centred on its dot; near either end of the line it leans inwards. */
const beside = (value: number) => ({
  left: `${value}%`,
  transform: `translateX(-${value < 15 ? 0 : value > 85 ? 100 : 50}%)`,
});

function changeOf(rate: Rate): Rate['change'] {
  if (rate.change !== undefined) return rate.change;

  return rate.value === null || rate.before === null
    ? null
    : { by: rate.value - rate.before, against: props.beforeLabel ?? $t('charts.last_term') };
}

const details = (rate: Rate) => [
  ...(rate.counts ? [{ key: 'counts', label: $t('charts.counts'), value: rate.counts }] : []),
  ...(rate.average === null
    ? []
    : [{ key: 'average', label: $t('charts.unit_average'), value: percent(rate.average) }]),
  ...(rate.before === null
    ? []
    : [
        {
          key: 'before',
          label: props.beforeLabel ?? $t('charts.last_term'),
          value: percent(rate.before),
        },
      ]),
];
</script>
