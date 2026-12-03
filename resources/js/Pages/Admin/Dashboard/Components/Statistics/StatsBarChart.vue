<template>
  <svg
    ref="svgRef"
    :viewBox="`0 0 ${WIDTH} ${height}`"
    class="block h-auto w-full max-w-2xl"
    role="img"
    :aria-label="label"
    data-slot="stats-bar-chart"
  >
    <g v-for="(row, index) in rows" :key="row.key" :transform="`translate(0, ${index * ROW})`" :data-bar="row.key">
      <text :x="LABEL_WIDTH - 12" :y="BAR / 2" dominant-baseline="central" text-anchor="end" class="fill-muted-foreground text-[13px]">
        {{ row.label }}
      </text>
      <rect :x="LABEL_WIDTH" y="0" :width="Math.max(row.width, row.value > 0 ? 2 : 0)" :height="BAR" :class="barClass" />
      <text
        :x="LABEL_WIDTH + row.width + 8"
        :y="BAR / 2"
        dominant-baseline="central"
        class="fill-foreground text-[13px] font-semibold tabular-nums"
      >
        {{ row.value }}
      </text>
    </g>
  </svg>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';

import type { BarDatum } from './types';

/** Horizontal bars: type names are long and phones are narrow, so labels sit left, values right. */
const props = withDefaults(defineProps<{
  data: BarDatum[];
  /** The chart's accessible name. */
  label: string;
  /** A single series is the brand; a series that is a status passes its status fill. */
  barClass?: string;
}>(), {
  barClass: 'fill-brand-fill',
});

const WIDTH = 560;
const LABEL_WIDTH = 190;
const VALUE_SPACE = 48;
const BAR = 22;
const ROW = 32;

const svgRef = ref<SVGSVGElement | null>(null);

const max = computed(() => Math.max(1, ...props.data.map(datum => datum.value)));
const height = computed(() => Math.max(ROW, props.data.length * ROW - (ROW - BAR)));

const rows = computed(() => props.data.map(datum => ({
  ...datum,
  width: (datum.value / max.value) * (WIDTH - LABEL_WIDTH - VALUE_SPACE),
})));

defineExpose({ svg: svgRef });
</script>
