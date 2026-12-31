<template>
  <div v-if="shown" data-slot="forest-glow">
    <div ref="glow" class="glow" />
    <!-- The nearer firs once more, exactly over themselves, so the light comes from behind them. -->
    <svg ref="near" v-bind="FOREST_BOX" class="absolute inset-0 h-full w-full">
      <defs>
        <!-- The colour these firs have beneath the mist, which itself stays behind the light. -->
        <linearGradient
          v-for="row in NEAR"
          :id="`${uid}-fir-${row.depth}`"
          :key="row.depth"
          gradientUnits="userSpaceOnUse"
          x1="0"
          x2="0"
          :y1="row.base - MIST_REACH"
          :y2="row.base"
        >
          <stop offset="0%" :style="{ stopColor: NIGHT_FIRS[row.depth] }" />
          <stop offset="100%" :style="{ stopColor: misted(row.depth) }" />
        </linearGradient>
      </defs>
      <g
        v-for="row in NEAR"
        :key="row.depth"
        :fill="dark ? `url(#${uid}-fir-${row.depth})` : 'var(--season-fir-mid)'"
        :opacity="dark ? 1 : row.opacity * DAY_FIR_SCALE"
      >
        <path v-for="(path, group) in row.paths" :key="group" ref="firs" :d="path" />
      </g>
    </svg>
  </div>
</template>

<script setup lang="ts">
import { useDark } from '@vueuse/core';
import { computed, onScopeDispose, ref, useId, useTemplateRef, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { quietPhase } from '@/Composables/useQuietMode';
import { useStartFm } from '@/Composables/useStartFm';

import { useQuietBeat } from '../useQuietBeat';
import { FOREST_BOX, forestRows, MIST_REACH, NIGHT_FIRS, NIGHT_MIST } from './forest';
import { useForestSway } from './useForestSway';

/** In quiet mode, light rises from behind the forest horizon with each nod of the turtle, stronger for a harder kick. */
const props = defineProps<{ wind?: number }>();

const NEAR = forestRows.filter(({ depth }) => depth < 3);
const uid = useId();
const misted = (depth: number) =>
  depth > 1
    ? `color-mix(in srgb, ${NIGHT_MIST.color} ${NIGHT_MIST.opacity * 100}%, ${NIGHT_FIRS[depth]})`
    : NIGHT_FIRS[depth];

/** By then the dark forest has its night colours, so these firs can't be told from those beneath. */
const SETTLED = 7000;
const FADE_IN = 3000;
/** How long a kick still counts, in ms, and what a nod without any gives. */
const KICK_FADE = 350;
const WITHOUT_KICK = 0.45;
/** How much of the light the nearer firs let through at its strongest at night, so they flash as well, only dimmer. */
const THROUGH = 0.35;
/** Daytime horizon glow stays softer than night so it tints the tree line without washing out paper. */
const DAY_STRENGTH = 0.55;
const DAY_FIR_SCALE = 1.8;

const dark = useDark();
const { isListening, hasLevels } = useStartFm();
const { isReducedMotion } = useAccessibilityPreferences();
const playing = computed(
  () =>
    quietPhase.value === 'quiet' && isListening.value && hasLevels.value && !isReducedMotion.value,
);
const shown = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(
  [playing, dark],
  ([now, isDark], [, wasDark]) => {
    clearTimeout(timer);
    if (!now) {
      shown.value = false;
      return;
    }
    if (isDark && wasDark !== false) {
      timer = setTimeout(() => (shown.value = true), SETTLED);
    } else {
      shown.value = true;
    }
  },
  { immediate: true },
);
onScopeDispose(() => clearTimeout(timer));

const glow = useTemplateRef<HTMLElement>('glow');
const near = useTemplateRef<SVGSVGElement>('near');
useForestSway(useTemplateRef<SVGPathElement[]>('firs'), NEAR, () => props.wind ?? 0);

useQuietBeat(shown, () => {
  let kick = 0;
  return ({ light, low, delta, time }) => {
    kick = Math.max(low, kick * Math.exp(-delta / KICK_FADE));
    const fadeIn = Math.min(1, time / FADE_IN);
    const strength = light * (WITHOUT_KICK + (1 - WITHOUT_KICK) * kick) * fadeIn;
    if (!glow.value || !near.value) return;
    if (dark.value) {
      glow.value.style.opacity = strength.toFixed(2);
      near.value.style.opacity = (1 - THROUGH * strength).toFixed(2);
    } else {
      glow.value.style.opacity = (strength * DAY_STRENGTH).toFixed(2);
      near.value.style.opacity = fadeIn.toFixed(2);
    }
  };
});
</script>

<style scoped>
/* From the bottom up, and no larger than it shows: each change paints all of it again. */
.glow {
  position: absolute;
  inset: 48% 0 0;
  --quiet-tone: oklch(0.76 0.11 var(--song-hue));
  transition: --quiet-tone var(--song-fade) ease-in-out;
  /* `in srgb`: one in oklab costs the browser far more. */
  background: radial-gradient(
    ellipse 75% 100% at 50% 100% in srgb,
    color-mix(in srgb, var(--quiet-tone) 90%, transparent),
    color-mix(in srgb, var(--quiet-tone) 45%, transparent) 42%,
    color-mix(in srgb, var(--quiet-tone) 11%, transparent) 74%,
    transparent
  );
  opacity: 0;
}
:global(.dark) .glow {
  --quiet-tone: oklch(0.55 0.125 var(--song-hue));
}
stop {
  transition: stop-color var(--song-fade) ease-in-out;
}
</style>
