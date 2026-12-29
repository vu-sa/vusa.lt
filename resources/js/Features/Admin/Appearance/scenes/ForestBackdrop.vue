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

    <rect
      width="1600"
      height="900"
      :fill="`url(#${uid}-sky)`"
      class="forest-sky"
      :style="{ '--night-sky': skyColor, '--night-sky-opacity': 0.3 * skyFade }"
    />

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
    <g
      v-for="row in rows"
      :key="row.depth"
      class="fir"
      :data-depth="row.depth"
      :opacity="row.opacity * fade"
    >
      <path v-for="(path, group) in row.paths" :key="group" ref="firs" :d="path" />
    </g>

    <!-- Snow under a night sky only catches a little light. -->
    <rect y="780" width="1600" height="120" :fill="`url(#${uid}-ground)`" class="dark:opacity-50" />
  </svg>
</template>

<script setup lang="ts">
import { computed, useId, useTemplateRef, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { useEffectFrames } from '@/Composables/useEffectFrames';
import { quietPhase } from '@/Composables/useQuietMode';
import { seededRandom } from '@/Utils/seededRandom';

import { tipShift } from './firSway';

const props = withDefaults(
  defineProps<{
    /** `ambient` behind working pages, where the sky must never compete with the content. */
    strength?: 'full' | 'ambient';
    /** In m/s: how far the firs sway in quiet mode. */
    wind?: number;
  }>(),
  {
    strength: 'full',
    wind: 0,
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
  // Every other fir: the two groups sway apart.
  const paths: [string, string] = ['', ''];
  let group: 0 | 1 = 0;
  for (let x = -40 + random() * spacing; x < 1640; x += spacing * (0.6 + random() * 0.8)) {
    const height = minHeight + random() * (maxHeight - minHeight);
    paths[group] += `${fir(x, base + random() * 10, height)} `;
    group = group === 0 ? 1 : 0;
  }
  return { depth, paths, opacity, base, height: maxHeight };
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

const { isReducedMotion } = useAccessibilityPreferences();
const isAway = computed(() => quietPhase.value === 'leaving' || quietPhase.value === 'quiet');
const firs = useTemplateRef<SVGPathElement[]>('firs');
let quietTime = 0;
/** 1 while it is quiet, back to 0 as the page returns, so no fir jumps upright. */
let hold = 0;

// So slow a sway needs no more frames, and each one repaints the forest.
const { pause, resume } = useEffectFrames(
  ({ delta }) => {
    if (isAway.value) quietTime += delta;
    else hold = Math.max(0, hold - delta / 600);
    leanAll();
    if (hold === 0) pause();
  },
  { every: 3 },
);
watch(
  () => isAway.value && !isReducedMotion.value,
  (sways) => {
    if (!sways) return;
    quietTime = 0;
    hold = 1;
    resume();
  },
  { immediate: true },
);

/** Leans each group from its base, so the trunks stay where they are. Written directly: a re-render compares every star. */
function leanAll() {
  const groups = rows.flatMap((row) => row.paths.map((_, group) => ({ row, group })));
  groups.forEach(({ row, group }, index) => {
    const slope = (tipShift(row.depth, group, quietTime, props.wind) * hold) / row.height;
    const element = firs.value?.[index];
    if (slope === 0) element?.removeAttribute('transform');
    else {
      element?.setAttribute(
        'transform',
        `matrix(1 0 ${(-slope).toFixed(5)} 1 ${(slope * row.base).toFixed(3)} 0)`,
      );
    }
  });
}
</script>

<style scoped>
/* One even colour at night: so dark a sky has only a few shades, and a gradient shows each as a band. */
:global(.dark .forest-sky) {
  fill: var(--night-sky);
  fill-opacity: var(--night-sky-opacity);
}
.fir {
  fill: var(--season-fir-mid);
  transition:
    fill 600ms ease-out,
    opacity 600ms ease-out;
}

/* Quiet mode leaves nothing to read over the forest, so at night it steps forward: the farthest row in haze, the nearest black. */
:global(html.dark:is([data-quiet='leaving'], [data-quiet='quiet']) .fir[data-depth]) {
  fill: var(--night-fir);
  opacity: 1;
  transition: 9s ease-in-out 3s;
  transition-property: fill, opacity;
}
.fir[data-depth='3'] {
  --night-fir: oklch(0.24 0.05 245);
}
.fir[data-depth='2'] {
  --night-fir: oklch(0.18 0.045 248);
}
.fir[data-depth='1'] {
  --night-fir: oklch(0.11 0.012 250);
}
</style>
