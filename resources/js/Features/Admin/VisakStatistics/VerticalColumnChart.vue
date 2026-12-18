<template>
  <div ref="containerRef" class="flex min-w-0 flex-col gap-3" data-slot="vertical-column-chart" :data-mode="mode">
    <ChartLegend v-if="!hideLegend" :items="legendItems" />

    <div class="overflow-x-auto">
      <svg
        :width="svgWidth"
        :height="CHART_HEIGHT"
        :viewBox="`0 0 ${svgWidth} ${CHART_HEIGHT}`"
        class="block max-w-none"
        role="list"
        :aria-label="label"
      >
        <!-- Horizontal hairline gridlines + Y-axis labels -->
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
              {{ tick.label }}
            </text>
          </g>
        </g>

        <!-- Columns -->
        <g
          v-for="col in computedColumns"
          :key="col.key"
          role="listitem"
          tabindex="0"
          :data-column="col.key"
          :aria-label="`${col.label}: ${col.displayFigure}`"
          class="cursor-pointer outline-none"
          @pointerenter="onColumnEnter($event, col)"
          @pointermove="onColumnMove($event, col)"
          @pointerleave="onColumnLeave"
          @focus="onColumnFocus($event, col)"
          @blur="onColumnLeave"
        >
          <!-- Column hover / focus highlight band -->
          <rect
            :x="col.bandX"
            :y="MARGIN.top - 4"
            :width="col.bandWidth"
            :height="plotHeight + 4"
            :class="hoveredKey === col.key ? 'fill-secondary/60' : 'fill-transparent'"
          />

          <!-- Normalized full-height track backing -->
          <rect
            v-if="mode === 'normalized'"
            :x="col.barX"
            :y="MARGIN.top"
            :width="col.barWidth"
            :height="plotHeight"
            rx="2"
            class="fill-secondary/50"
          />

          <!-- Stacked vertical segments -->
          <rect
            v-for="segment in col.segments"
            :key="segment.key"
            :data-segment="segment.key"
            :x="col.barX"
            :y="segment.y"
            :width="col.barWidth"
            :height="segment.height"
            rx="2"
            :stroke-width="hoveredKey === col.key ? 1.25 : 1"
            :class="[chartTones[segment.tone].svgTile, 'transition-opacity']"
          />

          <!-- Optional top callout figure -->
          <text
            v-if="col.topLabel"
            :x="col.centerX"
            :y="col.topLabelY"
            text-anchor="middle"
            :class="[
              'text-[11px] tabular-nums',
              col.badge && col.badgeTone
                ? ['font-semibold', chartTones[col.badgeTone].svgInk]
                : (hoveredKey === col.key ? 'fill-foreground font-semibold' : 'fill-muted-foreground font-medium'),
            ]"
            data-slot="column-top-label"
          >
            {{ col.topLabel }}
          </text>

          <!-- Horizontal X-axis unit label -->
          <text
            :x="col.centerX"
            :y="CHART_HEIGHT - 8"
            text-anchor="middle"
            :class="[
              'text-[11px] transition-colors',
              hoveredKey === col.key ? 'fill-foreground font-semibold' : 'fill-muted-foreground font-medium',
            ]"
          >
            {{ col.label }}
          </text>
        </g>

        <!-- Optional dashed reference line (e.g. average active %) -->
        <g v-if="referenceLine" data-slot="column-reference-line" aria-hidden="true">
          <line
            :x1="MARGIN.left"
            :x2="svgWidth - MARGIN.right"
            :y1="referenceLine.y"
            :y2="referenceLine.y"
            class="stroke-foreground/55"
            stroke-width="1"
            stroke-dasharray="4 3"
          />
          <rect
            v-if="referenceLine.label"
            :x="svgWidth - MARGIN.right - referenceLine.labelWidth - 6"
            :y="referenceLine.y - 16"
            :width="referenceLine.labelWidth + 6"
            height="14"
            rx="2"
            class="fill-card"
          />
          <text
            v-if="referenceLine.label"
            :x="svgWidth - MARGIN.right - 3"
            :y="referenceLine.y - 6"
            text-anchor="end"
            class="fill-foreground text-[11px] font-medium tabular-nums"
          >
            {{ referenceLine.label }}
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

