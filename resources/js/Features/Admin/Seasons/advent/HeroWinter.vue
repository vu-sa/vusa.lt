<template>
  <!-- Fills the hero. No z-index of its own, so each layer finds its depth in the hero:
       the sky things go behind the greeting, the snowdrift in front of the tree's trunk. -->
  <div ref="hero" class="pointer-events-none absolute inset-0" data-slot="hero-winter">
    <!-- At night, a few warm lights out of focus behind everything. -->
    <svg
      class="season-enter-fade absolute inset-0 -z-5 hidden size-full dark:block"
      aria-hidden="true"
      data-slot="hero-bokeh"
    >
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

    <!-- Snow in the band falls as it does over the background, concentrated around the fir tree. -->
    <div
      v-if="snow > 0"
      class="season-enter-fade pointer-events-none absolute inset-0 -z-5 mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8"
      data-slot="hero-snow"
    >
      <div class="hero-tree-snow relative -mr-4 ml-auto h-full w-80 sm:-mr-6 lg:-mr-8">
        <!-- Faded away in quiet mode, it would go on drawing. -->
        <SnowFall v-if="quietPhase !== 'quiet'" :intensity="snow" :wind :density="0.5" />
      </div>
    </div>

    <!-- A fir bough from the window's corner, under the chrome: the hero is inset, so reach out past its measure and the page's top padding. -->
    <div
      class="season-enter-reach absolute -top-6 left-[calc(50%-50cqw)] -z-5 h-40 w-80"
      data-slot="hero-branches"
    >
      <svg
        viewBox="0 0 320 160"
        class="absolute inset-0 h-full w-full overflow-visible"
        aria-hidden="true"
      >
        <g transform="translate(320 0) scale(-1 1)">
          <g class="season-bough">
            <FirBough />
            <DecorOrnament
              v-for="ornament in ORNAMENTS"
              :key="ornament.x"
              v-bind="ornament"
              :sparkle="ornament.egg && sparkling"
            />
          </g>
        </g>
      </svg>
    </div>
    <!-- The egg hit target sits above the hero text container so pointers can actually reach the hanging straw garden. -->
    <div class="pointer-events-none absolute -top-6 left-[calc(50%-50cqw)] z-10 h-40 w-80">
      <SnowEggButton
        class="absolute size-11"
        :style="{ left: `${320 - EGG.x - 22}px`, top: `${EGG.y}px` }"
        @sparkle="sparkle"
      />
    </div>

    <!-- A snow bank along the photo's bottom edge, highest where the fir tree stands. -->
    <div class="pointer-events-none absolute inset-x-0 bottom-0 z-1 overflow-hidden rounded-br-sm">
      <svg
        viewBox="0 0 280 40"
        preserveAspectRatio="none"
        class="season-enter-fade ml-auto block h-12 w-96"
        aria-hidden="true"
        data-slot="hero-snowdrift"
      >
        <defs>
          <linearGradient :id="`${uid}-drift`" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" style="stop-color: var(--season-snow)" />
            <stop offset="45%" style="stop-color: var(--season-snow)" />
            <stop offset="100%" style="stop-color: var(--season-snow-shade)" />
          </linearGradient>
          <linearGradient :id="`${uid}-drift-fade`" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0%" stop-color="white" stop-opacity="0" />
            <stop offset="35%" stop-color="white" stop-opacity="1" />
          </linearGradient>
          <mask :id="`${uid}-drift-mask`">
            <rect width="280" height="40" :fill="`url(#${uid}-drift-fade)`" />
          </mask>
        </defs>
        <g :mask="`url(#${uid}-drift-mask)`">
          <path :d="DRIFT" :fill="`url(#${uid}-drift)`" class="dark:opacity-80" />
          <path
            :d="DRIFT_EDGE"
            fill="none"
            style="stroke: var(--season-snow-shade)"
            stroke-width="1"
            vector-effect="non-scaling-stroke"
            class="opacity-70"
          />
        </g>
      </svg>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useId, useTemplateRef } from 'vue';

import { quietPhase } from '@/Composables/useQuietMode';
import { useSteppedAnimations } from '@/Composables/useSteppedAnimations';
import SnowFall from '@/Features/Admin/Appearance/falling/SnowFall.vue';
import { useBackgroundWeather } from '@/Features/Admin/Appearance/useAppearance';
import { seededRandom } from '@/Utils/seededRandom';

import type { OrnamentKind } from '../tree/ornament/types';
import DecorOrnament from './DecorOrnament.vue';
import { along, STEM_BEND, type Bend } from './firBough';
import FirBough from './FirBough.vue';
import SnowEggButton from './SnowEggButton.vue';
import { useSparkle } from './useSparkle';

const hangFrom = (
  bend: Bend,
  t: number,
  thread: number,
  kind: OrnamentKind,
  delay: number,
  egg = false,
) => {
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
  const egg = ORNAMENTS.find((ornament) => ornament.egg)!;
  return { x: egg.x, y: egg.y + egg.thread - 6 };
})();

/** Highest under the fir tree, then level to the photo's right edge; the mask feathers only the left. */
const driftTop = (() => {
  const bumps = seededRandom(2412);
  return Array.from({ length: 15 }, (_, i) => {
    const x = i * 20;
    const mound = 13 * Math.exp(-(((x - 209) / 48) ** 2));
    const bank = 11 / (1 + Math.exp((90 - x) / 22));
    return { x, y: 39 - (mound + bank + bumps() * 3 * (bank / 11)) };
  });
})();
const DRIFT_EDGE = driftTop.reduce((path, point, i) => {
  if (i === 0) {
    return `M ${point.x} ${point.y}`;
  }
  const previous = driftTop[i - 1]!;
  return `${path} Q ${previous.x + 10} ${Math.min(previous.y, point.y) - 2} ${point.x} ${point.y}`;
}, '');
const DRIFT = `${DRIFT_EDGE} L 280 40 L 0 40 Z`;

const bokehRandom = seededRandom(1207);
const BOKEH = Array.from({ length: 11 }, () => ({
  x: 30 + bokehRandom() * 68,
  y: 10 + bokehRandom() * 75,
  r: 14 + bokehRandom() * 22,
  delay: bokehRandom() * 6,
}));

const uid = useId();
useSteppedAnimations(useTemplateRef<HTMLElement>('hero'), {
  active: () => quietPhase.value !== 'quiet',
});
const { snow, wind } = useBackgroundWeather();
const { sparkling, sparkle } = useSparkle();
</script>

<style scoped>
/* Softly feathers the falling snow around the fir tree so there is no rectangular cutoff. */
.hero-tree-snow {
  mask-image: linear-gradient(to right, transparent 0%, black 28%, black 88%, transparent 100%);
  -webkit-mask-image: linear-gradient(
    to right,
    transparent 0%,
    black 28%,
    black 88%,
    transparent 100%
  );
}

/* Keyframes are the one thing utilities can't express here. */
@keyframes season-bough-sway {
  from {
    transform: rotate(-0.6deg);
  }
  to {
    transform: rotate(0.6deg);
  }
}

@keyframes season-hero-bokeh {
  from {
    opacity: 0.35;
  }
  to {
    opacity: 0.9;
  }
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
