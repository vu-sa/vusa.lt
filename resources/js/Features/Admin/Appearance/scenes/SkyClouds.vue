<template>
  <svg
    v-if="clouds.length > 0"
    ref="sky"
    viewBox="0 0 1600 900"
    preserveAspectRatio="xMidYMin slice"
    class="pointer-events-none"
    aria-hidden="true"
    data-slot="sky-clouds"
  >
    <defs>
      <linearGradient :id="`${uid}-cloud`" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" style="stop-color: var(--season-cloud)" />
        <stop offset="70%" style="stop-color: var(--season-cloud)" />
        <stop offset="100%" style="stop-color: var(--season-cloud-shade)" />
      </linearGradient>
      <!-- Each cloud's puffs are cut off along its base, so it sits on a flat underside like a cumulus. -->
      <clipPath v-for="cloud in clouds" :id="`${uid}-base-${cloud.key}`" :key="cloud.key">
        <rect
          :x="cloud.left"
          :y="cloud.base - cloud.height"
          :width="cloud.width"
          :height="cloud.height"
        />
      </clipPath>
    </defs>

    <!-- One opacity per cloud, not per puff, so overlapping puffs never show darker seams. -->
    <g
      v-for="cloud in clouds"
      :key="cloud.key"
      class="season-cloud"
      :opacity="cloud.opacity * (strength === 'ambient' ? 0.7 : 1)"
      :style="{
        animationDuration: `${cloud.drift}s`,
        animationDelay: `-${cloud.delay}s`,
      }"
    >
      <g :clip-path="`url(#${uid}-base-${cloud.key})`" :fill="`url(#${uid}-cloud)`">
        <circle v-for="(puff, i) in cloud.puffs" :key="i" :cx="puff.x" :cy="puff.y" :r="puff.r" />
      </g>
    </g>
  </svg>
</template>

<script setup lang="ts">
import { computed, useId, useTemplateRef } from 'vue';

import { useSteppedAnimations } from '@/Composables/useSteppedAnimations';
import { seededRandom } from '@/Utils/seededRandom';

const props = defineProps<{
  /** 0–100 % of the sky covered, as the weather reports it. */
  cover: number;
  /** `ambient` behind working pages: fainter clouds. */
  strength?: 'full' | 'ambient';
}>();

/** Even an overcast sky only gets this many: the clouds hint at the weather, they never close the sky. */
const MAX_CLOUDS = 6;

const uid = useId();
useSteppedAnimations(useTemplateRef<SVGSVGElement>('sky'));

interface Puff {
  x: number;
  y: number;
  r: number;
}

/** Evenly spaced across the sky, appearing in an order that keeps even two or three clouds apart. */
const ORDER = [2, 4, 0, 5, 1, 3] as const;

/**
 * Fixed slots across the upper sky, so a cloudier day adds clouds instead of moving the ones already
 * there. A cloud is a row of round puffs, tallest a little left of centre, all resting on one baseline.
 */
const slots = (() => {
  const random = seededRandom(1712);
  return ORDER.map((position, k) => {
    const center = 150 + position * (1300 / (MAX_CLOUDS - 1)) + (random() - 0.5) * 80;
    const base = 120 + random() * 200;
    const width = 170 + random() * 170;
    const count = 5 + Math.floor(random() * 3);
    const peak = 0.38 + random() * 0.2;

    const puffs: Puff[] = Array.from({ length: count }, (__, p) => {
      const along = p / (count - 1);
      // Puffs swell toward the peak and shrink toward both ends.
      const swell = 1 - Math.abs(along - peak) * 1.35;
      const r = width * (0.09 + Math.max(0.05, swell) * 0.15) * (0.9 + random() * 0.2);
      return { x: center - width / 2 + along * width, y: base - r * 0.55, r };
    });
    // A long low puff fills the underside so the base reads as one soft line.
    puffs.push({ x: center, y: base + width * 0.12, r: width * 0.2 });

    const tallest = Math.max(...puffs.map((puff) => puff.r * 1.6));
    return {
      key: k,
      puffs,
      left: center - width,
      width: width * 2,
      base,
      height: tallest + 10,
      opacity: 0.55 + random() * 0.2,
      drift: 45 + random() * 40,
      delay: random() * 40,
    };
  });
})();

const clouds = computed(() =>
  slots.slice(0, Math.ceil((Math.max(0, Math.min(100, props.cover)) / 100) * MAX_CLOUDS)),
);
</script>

<style scoped>
/* Keyframes are the one thing utilities can't express here: a slow drift back and forth across the sky. */
@keyframes season-cloud-drift {
  from {
    transform: translateX(-140px);
  }
  to {
    transform: translateX(140px);
  }
}

.season-cloud {
  animation: season-cloud-drift linear infinite alternate;
}

stop {
  transition: stop-color 600ms ease-out;
}
/* The firs of a quiet night step forward in the song's colour (`ForestBackdrop`), and the clouds go with them. */
:global(html.dark:is([data-quiet='leaving'], [data-quiet='quiet']) [data-slot='sky-clouds']) {
  --season-cloud: oklch(0.38 0.055 var(--song-hue));
  --season-cloud-shade: oklch(0.27 0.05 var(--song-hue));
}
:global(html.dark:is([data-quiet='leaving'], [data-quiet='quiet']) [data-slot='sky-clouds'] stop) {
  transition: stop-color 9s ease-in-out 3s;
}
:global(html.dark[data-quiet='quiet'] [data-slot='sky-clouds'] stop) {
  transition: stop-color var(--song-fade) ease-in-out;
}

@media (prefers-reduced-motion: reduce) {
  .season-cloud {
    animation: none;
  }
}
</style>
