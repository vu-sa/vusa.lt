<template>
  <svg
    viewBox="0 0 1600 900"
    preserveAspectRatio="xMidYMax slice"
    class="pointer-events-none"
    aria-hidden="true"
    data-slot="forest-backdrop"
  >
    <defs>
      <!-- A soft sky, deepest overhead and paling toward the horizon, so white clouds have something to sit on. -->
      <linearGradient :id="`${uid}-sky`" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" :style="{ stopColor: skyColor, stopOpacity: 0.55 * skyFade }" />
        <stop offset="60%" :style="{ stopColor: skyColor, stopOpacity: 0.25 * skyFade }" />
        <stop offset="100%" :style="{ stopColor: skyColor, stopOpacity: 0.1 * skyFade }" />
      </linearGradient>
      <linearGradient :id="`${uid}-ground`" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" style="stop-color: var(--season-snow); stop-opacity: 0" />
        <stop
          offset="40%"
          :style="{ stopColor: 'var(--season-snow)', stopOpacity: 0.2 * groundFade }"
        />
        <stop
          offset="100%"
          :style="{ stopColor: 'var(--season-snow)', stopOpacity: 0.32 * groundFade }"
        />
      </linearGradient>
    </defs>

    <rect width="1600" height="900" :fill="`url(#${uid}-sky)`" />

    <!-- A few faint stars, only at night. -->
    <g class="hidden dark:inline" style="fill: var(--season-snowflake)">
      <circle
        v-for="(star, i) in stars"
        :key="i"
        :cx="star.x"
        :cy="star.y"
        :r="star.r"
        :opacity="star.opacity * fade"
      />
    </g>

    <!-- Rows of firs, the farthest palest; the whole forest stays a whisper behind the tree. -->
    <path
      v-for="row in rows"
      :key="row.depth"
      :d="row.path"
      style="fill: var(--season-fir-mid)"
      :fill-opacity="row.opacity * fade"
    />

    <!-- Snow under a night sky only catches a little light. -->
    <rect y="780" width="1600" height="120" :fill="`url(#${uid}-ground)`" class="dark:opacity-50" />
  </svg>
</template>

<script setup lang="ts">
import { computed, useId } from 'vue';

import { seededRandom } from '@/Utils/seededRandom';

const props = withDefaults(
  defineProps<{
    /** `ambient` behind working pages, where the sky must never compete with the content. */
    strength?: 'full' | 'ambient';
  }>(),
  {
    strength: 'full',
  },
);

const fade = computed(() => (props.strength === 'ambient' ? 0.55 : 1));
// Across a whole working page the tree page's blue tints everything, so it pales, but keeps enough to show the clouds.
const skyFade = computed(() => (props.strength === 'ambient' ? 0.6 : 1));
const skyColor = computed(() =>
  props.strength === 'ambient' ? 'var(--season-sky-ambient)' : 'var(--season-sky)',
);
// Behind a working page the snowy ground would read as a footer band, so it all but goes.
const groundFade = computed(() => (props.strength === 'ambient' ? 0.25 : 1));

const uid = useId();
const random = seededRandom(1224);

/** One small fir: three stacked triangles over a stub of trunk, `height` tall from `base`. */
const fir = (x: number, base: number, height: number): string => {
  const width = height * 0.42;
  const tiers = [0, 0.3, 0.55].map((rise, i) => {
    const bottom = base - height * rise;
    const top = bottom - height * (0.5 - i * 0.04);
    const half = width * (1 - i * 0.24);
    return `M ${(x - half).toFixed(1)} ${bottom.toFixed(1)} L ${x.toFixed(1)} ${top.toFixed(1)} L ${(x + half).toFixed(1)} ${bottom.toFixed(1)} Z`;
  });
  return tiers.join(' ');
};

const row = (
  depth: number,
  base: number,
  minHeight: number,
  maxHeight: number,
  spacing: number,
  opacity: number,
) => {
  const parts: string[] = [];
  for (let x = -40 + random() * spacing; x < 1640; x += spacing * (0.6 + random() * 0.8)) {
    const height = minHeight + random() * (maxHeight - minHeight);
    parts.push(fir(x, base + random() * 10, height));
  }
  return { depth, path: parts.join(' '), opacity };
};

const rows = [
  row(3, 790, 50, 95, 38, 0.05),
  row(2, 830, 80, 140, 60, 0.065),
  row(1, 880, 120, 210, 95, 0.08),
];

const stars = Array.from({ length: 40 }, () => ({
  x: random() * 1600,
  y: random() * 520,
  r: 0.8 + random() * 1.4,
  opacity: 0.25 + random() * 0.45,
}));
</script>
