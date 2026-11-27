<template>
  <!-- Fills the hero. No z-index of its own, so each layer finds its depth in the hero:
       the sky things go behind the greeting, the snowdrift in front of the tree's trunk. -->
  <div class="pointer-events-none absolute inset-0" data-slot="hero-winter">
    <!-- At night, a few warm lights out of focus behind everything. -->
    <svg class="season-enter-fade absolute inset-0 -z-5 hidden size-full dark:block" aria-hidden="true" data-slot="hero-bokeh">
      <defs>
        <radialGradient :id="`${uid}-bokeh`">
          <stop offset="0%" style="stop-color: var(--season-light-glow); stop-opacity: 0.55" />
          <stop offset="70%" style="stop-color: var(--season-light-glow); stop-opacity: 0.15" />
          <stop offset="100%" style="stop-color: var(--season-light-glow); stop-opacity: 0" />
        </radialGradient>
      </defs>
      <circle
        v-for="(light, i) in BOKEH"
        :key="i"
        class="season-hero-bokeh"
        :cx="`${light.x}%`"
        :cy="`${light.y}%`"
        :r="light.r"
        :fill="`url(#${uid}-bokeh)`"
        :style="{ animationDelay: `-${light.delay}s` }"
      />
    </svg>

    <!-- Snow in the band follows the chosen city's actual weather. -->
    <div v-if="weatherOn && (weather?.snow ?? 0) > 0" class="season-enter-fade absolute inset-0 -z-5" data-slot="hero-snow">
      <SnowFall :intensity="weather?.snow ?? 0" :wind="weather?.wind ?? 0" :density="0.5" />
    </div>

    <!-- A fir bough from the top-left corner; short strings keep the ornaments above the greeting. -->
    <div class="season-enter-reach absolute top-0 left-0 -z-5 h-40 w-80" data-slot="hero-branches">
      <svg viewBox="0 0 320 160" class="absolute inset-0 h-full w-full overflow-visible" aria-hidden="true">
        <g transform="translate(320 0) scale(-1 1)">
          <g class="season-bough">
            <FirBough />
            <DecorOrnament v-for="ornament in ORNAMENTS" :key="ornament.x" v-bind="ornament" :sparkle="ornament.egg && sparkling" />
          </g>
        </g>
      </svg>
    </div>
    <!-- The egg hit target sits above the hero text container so pointers can actually reach the hanging straw garden. -->
    <div class="pointer-events-none absolute top-0 left-0 z-10 h-40 w-80">
      <SnowEggButton class="absolute size-11" :style="{ left: `${320 - EGG.x - 22}px`, top: `${EGG.y}px` }" @sparkle="sparkle" />
    </div>

    <!-- A snowdrift along the bottom edge; the tree stands in it. -->
    <svg
      viewBox="0 0 1000 40"
      preserveAspectRatio="none"
      class="season-enter-fade absolute inset-x-0 bottom-0 z-1 h-8 w-full"
      aria-hidden="true"
      data-slot="hero-snowdrift"
    >
      <defs>
        <linearGradient :id="`${uid}-drift`" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" style="stop-color: var(--season-snow)" />
          <stop offset="100%" style="stop-color: var(--season-snow-shade)" />
        </linearGradient>
      </defs>
      <path :d="DRIFT" :fill="`url(#${uid}-drift)`" class="opacity-95 dark:opacity-55" />
      <path :d="DRIFT_EDGE" fill="none" style="stroke: var(--season-snow-shade)" stroke-width="1" vector-effect="non-scaling-stroke" class="opacity-70" />
    </svg>
  </div>
</template>

<script setup lang="ts">
import { useId } from 'vue';

import { seededRandom } from '../tree/seededRandom';
import type { OrnamentKind } from '../tree/ornament/types';
import { useSeason } from '../useSeason';
import SnowFall from '../weather/SnowFall.vue';
import { useSeasonWeather } from '../weather/useSeasonWeather';
import DecorOrnament from './DecorOrnament.vue';
import FirBough from './FirBough.vue';
import { along, STEM_BEND, type Bend } from './firBough';
import SnowEggButton from './SnowEggButton.vue';
import { useSparkle } from './useSparkle';

const hangFrom = (bend: Bend, t: number, thread: number, kind: OrnamentKind, delay: number, egg = false) => {
  const [x, y] = along(bend, t);
  return { x, y: y + 4, thread, scale: egg ? 0.42 : 0.3, kind, delay, period: 6, egg };
};

const ORNAMENTS = [
  hangFrom(STEM_BEND, 0.3, 12, 'straw', 0.4),
  hangFrom(STEM_BEND, 0.52, 8, 'straw', 2.2, true),
  hangFrom(STEM_BEND, 0.78, 6, 'straw', 3.6),
];
/** The egg is the middle ornament, the straw garden. */
const EGG = (() => {
  const egg = ORNAMENTS.find(ornament => ornament.egg)!;
  return { x: egg.x, y: egg.y + egg.thread - 6 };
})();

/** Soft mounds along the bottom, piled higher where the tree stands on the right. */
const driftTop = (() => {
  const bumps = seededRandom(2412);
  return Array.from({ length: 26 }, (_, i) => {
    const x = i * 40;
    const mound = 14 * Math.exp(-(((x - 930) / 90) ** 2));
    return { x, y: 26 - bumps() * 7 - mound };
  });
})();
const DRIFT_EDGE = driftTop.reduce((path, point, i) => {
  if (i === 0) {
    return `M ${point.x} ${point.y}`;
  }
  const previous = driftTop[i - 1]!;
  return `${path} Q ${previous.x + 20} ${Math.min(previous.y, point.y) - 3} ${point.x} ${point.y}`;
}, '');
const DRIFT = `${DRIFT_EDGE} L 1000 40 L 0 40 Z`;

const bokehRandom = seededRandom(1207);
const BOKEH = Array.from({ length: 11 }, () => ({
  x: 30 + bokehRandom() * 68,
  y: 10 + bokehRandom() * 75,
  r: 14 + bokehRandom() * 22,
  delay: bokehRandom() * 6,
}));

const uid = useId();
const { weatherOn } = useSeason();
const { weather } = useSeasonWeather(() => weatherOn.value);
const { sparkling, sparkle } = useSparkle();
</script>

<style scoped>
/* Keyframes are the one thing utilities can't express here. */
@keyframes season-bough-sway {
  from { transform: rotate(-0.6deg); }
  to { transform: rotate(0.6deg); }
}

@keyframes season-hero-bokeh {
  from { opacity: 0.35; }
  to { opacity: 0.9; }
}

.season-bough {
  animation: season-bough-sway 7s ease-in-out infinite alternate;
  transform-box: view-box;
  transform-origin: 100% 0;
}

.season-hero-bokeh {
  animation: season-hero-bokeh 6s ease-in-out infinite alternate;
}

@media (prefers-reduced-motion: reduce) {
  .season-bough,
  .season-hero-bokeh {
    animation: none;
  }
}

:global(html.reduce-motion) .season-bough,
:global(html.reduce-motion) .season-hero-bokeh {
  animation: none;
}
</style>
