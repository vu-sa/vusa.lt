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
      <g v-for="row in NEAR" :key="row.depth" :fill="`url(#${uid}-fir-${row.depth})`">
        <path v-for="(path, group) in row.paths" :key="group" ref="firs" :d="path" />
      </g>
    </svg>
  </div>
</template>

<script setup lang="ts">
import { onScopeDispose, ref, useId, useTemplateRef, watch } from 'vue';

import { useNightMusic } from '../useNightMusic';
import { useQuietBeat } from '../useQuietBeat';
import { FOREST_BOX, forestRows, MIST_REACH, NIGHT_FIRS, NIGHT_MIST } from './forest';
import { useForestSway } from './useForestSway';

/** In quiet mode at night, light from behind the forest with each nod of the turtle, stronger for a harder kick. */
const props = defineProps<{ wind?: number }>();

const NEAR = forestRows.filter(({ depth }) => depth < 3);
const uid = useId();
const misted = (depth: number) =>
  depth > 1
    ? `color-mix(in srgb, ${NIGHT_MIST.color} ${NIGHT_MIST.opacity * 100}%, ${NIGHT_FIRS[depth]})`
    : NIGHT_FIRS[depth];

/** By then the forest has its night colours, so these firs can't be told from those beneath. */
const SETTLED = 7000;
const FADE_IN = 3000;
/** How long a kick still counts, in ms, and what a nod without any gives. */
const KICK_FADE = 350;
const WITHOUT_KICK = 0.45;
/** How much of the light the nearer firs let through at its strongest, so they flash as well, only dimmer. */
const THROUGH = 0.35;

const playing = useNightMusic();
const shown = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(
  playing,
  (now) => {
    clearTimeout(timer);
    if (now) timer = setTimeout(() => (shown.value = true), SETTLED);
    else shown.value = false;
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
    const strength =
      light * (WITHOUT_KICK + (1 - WITHOUT_KICK) * kick) * Math.min(1, time / FADE_IN);
    if (!glow.value || !near.value) return;
    glow.value.style.opacity = strength.toFixed(2);
    near.value.style.opacity = (1 - THROUGH * strength).toFixed(2);
  };
});
</script>

<style scoped>
/* From the bottom up, and no larger than it shows: each change paints all of it again. */
.glow {
  position: absolute;
  inset: 48% 0 0;
  --quiet-tone: oklch(0.55 0.125 var(--song-hue));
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
stop {
  transition: stop-color var(--song-fade) ease-in-out;
}
</style>
