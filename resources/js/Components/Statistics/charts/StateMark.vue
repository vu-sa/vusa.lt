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
    <template v-if="second">
      <path :d="lowerHalf" stroke-width="1.25" :style="plotStyle(second)" />
      <path
        :d="`M${edge + 1},${-edge - 1}L${-edge - 1},${edge + 1}`"
        stroke-width="1.5"
        style="stroke: var(--card)"
      />
    </template>
    <path
      v-for="glyph in glyphs"
      :key="glyph.at"
      :d="glyph.d"
      :transform="`translate(${glyph.at}, ${glyph.at})`"
      :stroke-width="second ? 1.25 : 1.5"
      stroke-linecap="round"
      class="fill-none"
      :style="{ stroke: glyph.ink }"
    />
  </g>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { plotStyle, type MarkState, type PlotState } from './plotTones';

/** Filled, crossed, dashed or hollow: the state reads without its colour. */
const props = withDefaults(
  defineProps<{
    state: MarkState;
    x?: number;
    y?: number;
    size?: number;
    square?: boolean;
    /** Splits a square: `state` above the diagonal, this below it. */ second?: PlotState;
  }>(),
  { x: 0, y: 0, size: 12 },
);

/** Where the diagonal crosses the rounded corner. */
const edge = computed(() => props.size / 2 - (props.size / 5) * (1 - Math.SQRT1_2));
const lowerHalf = computed(() => {
  const half = props.size / 2;
  const radius = props.size / 5;
  const straight = half - radius;
  const arc = `A${radius},${radius} 0 0 1`;

  return `M${edge.value},${-edge.value}${arc} ${half},${-straight}V${straight}${arc} ${straight},${half}H${-straight}${arc} ${-edge.value},${edge.value}Z`;
});

const glyphs = computed(() => {
  const arm = props.size / (props.second ? 9 : 5);
  const offset = props.second ? props.size / 5 : 0;

  return [
    { state: props.state, at: -offset },
    ...(props.second ? [{ state: props.second, at: offset }] : []),
  ].flatMap(({ state, at }) => {
    if (state === 'bad')
      return [
        {
          at,
          ink: 'var(--plot-bad-ink)',
          d: `M${-arm},${-arm}L${arm},${arm}M${arm},${-arm}L${-arm},${arm}`,
        },
      ];
    if (state === 'mid') return [{ at, ink: 'var(--plot-mid-ink)', d: `M${-arm},0L${arm},0` }];

    return [];
  });
});
const style = computed(() =>
  props.state === 'open'
    ? { fill: 'transparent', stroke: 'var(--muted-foreground)', strokeDasharray: '2 2' }
    : plotStyle(props.state),
);
</script>
