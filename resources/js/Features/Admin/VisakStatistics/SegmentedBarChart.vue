<template>
  <div class="@container/bars flex min-w-0 flex-col gap-3" data-slot="segmented-bar-chart">
    <ChartLegend v-if="!hideLegend" :items="legendItems" />

    <div class="border-t border-border" role="list" :aria-label="label">
      <div
        v-for="(row, rowIndex) in computedRows"
        :key="row.key"
        role="listitem"
        tabindex="0"
        :data-bar-row="row.key"
        :class="[
          'grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1 border-b border-border py-1.5 outline-none transition-colors',
          '@lg/bars:grid-cols-[var(--bar-label-w,11rem)_minmax(0,1fr)_var(--bar-figure-w,4.5rem)] @lg/bars:gap-y-0',
          'focus-visible:bg-secondary/60',
          hoveredKey === row.key ? 'bg-secondary/50' : 'hover:bg-secondary/40',
        ]"
        :style="{ '--bar-label-w': labelWidth, '--bar-figure-w': figureWidth }"
        @pointerenter="onRowEnter($event, row)"
        @pointermove="onRowMove($event, row)"
        @pointerleave="onRowLeave"
        @focus="onRowFocus($event, row)"
        @blur="onRowLeave"
      >
        <span class="min-w-0 truncate text-[13px] text-foreground" :class="rowWeightClass">
          {{ row.label }}
        </span>

        <span class="text-right text-[13px] font-semibold text-foreground tabular-nums @lg/bars:order-3">
          {{ row.displayFigure }}
        </span>

        <div :ref="el => setTrackRef(el, rowIndex)" class="col-span-2 min-w-0 @lg/bars:order-2 @lg/bars:col-span-1">
          <svg
            :width="trackWidth"
            :height="BAR_HEIGHT"
            :viewBox="`0 0 ${trackWidth} ${BAR_HEIGHT}`"
            class="block max-w-full overflow-visible"
            aria-hidden="true"
          >
            <rect
              v-if="mode === 'normalized'"
              x="0"
              y="0"
              :width="trackWidth"
              :height="BAR_HEIGHT"
              rx="2"
              class="fill-secondary/60"
            />
            <g v-for="segment in row.segments" :key="segment.key" :data-segment="segment.key">
              <rect
                :x="segment.x"
                y="0.5"
                :width="segment.width"
                :height="BAR_HEIGHT - 1"
                rx="2"
                stroke-width="1"
                :class="[chartTones[segment.tone].svgTile, 'transition-opacity']"
              />
              <text
                v-if="segment.showValue"
                :x="segment.x + segment.width / 2"
                :y="BAR_HEIGHT / 2"
                dominant-baseline="central"
                text-anchor="middle"
                :class="['text-[11px] font-semibold tabular-nums', chartTones[segment.tone].svgInk]"
              >
                {{ segment.label }}
              </text>
            </g>
          </svg>
        </div>
      </div>

      <div
        v-if="totalsRow"
        role="listitem"
        tabindex="0"
        data-slot="segmented-bar-totals"
        :class="[
          'grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1 border-t border-foreground/40 border-b border-b-border py-1.5 outline-none transition-colors',
          '@lg/bars:grid-cols-[var(--bar-label-w,11rem)_minmax(0,1fr)_var(--bar-figure-w,4.5rem)] @lg/bars:gap-y-0',
          'focus-visible:bg-secondary/60',
          hoveredKey === totalsRow.key ? 'bg-secondary/50' : 'hover:bg-secondary/40',
        ]"
        :style="{ '--bar-label-w': labelWidth, '--bar-figure-w': figureWidth }"
        @pointerenter="onRowEnter($event, totalsRow)"
        @pointermove="onRowMove($event, totalsRow)"
        @pointerleave="onRowLeave"
        @focus="onRowFocus($event, totalsRow)"
        @blur="onRowLeave"
      >
        <span class="min-w-0 truncate text-[13px] font-semibold text-foreground">
          {{ totalsRow.label }}
        </span>
        <span class="text-right text-[13px] font-semibold text-foreground tabular-nums @lg/bars:order-3">
          {{ totalsRow.displayFigure }}
        </span>
        <div class="col-span-2 min-w-0 @lg/bars:order-2 @lg/bars:col-span-1">
          <svg
            :width="trackWidth"
            :height="BAR_HEIGHT"
            :viewBox="`0 0 ${trackWidth} ${BAR_HEIGHT}`"
            class="block max-w-full overflow-visible"
            aria-hidden="true"
          >
            <rect
              v-if="mode === 'normalized'"
              x="0"
              y="0"
              :width="trackWidth"
              :height="BAR_HEIGHT"
              rx="2"
              class="fill-secondary/60"
            />
            <g v-for="segment in totalsRow.segments" :key="segment.key" :data-segment="segment.key">
              <rect
                :x="segment.x"
                y="0.5"
                :width="segment.width"
                :height="BAR_HEIGHT - 1"
                rx="2"
                stroke-width="1"
                :class="chartTones[segment.tone].svgTile"
              />
              <text
                v-if="segment.showValue"
                :x="segment.x + segment.width / 2"
                :y="BAR_HEIGHT / 2"
                dominant-baseline="central"
                text-anchor="middle"
                :class="['text-[11px] font-semibold tabular-nums', chartTones[segment.tone].svgInk]"
              >
                {{ segment.label }}
              </text>
            </g>
          </svg>
        </div>
      </div>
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
import { scaleLinear } from 'd3';
import { computed, reactive, ref, type ComponentPublicInstance } from 'vue';

import ChartLegend from '@/Components/Statistics/ChartLegend.vue';
import { chartTones } from '@/Components/Statistics/chartTones';
import StatisticsTooltip from '@/Components/Statistics/StatisticsTooltip.vue';

