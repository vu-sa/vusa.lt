<template>
  <div ref="containerRef" class="flex min-w-0 flex-col gap-3" data-slot="lollipop-rate-chart">
    <div class="overflow-x-auto">
      <svg
        :width="svgWidth"
        :height="CHART_HEIGHT"
        :viewBox="`0 0 ${svgWidth} ${CHART_HEIGHT}`"
        class="block max-w-none"
        role="list"
        :aria-label="label"
      >
        <!-- Horizontal percentage gridlines -->
        <g aria-hidden="true">
          <g v-for="tick in yTicks" :key="tick.value">
            <line
              :x1="MARGIN.left"
              :x2="svgWidth - MARGIN.right"
              :y1="tick.y"
              :y2="tick.y"
              :class="tick.value === 0 ? 'stroke-border' : 'stroke-border/60'"
            />
            <text
              :x="MARGIN.left - 8"
              :y="tick.y"
              dominant-baseline="central"
              text-anchor="end"
              class="fill-muted-foreground text-[11px] tabular-nums"
            >
              {{ tick.value }}%
            </text>
          </g>
        </g>

        <!-- Dashed overall average benchmark line -->
        <g v-if="averageLine" data-slot="lollipop-average-line" aria-hidden="true">
          <line
            :x1="MARGIN.left"
            :x2="svgWidth - MARGIN.right"
            :y1="averageLine.y"
            :y2="averageLine.y"
            class="stroke-foreground/55"
            stroke-width="1"
            stroke-dasharray="4 3"
          />
          <rect
            v-if="averageLine.label"
            :x="svgWidth - MARGIN.right - averageLine.labelWidth - 6"
            :y="averageLine.labelY - 10"
            :width="averageLine.labelWidth + 6"
            height="14"
            rx="2"
            class="fill-card"
          />
          <text
            v-if="averageLine.label"
            :x="svgWidth - MARGIN.right - 3"
            :y="averageLine.labelY"
            text-anchor="end"
            class="fill-foreground text-[11px] font-medium tabular-nums"
          >
            {{ averageLine.label }}
          </text>
        </g>

        <!-- Lollipop stems + dots -->
        <g
          v-for="point in points"
          :key="point.item.key"
          role="listitem"
          tabindex="0"
          :data-lollipop="point.item.key"
          :aria-label="`${point.item.label}: ${point.item.pct}% (${point.item.numerator}/${point.item.denominator})`"
          class="cursor-pointer outline-none"
          @pointerenter="onPointEnter($event, point.item)"
          @pointermove="onPointMove($event, point.item)"
          @pointerleave="onPointLeave"
          @focus="onPointFocus($event, point.item)"
          @blur="onPointLeave"
        >
          <rect
            :x="point.bandX"
            :y="MARGIN.top - 6"
            :width="point.bandWidth"
            :height="plotHeight + 6"
            :class="hoveredKey === point.item.key ? 'fill-secondary/60' : 'fill-transparent'"
          />

          <line
            :x1="point.cx"
            :x2="point.cx"
            :y1="baselineY"
            :y2="point.cy"
            stroke-width="2"
            :class="hoveredKey === point.item.key ? 'stroke-foreground/50' : 'stroke-border'"
          />

          <circle
            :cx="point.cx"
            :cy="point.cy"
            :r="hoveredKey === point.item.key ? 7 : 6"
            stroke-width="1.5"
            :class="[chartTones[point.item.tone].svgTile, 'transition-all']"
          />
          <circle
            :cx="point.cx"
            :cy="point.cy"
            r="2.5"
            :class="chartTones[point.item.tone].svgInk"
          />

          <text
            :x="point.cx"
            :y="Math.max(12, point.cy - 11)"
            text-anchor="middle"
            :class="[
              'text-[11px] font-semibold tabular-nums',
              hoveredKey === point.item.key ? 'fill-foreground' : chartTones[point.item.tone].svgInk,
            ]"
          >
            {{ point.item.pct }}%
          </text>

          <text
            :x="point.cx"
            :y="CHART_HEIGHT - 8"
            text-anchor="middle"
            :class="[
              'text-[11px] transition-colors',
              hoveredKey === point.item.key ? 'fill-foreground font-semibold' : 'fill-muted-foreground font-medium',
            ]"
          >
            {{ point.item.label }}
          </text>
        </g>
      </svg>
    </div>

    <StatisticsTooltip
      :visible="tooltip.visible"
      :x="tooltip.x"
      :y="tooltip.y"
      :title="tooltip.title"
      :subtitle="tooltip.subtitle"
      :entries="tooltip.entries"
      :note="tooltip.note"
    />
  </div>
