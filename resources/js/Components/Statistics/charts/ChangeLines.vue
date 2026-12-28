<template>
  <div ref="root" class="min-w-0">
    <svg :width :height="HEIGHT" class="block" role="img" :aria-label="label">
      <text :x="left" y="12" text-anchor="middle" class="fill-muted-foreground text-2xs">
        {{ from }}
      </text>
      <text :x="right" y="12" text-anchor="middle" class="fill-muted-foreground text-2xs">
        {{ to }}
      </text>
      <line
        v-for="x in [left, right]"
        :key="x"
        :x1="x"
        :x2="x"
        y1="22"
        :y2="HEIGHT - 6"
        class="stroke-border"
      />
      <g
        v-for="line in lines"
        :key="line.key"
        :opacity="active && active !== line.key ? 0.3 : 1"
        @pointerenter="active = line.key"
        @pointerleave="active = null"
      >
        <g v-on="mark(line.label, `${line.before}% → ${line.value}%`)">
          <line
            :x1="left"
            :x2="right"
            :y1="line.y1"
            :y2="line.y2"
            stroke="transparent"
            stroke-width="12"
          />
          <line
            :x1="left"
            :x2="right"
            :y1="line.y1"
            :y2="line.y2"
            :stroke-width="line.big ? 2.5 : 1.25"
            :stroke-dasharray="line.value < line.before ? '5 4' : undefined"
            :style="{
              stroke: line.big
                ? line.value < line.before
                  ? 'var(--plot-bad)'
                  : 'var(--plot-good)'
                : 'var(--muted-foreground)',
            }"
          />
          <circle
            v-for="end in [
              { x: left, y: line.y1 },
              { x: right, y: line.y2 },
            ]"
            :key="end.x"
            :cx="end.x"
            :cy="end.y"
            r="4"
            class="stroke-card"
            stroke-width="1.5"
            :style="{
              fill: line.big
                ? line.value < line.before
                  ? 'var(--plot-bad)'
                  : 'var(--plot-good)'
                : 'var(--muted-foreground)',
            }"
          />
        </g>
        <path
          :d="`M${right + 7},${line.y2}L${right + 16},${line.labelY}`"
          class="fill-none stroke-border"
        />
        <text
          :x="right + 20"
          :y="line.labelY"
          dominant-baseline="central"
          :class="[
            'text-[12px] tabular-nums',
            line.big ? 'fill-foreground font-semibold' : 'fill-muted-foreground',
          ]"
        >
          {{ line.label }} {{ line.value }}%{{
            line.big
              ? ` (${line.value > line.before ? '+' : '−'}${Math.abs(line.value - line.before)})`
              : ''
          }}
        </text>
      </g>
    </svg>
    <StatisticsTooltip v-bind="tooltip" />
  </div>
</template>

<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { scaleLinear } from 'd3';
import { computed, ref } from 'vue';

import StatisticsTooltip from '../StatisticsTooltip.vue';
import { useMarkTooltip } from './useMarkTooltip';

/** Last term to this one. Only changes of ten points or more are drawn loud; a decline is dashed. */
const props = defineProps<{
  units: Array<{ key: string; label: string; value: number; before: number }>;
  from: string;
  to: string;
  label: string;
}>();

const HEIGHT = 340;
const LABEL_GAP = 17;
const root = ref<HTMLElement>();
const { width: measured } = useElementSize(root);
const width = computed(() => Math.max(300, Math.min(640, measured.value)));
const left = 34;
const right = computed(() => width.value - 122);
const active = ref<string | null>(null);
const { tooltip, mark } = useMarkTooltip();

const lines = computed(() => {
  const values = props.units.flatMap((unit) => [unit.value, unit.before]);
  const y = scaleLinear()
    .domain([Math.min(...values), Math.max(...values)])
    .range([HEIGHT - 16, 34]);
  let last = Infinity;
  const spread = [...props.units]
    .sort((a, b) => a.value - b.value)
    .map((unit) => {
      const labelY = Math.min(y(unit.value), last - LABEL_GAP);
      last = labelY;

      return {
        ...unit,
        y1: y(unit.before),
        y2: y(unit.value),
        labelY,
        big: Math.abs(unit.value - unit.before) >= 10,
      };
    });
  // Labels pushed past the top come back down, moving only the ones they touch.
  let above = 30 - LABEL_GAP;
  for (const unit of [...spread].reverse()) {
    unit.labelY = Math.max(unit.labelY, above + LABEL_GAP);
    above = unit.labelY;
  }

  return spread.sort((a, b) => Number(a.big) - Number(b.big));
});
</script>
