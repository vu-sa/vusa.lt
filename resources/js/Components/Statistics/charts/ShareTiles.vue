<template>
  <div ref="root" class="min-w-0">
    <div
      class="relative w-full"
      :style="{ height: `${height}px` }"
      role="img"
      :aria-label="summary"
    >
      <div
        v-for="tile in tiles"
        :key="tile.key"
        class="absolute overflow-hidden rounded-md border p-2.5 text-xs"
        :style="{
          left: `${tile.x0}px`,
          top: `${tile.y0}px`,
          width: `${tile.x1 - tile.x0}px`,
          height: `${tile.y1 - tile.y0}px`,
          background: `var(--plot-${tile.tone})`,
          borderColor: `var(--plot-${tile.tone})`,
          color: `var(--plot-${tile.tone}-ink)`,
        }"
        v-on="mark(tile.label, `${tile.value} (${tile.share}%)`)"
      >
        <div v-if="tile.fits" :class="tile.flat ? 'flex items-baseline gap-2' : 'space-y-1'">
          <p
            :class="[
              'leading-none font-semibold',
              tile.share > 20 && !tile.flat ? 'text-2xl' : 'text-base',
            ]"
          >
            {{ plain ? tile.value : `${tile.share}%` }}
          </p>
          <p :class="tile.flat ? 'truncate' : 'line-clamp-2'">
            {{ tile.label }}
          </p>
        </div>
      </div>
    </div>
    <ul v-if="hidden.length" class="mt-2 flex flex-wrap gap-x-4 text-xs text-muted-foreground">
      <li v-for="tile in hidden" :key="tile.key" class="flex items-center gap-1.5">
        <span
          class="size-2.5 rounded-sm"
          :style="{ background: `var(--plot-${tile.tone})` }"
          aria-hidden="true"
        />
        {{ tile.label }} {{ plain ? tile.value : `${tile.share}%` }}
      </li>
    </ul>
    <StatisticsTooltip v-bind="tooltip" />
  </div>
</template>

<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { hierarchy, treemap } from 'd3';
import { computed, ref } from 'vue';

import StatisticsTooltip from '../StatisticsTooltip.vue';
import type { PlotTone } from './plotTones';
import { wholeShares } from './shares';
import { useMarkTooltip } from './useMarkTooltip';

interface Share {
  key: string;
  label: string;
  value: number;
  tone?: PlotTone;
}

/** The whole as a surface; a part's area is its share. Parts too small to name are listed below. */
const props = withDefaults(
  defineProps<{ parts: Share[]; label: string; height?: number; plain?: boolean }>(),
  { height: 200 },
);

const root = ref<HTMLElement>();
const { width } = useElementSize(root);
const { tooltip, mark } = useMarkTooltip();
const order: PlotTone[] = ['a', 'b', 'c', 'd', 'e'];
const summary = computed(
  () => `${props.label}: ${props.parts.map((part) => `${part.label} ${part.value}`).join(', ')}`,
);

const tiles = computed(() => {
  const root = hierarchy<{ children?: Share[] } & Partial<Share>>({ children: props.parts })
    .sum((node) => node.value ?? 0)
    .sort((a, b) => (b.value ?? 0) - (a.value ?? 0));

  const leaves = treemap<{ children?: Share[] } & Partial<Share>>()
    .size([Math.max(200, width.value), props.height])
    .paddingInner(3)(root)
    .leaves();
  const whole = wholeShares(leaves.map((leaf) => leaf.value ?? 0));

  return leaves.map((leaf, index) => ({
    x0: leaf.x0,
    x1: leaf.x1,
    y0: leaf.y0,
    y1: leaf.y1,
    flat: leaf.y1 - leaf.y0 < 74,
    fits: leaf.y1 - leaf.y0 >= 36 && leaf.x1 - leaf.x0 > (leaf.y1 - leaf.y0 < 74 ? 116 : 72),
    key: leaf.data.key ?? '',
    label: leaf.data.label ?? '',
    value: leaf.value ?? 0,
    tone: leaf.data.tone ?? order[Math.min(index, order.length - 1)]!,
    share: whole[index]!,
  }));
});
const hidden = computed(() => tiles.value.filter((tile) => !tile.fits));
</script>
