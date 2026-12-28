<template>
  <g data-slot="fir-bough">
    <path
      :d="STEM"
      fill="none"
      style="stroke: var(--season-bark)"
      stroke-width="2.2"
      stroke-linecap="round"
    />
    <path
      :d="TWIG"
      fill="none"
      style="stroke: var(--season-bark)"
      stroke-width="1.4"
      stroke-linecap="round"
    />
    <line
      v-for="(needle, i) in NEEDLES"
      :key="i"
      :x1="needle.x1"
      :y1="needle.y1"
      :x2="needle.x2"
      :y2="needle.y2"
      :style="{ stroke: `var(--season-fir-${needle.tone})` }"
      stroke-width="1.6"
      stroke-linecap="round"
    />
  </g>
</template>

<script setup lang="ts">
import { NEEDLES, STEM, TWIG } from './firBough';
</script>
