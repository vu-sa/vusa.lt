<template>
  <g :transform="`translate(${x}, ${y})`" :data-unit="square.key" :data-state="square.state" :data-bodies="square.bodies">
    <title>{{ square.title }}</title>
    <!-- A second outline behind: the square sums several bodies of the type. -->
    <rect
      v-if="square.bodies > 1"
      x="3"
      y="-3"
      :width="size"
      :height="size"
      rx="3"
      stroke-width="1"
      :class="[periodStates[square.state].squareClass, 'opacity-70']"
      data-stacked
    />
    <rect
      :width="size"
      :height="size"
      rx="3"
      :stroke-width="unstaffed ? 2 : 1"
      :stroke-dasharray="unstaffed ? '4 3' : undefined"
      :class="unstaffed ? periodStates[square.state].unstaffedClass : periodStates[square.state].squareClass"
      :data-unstaffed="unstaffed || undefined"
    />
    <path
      v-if="!unstaffed && (square.unrepresented > 0 || square.vacantSeats)"
      :d="`M ${size - 9} 0 H ${size - 3} Q ${size} 0 ${size} 3 V 9 Z`"
      class="fill-status-danger"
      data-vacancy-mark
    />
    <text
      v-if="figure !== null"
      :x="size / 2"
      :y="size / 2"
      dominant-baseline="central"
      text-anchor="middle"
      :class="[size >= 32 ? 'text-[13px]' : 'text-[12px]', 'font-semibold tabular-nums', periodStates[square.state].inkClass]"
    >
      {{ figure }}
    </text>
  </g>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { periodStates } from './periodStates';
import { squareFigure, type UnitSquareModel } from './statisticsLayout';

const props = defineProps<{
  square: UnitSquareModel;
  x: number;
  y: number;
  size: number;
}>();

const unstaffed = computed(() => props.square.unrepresented === props.square.bodies);
const figure = computed(() => squareFigure(props.square));
</script>
