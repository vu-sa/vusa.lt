<template>
  <g data-slot="ornament-string" :data-cord="cord">
    <line
      v-if="cord === 'twine'"
      v-bind="string"
      style="stroke: var(--season-straw-shade)"
      stroke-width="1"
      vector-effect="non-scaling-stroke"
    />
    <!-- Baker's twine: red twisted round white. -->
    <template v-else-if="cord === 'candy'">
      <line
        v-bind="string"
        stroke="#f6f1ea"
        stroke-width="1.8"
        vector-effect="non-scaling-stroke"
      />
      <line
        v-bind="string"
        stroke="#c42b2b"
        stroke-width="1.8"
        stroke-dasharray="2.2 2.2"
        vector-effect="non-scaling-stroke"
      />
    </template>
    <!-- A satin ribbon, tied in a bow round the branch. -->
    <template v-else-if="cord === 'ribbon'">
      <line
        v-bind="string"
        stroke="#a81f2b"
        stroke-width="2.6"
        vector-effect="non-scaling-stroke"
      />
      <line
        v-bind="string"
        stroke="#e5737a"
        stroke-width="0.7"
        opacity="0.7"
        vector-effect="non-scaling-stroke"
      />
      <path
        :transform="`translate(${from.x} ${from.y}) scale(1.7)`"
        d="M0 0C-3 -2.6-5.4-1.2-5 .6S-2 1.8 0 0C3 -2.6 5.4-1.2 5 .6S2 1.8 0 0M0 0-2 4.2M0 0 1.8 4.4"
        fill="#b3202a"
        stroke="#7d141d"
        stroke-width="0.4"
      />
    </template>
    <!-- A gilt cord: two strands twisted together. -->
    <template v-else-if="cord === 'gold'">
      <line
        v-bind="string"
        stroke="#9a7426"
        stroke-width="2.2"
        vector-effect="non-scaling-stroke"
      />
      <line
        v-bind="string"
        stroke="#f3d98a"
        stroke-width="1.2"
        stroke-dasharray="1.6 1.6"
        vector-effect="non-scaling-stroke"
      />
    </template>
    <!-- Glass beads threaded on a fine line. -->
    <template v-else>
      <line
        v-bind="string"
        stroke="#9a948a"
        stroke-width="0.6"
        vector-effect="non-scaling-stroke"
      />
      <line
        v-bind="string"
        stroke="#8f8577"
        stroke-width="3.8"
        stroke-linecap="round"
        stroke-dasharray="0 4.2"
        vector-effect="non-scaling-stroke"
      />
      <line
        v-bind="string"
        stroke="#f4eee4"
        stroke-width="2.8"
        stroke-linecap="round"
        stroke-dasharray="0 4.2"
        vector-effect="non-scaling-stroke"
      />
    </template>
  </g>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import type { Point } from '../treeShape';
import type { OrnamentCord } from './premium';

const props = withDefaults(
  defineProps<{
    /** Where it is tied on: the branch. */
    from: Point;
    /** Where it meets the ornament. */
    to: Point;
    cord?: OrnamentCord;
  }>(),
  {
    cord: 'twine',
  },
);

const string = computed(() => ({
  x1: props.from.x,
  y1: props.from.y,
  x2: props.to.x,
  y2: props.to.y,
}));
</script>
