<template>
  <div ref="root" class="min-w-0">
    <svg :width :height class="block" role="img" :aria-label="label">
      <line
        v-for="tick in ticks"
        :key="tick.x"
        :x1="tick.x"
        :x2="tick.x"
        y1="26"
        :y2="base + 5"
        class="stroke-border"
      />
      <path :d="areaPath" style="fill: color-mix(in oklab, var(--foreground) 12%, transparent)" />
      <line x1="0" :x2="width" :y1="base" :y2="base" class="stroke-border" />
      <path
        :d="linePath"
        class="fill-none"
        stroke-width="2"
        stroke-linejoin="round"
        style="stroke: var(--foreground)"
      />
      <g v-if="top">
        <line
          :x1="top.x"
          :x2="top.x"
          :y1="top.y"
          :y2="base"
          class="stroke-foreground/40"
          stroke-dasharray="2 3"
        />
        <circle
          :cx="top.x"
          :cy="top.y"
          r="5"
          class="stroke-card"
          stroke-width="2"
          style="fill: var(--foreground)"
        />
        <text
          :x="top.x + (top.x > width / 2 ? -10 : 10)"
          :y="top.y + 4"
          :text-anchor="top.x > width / 2 ? 'end' : 'start'"
          class="fill-foreground text-[12px] font-semibold"
        >
          {{ top.views
          }}<tspan class="fill-muted-foreground font-normal">
            · {{ monthly ? formatMonthAbbr(top.date) : top.date.slice(5) }}</tspan
          >
        </text>
      </g>
      <template v-if="!compact">
        <text
          v-for="tick in ticks"
          :key="tick.x"
          :x="tick.x"
          :y="base + 17"
          text-anchor="middle"
          class="fill-muted-foreground text-2xs tabular-nums"
        >
          <tspan v-if="monthly">{{ formatMonthAbbr(tick.date) }}</tspan
          ><template v-else
            ><tspan class="fill-foreground font-semibold">{{ $t('charts.weekdays.mon') }}</tspan>
            {{ tick.date.slice(5) }}</template
          >
        </text>
      </template>
      <rect
        v-for="point in points"
        :key="point.date"
        :x="point.x - stepWidth / 2"
        y="0"
        :width="stepWidth"
        :height="base"
        fill="transparent"
        v-on="
          mark(
            monthly ? point.date.slice(0, 7) : point.date,
            $t('charts.views_count', { count: String(point.views) }),
          )
        "
      />
    </svg>
    <StatisticsTooltip v-bind="tooltip" />
  </div>
</template>

<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { area, curveMonotoneX, line, scaleLinear } from 'd3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { useDateFormatter } from '@/Composables/useDateFormatter';
import type { AnalyticsSeriesPoint } from '@/Types/api.d';

import StatisticsTooltip from '../StatisticsTooltip.vue';
import { useMarkTooltip } from './useMarkTooltip';

/** One line that names its own peak; rules stand at Mondays, or at the months of a year. */
const props = defineProps<{ series: AnalyticsSeriesPoint[]; label: string; compact?: boolean }>();

const root = ref<HTMLElement>();
const { width: measured } = useElementSize(root);
const width = computed(() => Math.max(240, measured.value));
const height = computed(() => (props.compact ? 96 : 230));
const base = computed(() => (props.compact ? 90 : 204));
const { tooltip, mark } = useMarkTooltip();
const { formatMonthAbbr } = useDateFormatter();

const stepWidth = computed(() => (width.value - 20) / Math.max(1, props.series.length - 1));
const points = computed(() => {
  const y = scaleLinear()
    .domain([0, Math.max(1, ...props.series.map((point) => point.pageviews))])
    .range([base.value, 18]);

  return props.series.map((point, index) => ({
    date: point.date.slice(0, 10),
    views: point.pageviews,
    x: 10 + index * stepWidth.value,
    y: y(point.pageviews),
  }));
});
type Point = (typeof points.value)[number];
const linePath = computed(
  () =>
    line<Point>()
      .x((point) => point.x)
      .y((point) => point.y)
      .curve(curveMonotoneX)(points.value) ?? '',
);
const areaPath = computed(
  () =>
    area<Point>()
      .x((point) => point.x)
      .y1((point) => point.y)
      .y0(base.value)
      .curve(curveMonotoneX)(points.value) ?? '',
);
const top = computed(() =>
  points.value.reduce<Point | null>(
    (best, point) => (best === null || point.views > best.views ? point : best),
    null,
  ),
);
/** Umami answers a year by month. */
const monthly = computed(() => {
  const [first, second] = points.value;

  return Boolean(
    first && second && Date.parse(second.date) - Date.parse(first.date) > 20 * 86_400_000,
  );
});
const ticks = computed(() => {
  const all = monthly.value
    ? points.value
    : points.value.filter((point) => new Date(`${point.date}T12:00:00Z`).getUTCDay() === 1);
  const every = Math.ceil(all.length / Math.max(1, width.value / 52));

  return all.filter((_, index) => index % every === 0);
});
</script>