</template>

<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { scaleBand, scaleLinear } from 'd3';
import { computed, reactive, ref } from 'vue';

import { chartTones } from '@/Components/Statistics/chartTones';
import StatisticsTooltip from '@/Components/Statistics/StatisticsTooltip.vue';

import type { LollipopItem, TooltipEntry } from './types';

const props = withDefaults(defineProps<{
  items: LollipopItem[];
  label: string;
  averagePct?: number | null;
  averageLabel?: string;
}>(), {
  averagePct: null,
  averageLabel: undefined,
});

const CHART_HEIGHT = 192;
const MARGIN = { top: 26, right: 14, bottom: 26, left: 38 };
const MIN_PITCH = 46;

const containerRef = ref<HTMLElement | null>(null);
const { width: containerWidth } = useElementSize(containerRef);

const plotHeight = CHART_HEIGHT - MARGIN.top - MARGIN.bottom;
const baselineY = MARGIN.top + plotHeight;

const svgWidth = computed(() => {
  const minForItems = MARGIN.left + MARGIN.right + Math.max(1, props.items.length) * MIN_PITCH;
  return Math.max(320, minForItems, Math.floor(containerWidth.value));
});

const yScale = scaleLinear().domain([0, 100]).range([baselineY, MARGIN.top]);

const yTicks = [0, 25, 50, 75, 100].map(value => ({
  value,
  y: yScale(value),
}));

const xBand = computed(() => scaleBand<string>()
  .domain(props.items.map(item => item.key))
  .range([MARGIN.left, svgWidth.value - MARGIN.right])
  .paddingInner(0.16)
  .paddingOuter(0.14));

const points = computed(() => {
  const band = xBand.value;
  const bandW = band.bandwidth();

  return props.items.map((item) => {
    const bandX = band(item.key) ?? MARGIN.left;
    const cx = bandX + bandW / 2;

    return {
      item,
      cx,
      cy: yScale(Math.max(0, Math.min(100, item.pct))),
      bandX: bandX - band.step() * 0.08,
      bandWidth: band.step(),
    };
  });
});

const averageLine = computed(() => {
  if (props.averagePct === null || props.averagePct === undefined) {
    return null;
  }
  const clamped = Math.max(0, Math.min(100, props.averagePct));
  const y = yScale(clamped);
  const label = props.averageLabel;

  return {
    y,
    label,
    labelY: clamped > 88 ? y + 13 : y - 5,
    labelWidth: label ? Math.ceil(label.length * 6.4) + 6 : 0,
  };
});

const hoveredKey = ref<string | null>(null);
const tooltip = reactive<{
  visible: boolean;
  x: number;
  y: number;
  title: string;
  subtitle?: string;
  entries: TooltipEntry[];
  note?: string;
}>({ visible: false, x: 0, y: 0, title: '', entries: [] });

function showTooltip(item: LollipopItem, x: number, y: number): void {
  hoveredKey.value = item.key;
  tooltip.title = item.label;
  tooltip.subtitle = `${item.pct}% (${item.numerator} / ${item.denominator})`;
  tooltip.entries = item.entries;
  tooltip.note = item.note;
  tooltip.x = x;
  tooltip.y = y;
  tooltip.visible = true;
}

function onPointEnter(event: PointerEvent, item: LollipopItem): void {
  showTooltip(item, event.clientX, event.clientY);
}

function onPointMove(event: PointerEvent, item: LollipopItem): void {
  if (hoveredKey.value !== item.key) {
    showTooltip(item, event.clientX, event.clientY);
    return;
  }
  tooltip.x = event.clientX;
  tooltip.y = event.clientY;
}

function onPointFocus(event: FocusEvent, item: LollipopItem): void {
  const rect = (event.currentTarget as SVGGElement | null)?.getBoundingClientRect();
  if (!rect) {
    return;
  }
  showTooltip(item, rect.left + rect.width / 2, rect.top + 24);
}

function onPointLeave(): void {
  hoveredKey.value = null;
  tooltip.visible = false;
}
</script>