import type { ChartLegendItem, ChartTone, SegmentedBarRow, SegmentedBarSeries, TooltipEntry } from './types';

interface ComputedSegment {
  key: string;
  tone: ChartTone;
  x: number;
  width: number;
  value: number;
  label: string;
  showValue: boolean;
}

interface ComputedRow extends SegmentedBarRow {
  total: number;
  displayFigure: string;
  segments: ComputedSegment[];
}

const props = withDefaults(defineProps<{
  rows: SegmentedBarRow[];
  series: SegmentedBarSeries[];
  label: string;
  /** 'absolute' scales bars to the largest row; 'normalized' fills 100% of the track per row. */
  mode?: 'absolute' | 'normalized';
  totals?: SegmentedBarRow | null;
  labelWidth?: string;
  figureWidth?: string;
  hideLegend?: boolean;
  boldLabels?: boolean;
  /** Unit suffix in tooltips (e.g. 'pos.'). */
  unitLabel?: string;
}>(), {
  mode: 'absolute',
  totals: null,
  labelWidth: '11rem',
  figureWidth: '4.5rem',
  unitLabel: undefined,
});

const BAR_HEIGHT = 18;
const SEGMENT_GAP = 2;
const MIN_TRACK_WIDTH = 160;

const firstTrackRef = ref<HTMLElement | null>(null);
const { width: measuredWidth } = useElementSize(firstTrackRef);
const trackWidth = computed(() => Math.max(MIN_TRACK_WIDTH, Math.floor(measuredWidth.value)));

function setTrackRef(el: Element | ComponentPublicInstance | null, index: number): void {
  if (index === 0) {
    firstTrackRef.value = el instanceof HTMLElement ? el : null;
  }
}

const rowWeightClass = computed(() => (props.boldLabels ? 'font-semibold' : 'font-normal'));

const legendItems = computed<ChartLegendItem[]>(() => props.series.map(item => ({
  key: item.key,
  label: item.label,
  tone: item.tone,
})));

const rowTotal = (row: SegmentedBarRow) => props.series.reduce((sum, item) => sum + (row.values[item.key] ?? 0), 0);

const maxTotal = computed(() => Math.max(1, ...props.rows.map(rowTotal)));

function layoutRow(row: SegmentedBarRow, scaleMax: number): ComputedRow {
  const total = rowTotal(row);
  const nonZero = props.series.filter(item => (row.values[item.key] ?? 0) > 0);
  const totalGap = Math.max(0, nonZero.length - 1) * SEGMENT_GAP;
  const usableWidth = Math.max(1, trackWidth.value - totalGap);
  const domainMax = props.mode === 'normalized' ? Math.max(1, total) : scaleMax;
  const xScale = scaleLinear().domain([0, domainMax]).range([0, usableWidth]);

  let cursor = 0;
  const segments: ComputedSegment[] = nonZero.map((item) => {
    const value = row.values[item.key] ?? 0;
    const rawWidth = xScale(value);
    const width = Math.max(4, rawWidth);
    const pct = total > 0 ? Math.round((value / total) * 100) : 0;
    const textLabel = props.mode === 'normalized' ? `${pct}%` : String(value);
    const segment: ComputedSegment = {
      key: item.key,
      tone: item.tone,
      x: cursor,
      width,
      value,
      label: textLabel,
      showValue: width >= (textLabel.length * 7 + 10),
    };
    cursor += width + SEGMENT_GAP;

    return segment;
  });

  // Clamp last segment if minimum-width adjustments overflowed the track slightly.
  const overflow = cursor - SEGMENT_GAP - trackWidth.value;
  if (overflow > 0 && segments.length > 0) {
    const last = segments[segments.length - 1]!;
    last.width = Math.max(2, last.width - overflow);
    last.showValue = last.width >= (last.label.length * 7 + 10);
  }

  return {
    ...row,
    total,
    displayFigure: row.figure ?? String(total),
    segments,
  };
}

const computedRows = computed(() => props.rows.map(row => layoutRow(row, maxTotal.value)));
const totalsRow = computed(() => (props.totals ? layoutRow(props.totals, Math.max(1, rowTotal(props.totals))) : null));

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

function buildTooltip(row: ComputedRow, x: number, y: number): void {
  hoveredKey.value = row.key;
  tooltip.title = row.label;
  tooltip.subtitle = props.unitLabel ? `${row.displayFigure} · ${row.total} ${props.unitLabel}` : row.displayFigure;
  tooltip.entries = props.series.map((item) => {
    const value = row.values[item.key] ?? 0;
    const pct = row.total > 0 ? Math.round((value / row.total) * 100) : 0;
    return {
      key: item.key,
      label: item.label,
      tone: item.tone,
      value,
      detail: row.total > 0 ? ` (${pct}%)` : undefined,
    };
  });
  tooltip.note = row.note;
  tooltip.x = x;
  tooltip.y = y;
  tooltip.visible = true;
}

function onRowEnter(event: PointerEvent, row: ComputedRow): void {
  buildTooltip(row, event.clientX, event.clientY);
}

function onRowMove(event: PointerEvent, row: ComputedRow): void {
  if (hoveredKey.value !== row.key) {
    buildTooltip(row, event.clientX, event.clientY);
    return;
  }
  tooltip.x = event.clientX;
  tooltip.y = event.clientY;
}

function onRowFocus(event: FocusEvent, row: ComputedRow): void {
  const rect = (event.currentTarget as HTMLElement | null)?.getBoundingClientRect();
  if (!rect) {
    return;
  }
  buildTooltip(row, rect.left + rect.width / 2, rect.bottom);
}

function onRowLeave(): void {
  hoveredKey.value = null;
  tooltip.visible = false;
}
</script>