import ChartLegend from '@/Components/Statistics/ChartLegend.vue';
import { chartTones } from '@/Components/Statistics/chartTones';
import StatisticsTooltip from '@/Components/Statistics/StatisticsTooltip.vue';

import type { ChartLegendItem, ChartTone, SegmentedBarRow, SegmentedBarSeries, TooltipEntry } from './types';

interface ComputedColumnSegment {
  key: string;
  tone: ChartTone;
  y: number;
  height: number;
  value: number;
}

interface ComputedColumn extends SegmentedBarRow {
  total: number;
  displayFigure: string;
  bandX: number;
  bandWidth: number;
  barX: number;
  barWidth: number;
  centerX: number;
  segments: ComputedColumnSegment[];
  topLabel: string | null;
  topLabelY: number;
}

const props = withDefaults(defineProps<{
  rows: SegmentedBarRow[];
  series: SegmentedBarSeries[];
  label: string;
  /** 'absolute' scales height to the tallest column; 'normalized' fills 0–100% per column. */
  mode?: 'absolute' | 'normalized';
  hideLegend?: boolean;
  /** Hide top callout numbers above regular absolute bars (badges still show). */
  hideTopLabels?: boolean;
  /** Optional dashed horizontal reference value (0..100 in normalized mode, raw count in absolute mode). */
  referenceValue?: number | null;
  referenceLabel?: string;
}>(), {
  mode: 'absolute',
  referenceValue: null,
  referenceLabel: undefined,
});

const CHART_HEIGHT = 192;
const MARGIN = { top: 22, right: 12, bottom: 26, left: 38 };
const MIN_COLUMN_PITCH = 42;
const MAX_BAR_WIDTH = 34;
const SEGMENT_GAP = 1.5;

const containerRef = ref<HTMLElement | null>(null);
const { width: containerWidth } = useElementSize(containerRef);

const plotHeight = CHART_HEIGHT - MARGIN.top - MARGIN.bottom;

const svgWidth = computed(() => {
  const minForColumns = MARGIN.left + MARGIN.right + Math.max(1, props.rows.length) * MIN_COLUMN_PITCH;
  return Math.max(320, minForColumns, Math.floor(containerWidth.value));
});

const legendItems = computed<ChartLegendItem[]>(() => props.series.map(item => ({
  key: item.key,
  label: item.label,
  tone: item.tone,
})));

const rowTotal = (row: SegmentedBarRow) => props.series.reduce((sum, item) => sum + (row.values[item.key] ?? 0), 0);

const yScale = computed(() => {
  if (props.mode === 'normalized') {
    return scaleLinear().domain([0, 100]).range([MARGIN.top + plotHeight, MARGIN.top]);
  }
  const maxVal = Math.max(1, ...props.rows.map(rowTotal));
  return scaleLinear().domain([0, maxVal]).nice().range([MARGIN.top + plotHeight, MARGIN.top]);
});

const yTicks = computed(() => {
  const ticks = props.mode === 'normalized' ? [0, 50, 100] : yScale.value.ticks(4).filter(Number.isInteger);
  return ticks.map(value => ({
    value,
    y: yScale.value(value),
    label: props.mode === 'normalized' ? `${value}%` : String(value),
  }));
});

const xBand = computed(() => scaleBand<string>()
  .domain(props.rows.map(row => row.key))
  .range([MARGIN.left, svgWidth.value - MARGIN.right])
  .paddingInner(0.24)
  .paddingOuter(0.14));

