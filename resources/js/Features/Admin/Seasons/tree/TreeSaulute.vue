<template>
  <g data-slot="tree-saulute">
    <defs>
      <radialGradient :id="`${uid}-glow`">
        <stop offset="0%" style="stop-color: var(--season-straw-light); stop-opacity: 0.45" />
        <stop offset="100%" style="stop-color: var(--season-straw-light); stop-opacity: 0" />
      </radialGradient>
    </defs>
    <!-- At night the sun on top glows. -->
    <circle
      class="hidden dark:inline"
      :cx="sun.center.x"
      :cy="sun.center.y"
      :r="sun.radius * 1.6"
      :fill="`url(#${uid}-glow)`"
    />
    <g v-for="(straw, i) in sun.straws" :key="i">
      <line
        :x1="straw.from.x"
        :y1="straw.from.y"
        :x2="straw.to.x"
        :y2="straw.to.y"
        style="stroke: var(--season-straw)"
        stroke-width="3.5"
      />
      <line
        :x1="straw.from.x"
        :y1="straw.from.y"
        :x2="straw.to.x"
        :y2="straw.to.y"
        style="stroke: var(--season-straw-light)"
        stroke-opacity="0.8"
        stroke-width="1"
        transform="translate(-0.6 -0.6)"
      />
    </g>
  </g>
</template>

<script setup lang="ts">
import { computed, useId } from 'vue';

import { saulute } from './sauluteGeometry';
import type { TreeShape } from './treeShape';

const props = withDefaults(
  defineProps<{
    shape: TreeShape;
    rotation?: number;
  }>(),
  {
    rotation: 0,
  },
);

const uid = useId();
const sun = computed(() => saulute(props.shape, props.rotation));
</script>
