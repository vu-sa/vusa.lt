<template>
  <ul
    class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-muted-foreground"
    data-slot="chart-legend"
  >
    <li v-for="item in items" :key="item.key" class="inline-flex items-center gap-1.5">
      <span
        :class="[
          'inline-block size-3 shrink-0 rounded-xs border',
          item.tone ? chartTones[item.tone].swatch : item.swatchClass,
        ]"
        aria-hidden="true"
      />
      <span>{{ item.label }}</span>
    </li>
    <slot />
  </ul>
</template>

<script setup lang="ts">
import { chartTones } from './chartTones';
import type { ChartLegendItem } from './types';

defineProps<{
  items: ChartLegendItem[];
}>();
</script>
