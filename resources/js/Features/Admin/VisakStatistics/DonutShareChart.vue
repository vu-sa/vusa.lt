<template>
  <div class="@container/donut min-w-0">
    <div class="flex min-w-0 flex-col gap-4 @md/donut:flex-row @md/donut:items-center @md/donut:gap-6" data-slot="donut-share-chart">
      <div class="relative flex shrink-0 items-center justify-center self-center">
        <svg
          :width="SIZE"
          :height="SIZE"
          :viewBox="`0 0 ${SIZE} ${SIZE}`"
          class="block shrink-0"
          role="img"
          :aria-label="label"
        >
          <g :transform="`translate(${SIZE / 2}, ${SIZE / 2})`">
            <path
              v-for="slice in slices"
              :key="slice.segment.key"
              :d="slice.path"
              :data-donut-slice="slice.segment.key"
              role="button"
              tabindex="0"
              :aria-label="`${slice.segment.label}: ${slice.segment.value} (${slice.pct}%)`"
              :stroke-width="hoveredKey === slice.segment.key ? 1.75 : 1"
              :class="[
                'cursor-pointer outline-none transition-opacity',
                chartTones[slice.segment.tone].svgTile,
                hoveredKey && hoveredKey !== slice.segment.key ? 'opacity-45' : 'opacity-100',
              ]"
              @pointerenter="onEnter($event, slice)"
              @pointermove="onMove($event, slice)"
              @pointerleave="onLeave"
              @focus="onFocus($event, slice)"
              @blur="onLeave"
            />
            <text
              x="0"
              :y="centerLabel ? -5 : 0"
              dominant-baseline="central"
              text-anchor="middle"
              class="fill-foreground text-[22px] font-semibold tabular-nums"
              data-slot="donut-total"
            >
              {{ total }}
            </text>
            <text
              v-if="centerLabel"
              x="0"
              y="14"
              dominant-baseline="central"
              text-anchor="middle"
              class="fill-muted-foreground text-[11px]"
            >
              {{ centerLabel }}
            </text>
          </g>
        </svg>
      </div>

      <ul class="min-w-0 flex-1 divide-y divide-border border-y border-border" :aria-label="label">
        <li
          v-for="slice in allRows"
          :key="slice.segment.key"
          tabindex="0"
          :data-donut-row="slice.segment.key"
          :class="[
            'flex items-center justify-between gap-3 py-2 text-[13px] outline-none transition-colors',
            'focus-visible:bg-secondary/60',
            hoveredKey === slice.segment.key ? 'bg-secondary/50' : 'hover:bg-secondary/40',
          ]"
          @pointerenter="onEnter($event, slice)"
          @pointermove="onMove($event, slice)"
          @pointerleave="onLeave"
          @focus="onFocus($event, slice)"
          @blur="onLeave"
        >
          <span class="flex min-w-0 items-center gap-2">
            <span :class="['inline-block size-3 shrink-0 border', chartTones[slice.segment.tone].swatch]" aria-hidden="true" />
            <span class="truncate text-foreground">{{ slice.segment.label }}</span>
          </span>
          <span class="flex shrink-0 items-baseline gap-2 tabular-nums">
            <span class="font-semibold text-foreground">{{ slice.pct }}%</span>
            <span class="w-8 text-right text-xs text-muted-foreground">{{ slice.segment.value }}</span>
          </span>
        </li>
      </ul>

      <StatisticsTooltip
        :visible="tooltip.visible"
        :x="tooltip.x"
        :y="tooltip.y"
        :title="tooltip.title"
        :subtitle="tooltip.subtitle"
        :entries="tooltip.entries"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { arc, pie, type PieArcDatum } from 'd3';
import { computed, reactive, ref } from 'vue';

import { chartTones } from '@/Components/Statistics/chartTones';
import StatisticsTooltip from '@/Components/Statistics/StatisticsTooltip.vue';

import type { DonutSegment, TooltipEntry } from './types';

interface DonutRow {
  segment: DonutSegment;
  pct: number;
  path: string;
}

const props = defineProps<{
  segments: DonutSegment[];
  label: string;
  centerLabel?: string;
}>();

const SIZE = 156;
const INNER_RADIUS = 50;
const OUTER_RADIUS = 72;

const total = computed(() => props.segments.reduce((sum, item) => sum + item.value, 0));

const arcGenerator = arc<PieArcDatum<DonutSegment>>()
  .innerRadius(INNER_RADIUS)
  .outerRadius(OUTER_RADIUS)
  .padAngle(0.025)
  .cornerRadius(2);

const pieGenerator = pie<DonutSegment>()
  .sort(null)
  .value(item => item.value);

const slices = computed<DonutRow[]>(() => {
  const nonZero = props.segments.filter(item => item.value > 0);
  const arcs = pieGenerator(nonZero);

  return arcs.map(datum => ({
    segment: datum.data,
    pct: total.value > 0 ? Math.round((datum.data.value / total.value) * 100) : 0,
    path: arcGenerator(datum) ?? '',
  }));
});

const allRows = computed<DonutRow[]>(() => {
  const pathByKey = new Map(slices.value.map(slice => [slice.segment.key, slice.path]));

  return props.segments.map(segment => ({
    segment,
    pct: total.value > 0 ? Math.round((segment.value / total.value) * 100) : 0,
    path: pathByKey.get(segment.key) ?? '',
  }));
});

const hoveredKey = ref<string | null>(null);
const tooltip = reactive<{
  visible: boolean;
  x: number;
  y: number;
  title: string;
  subtitle?: string;
  entries: TooltipEntry[];
}>({ visible: false, x: 0, y: 0, title: '', entries: [] });

function showTooltip(row: DonutRow, x: number, y: number): void {
  hoveredKey.value = row.segment.key;
  tooltip.title = row.segment.label;
  tooltip.subtitle = `${row.pct}%`;
  tooltip.entries = [{
    key: row.segment.key,
    label: props.centerLabel ?? row.segment.label,
    tone: row.segment.tone,
    value: row.segment.value,
    detail: total.value > 0 ? ` / ${total.value}` : undefined,
  }];
  tooltip.x = x;
  tooltip.y = y;
  tooltip.visible = true;
}

function onEnter(event: PointerEvent, row: DonutRow): void {
  showTooltip(row, event.clientX, event.clientY);
}

function onMove(event: PointerEvent, row: DonutRow): void {
  if (hoveredKey.value !== row.segment.key) {
    showTooltip(row, event.clientX, event.clientY);
    return;
  }
  tooltip.x = event.clientX;
  tooltip.y = event.clientY;
}

function onFocus(event: FocusEvent, row: DonutRow): void {
  const rect = (event.currentTarget as Element | null)?.getBoundingClientRect();
  if (!rect) {
    return;
  }
  showTooltip(row, rect.left + rect.width / 2, rect.bottom);
}

function onLeave(): void {
  hoveredKey.value = null;
  tooltip.visible = false;
}
</script>