const computedColumns = computed<ComputedColumn[]>(() => {
  const band = xBand.value;
  const bandW = band.bandwidth();
  const barW = Math.max(12, Math.min(MAX_BAR_WIDTH, bandW));
  const baselineY = MARGIN.top + plotHeight;

  return props.rows.map((row) => {
    const total = rowTotal(row);
    const bandX = band(row.key) ?? MARGIN.left;
    const centerX = bandX + bandW / 2;
    const barX = centerX - barW / 2;

    const nonZero = props.series.filter(item => (row.values[item.key] ?? 0) > 0);
    const totalGap = Math.max(0, nonZero.length - 1) * SEGMENT_GAP;
    const columnTopY = props.mode === 'normalized'
      ? (total > 0 ? MARGIN.top : baselineY)
      : yScale.value(total);
    const availableHeight = Math.max(0, baselineY - columnTopY - totalGap);

    let cursorY = baselineY;
    const segments: ComputedColumnSegment[] = nonZero.map((item) => {
      const value = row.values[item.key] ?? 0;
      const ratio = total > 0 ? value / total : 0;
      const height = Math.max(3, ratio * availableHeight);
      cursorY -= height;
      const seg: ComputedColumnSegment = {
        key: item.key,
        tone: item.tone,
        y: cursorY,
        height,
        value,
      };
      cursorY -= SEGMENT_GAP;
      return seg;
    });

    // Clamp top segment inside plot area if minimum-height clamping overflowed slightly.
    const topMost = segments[segments.length - 1];
    if (topMost && topMost.y < MARGIN.top) {
      const overflow = MARGIN.top - topMost.y;
      topMost.y = MARGIN.top;
      topMost.height = Math.max(2, topMost.height - overflow);
    }

    const topSegmentY = topMost ? topMost.y : baselineY;
    const topLabel = row.badge ?? (!props.hideTopLabels && props.mode === 'absolute' ? String(total) : null);

    return {
      ...row,
      total,
      displayFigure: row.figure ?? String(total),
      bandX: bandX - band.step() * 0.12,
      bandWidth: band.step(),
      barX,
      barWidth: barW,
      centerX,
      segments,
      topLabel,
      topLabelY: Math.max(12, topSegmentY - 6),
    };
  });
});

const referenceLine = computed(() => {
  if (props.referenceValue === null || props.referenceValue === undefined) {
    return null;
  }
  const y = yScale.value(props.referenceValue);
  if (y < MARGIN.top || y > MARGIN.top + plotHeight) {
    return null;
  }
  const label = props.referenceLabel;

  return {
    y,
    label,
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

function showTooltip(col: ComputedColumn, x: number, y: number): void {
  hoveredKey.value = col.key;
  tooltip.title = col.label;
  tooltip.subtitle = col.displayFigure;
  tooltip.entries = props.series.map((item) => {
    const value = col.values[item.key] ?? 0;
    const pct = col.total > 0 ? Math.round((value / col.total) * 100) : 0;
    return {
      key: item.key,
      label: item.label,
      tone: item.tone,
      value,
      detail: col.total > 0 ? ` (${pct}%)` : undefined,
    };
  });
  tooltip.note = col.note;
  tooltip.x = x;
  tooltip.y = y;
  tooltip.visible = true;
}

function onColumnEnter(event: PointerEvent, col: ComputedColumn): void {
  showTooltip(col, event.clientX, event.clientY);
}

function onColumnMove(event: PointerEvent, col: ComputedColumn): void {
  if (hoveredKey.value !== col.key) {
    showTooltip(col, event.clientX, event.clientY);
    return;
  }
  tooltip.x = event.clientX;
  tooltip.y = event.clientY;
}

function onColumnFocus(event: FocusEvent, col: ComputedColumn): void {
  const rect = (event.currentTarget as SVGGElement | null)?.getBoundingClientRect();
  if (!rect) {
    return;
  }
  showTooltip(col, rect.left + rect.width / 2, rect.top + 24);
}

function onColumnLeave(): void {
  hoveredKey.value = null;
  tooltip.visible = false;
}
</script>
