<template>
  <g
    :transform="`translate(${x}, ${y})`"
    :data-unit="square.key"
    :data-state="colorMode === 'status' ? square.activityStatus : square.state"
    :data-bodies="square.bodies"
    role="button"
    tabindex="0"
    :aria-label="square.title"
    :class="[
      'cursor-pointer transition-opacity outline-none focus-visible:opacity-100',
      dimmed ? 'opacity-45' : 'opacity-100',
    ]"
    @pointerenter="emit('hover', $event)"
    @pointermove="emit('move', $event)"
    @pointerleave="emit('leave')"
    @focus="emit('focus', $event)"
    @blur="emit('leave')"
    @click="emit('select', $event)"
    @keydown.enter.prevent="emit('select', $event)"
    @keydown.space.prevent="emit('select', $event)"
  >
    <!-- A second outline behind: the square sums several bodies of the type. -->
    <rect
      v-if="square.bodies > 1 && size >= 20"
      :x="stackOffset"
      :y="-stackOffset"
      :width="size"
      :height="size"
      :rx="radius"
      stroke-width="1"
      :class="[tone.svgTile, 'opacity-45']"
      data-stacked
    />
    <rect
      :width="size"
      :height="size"
      :rx="radius"
      :stroke-width="active ? 1.75 : unstaffed ? 1.5 : 1"
      :stroke-dasharray="unstaffed ? dashPattern : undefined"
      :class="tone.svgTile"
      :style="{
        fill: unstaffed ? 'var(--card)' : undefined,
        stroke: active ? 'var(--foreground)' : undefined,
      }"
      :data-unstaffed="unstaffed || undefined"
    />
    <g v-if="!unstaffed && (square.unrepresented > 0 || square.vacantSeats)" data-vacancy-mark>
      <!-- The gap keeps the mark apart from the colour under it; among status colours the mark is ink, since orange is one of them. -->
      <path
        :d="`M ${size - cornerSize - 2.5} -1 H ${size + 1} V ${cornerSize + 2.5} Z`"
        class="fill-card"
      />
      <path
        :d="`M ${size - cornerSize} -0.5 H ${size - radius} Q ${size + 0.5} -0.5 ${size + 0.5} ${radius} V ${cornerSize} Z`"
        :class="colorMode === 'status' ? 'fill-foreground' : 'fill-status-attention'"
      />
    </g>
    <text
      v-if="showFigure && figure !== null"
      :x="size / 2"
      :y="size / 2"
      dominant-baseline="central"
      text-anchor="middle"
      :class="[
        size >= 30 ? 'text-[12px]' : 'text-2xs',
        'font-semibold tabular-nums',
        unstaffed ? 'fill-foreground' : tone.svgInk,
      ]"
    >
      {{ figure }}
    </text>
  </g>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { chartTones } from '@/Components/Statistics/chartTones';

import { squareFigure, squarePresentation, type UnitSquareModel } from './statisticsLayout';
import type { GridColorMode } from './types';

const props = withDefaults(
  defineProps<{
    square: UnitSquareModel;
    x: number;
    y: number;
    size: number;
    colorMode?: GridColorMode;
    active?: boolean;
    dimmed?: boolean;
  }>(),
  {
    colorMode: 'period',
  },
);

const emit = defineEmits<{
  hover: [event: PointerEvent];
  move: [event: PointerEvent];
  leave: [];
  focus: [event: FocusEvent];
  select: [event: MouseEvent | KeyboardEvent];
}>();

const unstaffed = computed(() => props.square.unrepresented === props.square.bodies);
const figure = computed(() => squareFigure(props.square));
const showFigure = computed(() => props.size >= 20);
const tone = computed(() => chartTones[squarePresentation(props.square, props.colorMode).role]);
const radius = computed(() => (props.size >= 20 ? 3 : 2));
const stackOffset = computed(() => (props.size >= 30 ? 3 : 2.5));
const cornerSize = computed(() => (props.size >= 30 ? 10 : props.size >= 20 ? 9 : 5.5));
const dashPattern = computed(() => (props.size >= 20 ? '4 2.5' : '2.5 1.5'));
</script>
