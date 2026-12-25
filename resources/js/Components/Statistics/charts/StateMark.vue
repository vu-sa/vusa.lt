<template>
  <g :transform="`translate(${x}, ${y})`">
    <rect
      v-if="square"
      :x="-size / 2"
      :y="-size / 2"
      :width="size"
      :height="size"
      :rx="size / 5"
      stroke-width="1.25"
      :style
    />
    <circle v-else :r="size / 2" stroke-width="1.25" :style />
    <path v-if="state === 'bad'" :d="`M${-arm},${-arm}L${arm},${arm}M${arm},${-arm}L${-arm},${arm}`" stroke-width="1.5" stroke-linecap="round" style="stroke: var(--plot-bad-ink)" />
    <path v-if="state === 'mid'" :d="`M${-arm},0L${arm},0`" stroke-width="1.5" stroke-linecap="round" style="stroke: var(--plot-mid-ink)" />
    <circle v-if="flag" :cx="size / 2 - 0.5" :cy="0.5 - size / 2" :r="size / 5" stroke-width="1" style="fill: var(--foreground); stroke: var(--card)" />
  </g>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { plotStyle, type MarkState } from './plotTones';

/** Filled, crossed, dashed or hollow: the state reads without its colour. */
const props = withDefaults(defineProps<{ state: MarkState; x?: number; y?: number; size?: number; square?: boolean; /** A corner dot for a second fact beside the state. */ flag?: boolean }>(), { x: 0, y: 0, size: 12 });

const arm = computed(() => props.size / 5);
const style = computed(() => (props.state === 'open'
  ? { fill: 'transparent', stroke: 'var(--muted-foreground)', strokeDasharray: '2 2' }
  : plotStyle(props.state)));
</script>
