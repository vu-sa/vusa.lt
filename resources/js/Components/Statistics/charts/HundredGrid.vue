<template>
  <div class="flex flex-wrap items-center gap-6">
    <svg
      viewBox="0 0 156 156"
      width="172"
      height="172"
      class="shrink-0"
      role="img"
      :aria-label="summary"
    >
      <rect
        v-for="(tone, index) in cells"
        :key="index"
        :x="(index % 10) * 15.6 + 1"
        :y="Math.floor(index / 10) * 15.6 + 1"
        width="13"
        height="13"
        rx="3"
        stroke-width="1"
        :style="plotStyle(tone)"
      />
    </svg>
    <ul class="max-w-72 min-w-40 flex-1 space-y-2.5 text-sm">
      <li v-for="part in shares" :key="part.key" class="flex items-center gap-3">
        <component
          :is="part.icon"
          class="size-5 shrink-0 text-muted-foreground"
          aria-hidden="true"
        />
        <span class="flex-1">{{ part.label }}</span>
        <span
          class="size-3 shrink-0 rounded-sm border"
          :style="{
            background: `var(--plot-${part.tone})`,
            borderColor: `var(--plot-${part.tone})`,
          }"
          aria-hidden="true"
        />
        <span class="w-10 text-right font-semibold tabular-nums">{{ part.share }}%</span>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { computed, type Component } from 'vue';

import { plotStyle, type PlotTone } from './plotTones';
import { wholeShares } from './shares';

/** "Out of a hundred": a square is one per cent. */
const props = defineProps<{
  parts: Array<{ key: string; label: string; value: number; tone: PlotTone; icon: Component }>;
  label: string;
}>();

const shares = computed(() => {
  const whole = wholeShares(props.parts.map((part) => part.value));

  return props.parts.map((part, index) => ({ ...part, share: whole[index]! }));
});
const cells = computed(() =>
  shares.value.flatMap((part) => Array.from({ length: part.share }, () => part.tone)),
);
const summary = computed(
  () => `${props.label}: ${shares.value.map((part) => `${part.label} ${part.share}%`).join(', ')}`,
);
</script>
