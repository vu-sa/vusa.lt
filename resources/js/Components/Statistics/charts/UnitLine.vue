<template>
  <div ref="root" class="min-w-0">
    <svg :width :height class="block" role="group" :aria-label="label">
      <g v-for="tick in [0, 25, 50, 75, 100]" :key="tick">
        <line :x1="scale(tick)" :x2="scale(tick)" :y1="8" :y2="base" class="stroke-border" />
        <text
          :x="scale(tick)"
          :y="base + 18"
          text-anchor="middle"
          class="fill-muted-foreground text-2xs tabular-nums"
        >
          {{ tick }}%
        </text>
      </g>
      <line :x1="scale(0)" :x2="scale(100)" :y1="base" :y2="base" class="stroke-foreground/50" />
      <line
        v-if="average !== null"
        :x1="scale(average)"
        :x2="scale(average)"
        y1="18"
        :y2="base"
        class="stroke-foreground"
        stroke-width="1.5"
        stroke-dasharray="6 4"
      />
      <text
        v-if="average !== null"
        :x="scale(average) + (average > 60 ? -6 : 6)"
        y="14"
        :text-anchor="average > 60 ? 'end' : 'start'"
        class="fill-foreground text-2xs font-medium"
      >
        {{ $t('charts.average_value', { value: String(average) }) }}
      </text>
      <g
        v-for="chip in chips"
        :key="chip.key"
        :transform="`translate(${chip.x}, ${chip.y})`"
        role="button"
        tabindex="0"
        :aria-label="`${chip.label} ${chip.value}%`"
        class="cursor-pointer"
        v-on="mark(chip.label, `${chip.value}%`)"
        @click="emit('select', chip.key)"
        @keydown.enter.prevent="emit('select', chip.key)"
        @keydown.space.prevent="emit('select', chip.key)"
      >
        <rect
          :x="-CHIP / 2"
          y="-11"
          :width="CHIP"
          height="22"
          rx="11"
          :style="
            chip.value >= (average ?? 0)
              ? { fill: 'var(--foreground)', stroke: 'var(--foreground)' }
              : { fill: 'var(--card)', stroke: 'var(--foreground)' }
          "
          stroke-width="1.25"
        />
        <text
          text-anchor="middle"
          dominant-baseline="central"
          class="text-2xs font-semibold"
          :style="{ fill: chip.value >= (average ?? 0) ? 'var(--card)' : 'var(--foreground)' }"
        >
          {{ chip.label }}
        </text>
      </g>
    </svg>
    <StatisticsTooltip v-bind="tooltip" />
  </div>
</template>

<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { scaleLinear } from 'd3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import StatisticsTooltip from '../StatisticsTooltip.vue';
import { plotStyle } from './plotTones';
import { useMarkTooltip } from './useMarkTooltip';

/** Every unit stands at its own rate on one line; near ones stack. Filled is above the average, hollow below. */
const props = defineProps<{
  units: Array<{ key: string; label: string; value: number }>;
  average: number | null;
  label: string;
}>();

const emit = defineEmits<{ select: [key: string] }>();

const CHIP = 50;
const ROW = 26;
const root = ref<HTMLElement>();
const { width: measured } = useElementSize(root);
const width = computed(() => Math.max(300, measured.value));
const scale = computed(() =>
  scaleLinear()
    .domain([0, 100])
    .range([28, width.value - 28]),
);
const { tooltip, mark } = useMarkTooltip();

const placed = computed(() => {
  const lanes: number[] = [];

  return [...props.units]
    .sort((a, b) => a.value - b.value)
    .map((unit) => {
      const x = scale.value(unit.value);
      const free = lanes.findIndex((end) => end <= x - CHIP - 3);
      const lane = free === -1 ? lanes.length : free;
      lanes[lane] = x;

      return { ...unit, x, lane };
    });
});
const base = computed(() => 40 + (Math.max(0, ...placed.value.map((unit) => unit.lane)) + 1) * ROW);
const height = computed(() => base.value + 26);
const chips = computed(() =>
  placed.value.map((unit) => ({ ...unit, y: base.value - 16 - unit.lane * ROW })),
);
</script>
