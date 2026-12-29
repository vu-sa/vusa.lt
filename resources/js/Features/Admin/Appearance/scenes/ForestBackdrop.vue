<template>
  <svg
    v-bind="FOREST_BOX"
    class="pointer-events-none"
    aria-hidden="true"
    data-slot="forest-backdrop"
  >
    <defs>
      <!-- A soft sky, deepest overhead and paling toward the horizon, so white clouds have something to sit on. -->
      <linearGradient :id="`${uid}-sky`" x1="0" y1="0" x2="0" y2="1">
        <stop
          class="sky-color"
          offset="0%"
          :style="{ stopColor: skyColor, stopOpacity: 0.55 * skyFade }"
        />
        <stop
          class="sky-color"
          offset="60%"
          :style="{ stopColor: skyColor, stopOpacity: 0.25 * skyFade }"
        />
        <stop
          class="sky-color"
          offset="100%"
          :style="{ stopColor: skyColor, stopOpacity: 0.1 * skyFade }"
        />
      </linearGradient>
      <template v-for="row in forestRows" :key="row.depth">
        <linearGradient
          v-if="row.depth > 1"
          :id="`${uid}-mist-${row.depth}`"
          gradientUnits="userSpaceOnUse"
          x1="0"
          x2="0"
          :y1="row.base - MIST_REACH"
          :y2="row.base"
        >
          <stop class="mist-color" offset="0%" stop-opacity="0" />
          <stop class="mist-color" offset="100%" />
        </linearGradient>
      </template>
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
        v-for="(star, i) in forestStars"
        :key="i"
        :cx="star.x"
        :cy="star.y"
        :r="star.r"
        :opacity="star.opacity * fade"
      />
    </g>

    <!-- Rows of firs on their own hills, the farthest palest; the whole forest stays a whisper behind the tree. -->
    <template v-for="row in forestRows" :key="row.depth">
      <path
        :d="row.hill"
        class="hill"
        :style="{ '--snow': 0.14 * groundFade, '--night-hill': NIGHT_HILLS[row.depth] }"
      />
      <path :d="row.shadows" class="shadows" :style="{ '--shadow': 0.03 * fade }" />
      <g
        class="fir"
        :data-depth="row.depth"
        :opacity="row.opacity * fade"
        :style="{ '--night-fir': NIGHT_FIRS[row.depth] }"
      >
        <path v-for="(path, group) in row.paths" :key="group" ref="firs" :d="path" />
      </g>
      <rect
        v-if="row.depth > 1"
        :y="row.base - MIST_REACH"
        width="1600"
        :height="900 - row.base + MIST_REACH"
        :fill="`url(#${uid}-mist-${row.depth})`"
        class="mist"
        :style="{ '--mist': 0.3 * groundFade }"
      />
    </template>
  </svg>
</template>

<script setup lang="ts">
import { computed, useId, useTemplateRef } from 'vue';

import {
  FOREST_BOX,
  forestRows,
  forestStars,
  MIST_REACH,
  NIGHT_FIRS,
  NIGHT_HILLS,
  NIGHT_MIST,
} from './forest';
import { useForestSway } from './useForestSway';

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
useForestSway(useTemplateRef<SVGPathElement[]>('firs'), forestRows, () => props.wind);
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

/* Snow under a night sky only catches a little light. */
.hill {
  fill: var(--season-snow);
  opacity: var(--snow);
}
.mist {
  opacity: var(--mist);
}
.mist-color {
  stop-color: var(--season-snow);
}
.shadows {
  opacity: var(--shadow);
}
.hill,
.mist,
.mist-color,
.shadows {
  transition: 600ms ease-out;
  transition-property: fill, opacity, stop-color;
}
:global(.dark .hill) {
  opacity: calc(var(--snow) * 0.5);
}
:global(.dark .mist) {
  opacity: calc(var(--mist) * 0.25);
}

/* In quiet mode all of it takes on the song's colour (`useSongHue`), as light or as dark as before. */
:global(html:is([data-quiet='leaving'], [data-quiet='quiet']) [data-slot='forest-backdrop']) {
  --season-sky-ambient: oklch(0.84 0.034 var(--song-hue));
  --season-fir-mid: oklch(0.45 0.075 var(--song-hue));
}
:global(html.dark:is([data-quiet='leaving'], [data-quiet='quiet']) [data-slot='forest-backdrop']) {
  --season-sky-ambient: oklch(0.23 0.032 var(--song-hue));
}
:global(html:is([data-quiet='leaving'], [data-quiet='quiet']) :is(.forest-sky, .sky-color, .fir)) {
  transition:
    fill var(--song-fade) ease-in-out,
    stop-color var(--song-fade) ease-in-out;
}

/* Quiet mode leaves nothing to read over the forest, so at night it steps forward (`NIGHT_FIRS`, `NIGHT_HILLS`).
   The colours change before it does: daytime snow would light up the night halfway. */
:global(html.dark:is([data-quiet='leaving'], [data-quiet='quiet']) .fir[data-depth]) {
  fill: var(--night-fir);
  opacity: 1;
  transition:
    fill var(--song-fade) ease-in-out,
    opacity 9s ease-in-out 3s;
}
:global(html.dark:is([data-quiet='leaving'], [data-quiet='quiet']) .hill) {
  fill: var(--night-hill);
  opacity: 1;
  transition:
    fill var(--song-fade) ease-in-out,
    opacity 9s ease-in-out 3s;
}
:global(html.dark:is([data-quiet='leaving'], [data-quiet='quiet']) .mist) {
  opacity: v-bind('NIGHT_MIST.opacity');
  transition: opacity 9s ease-in-out 3s;
}
:global(html.dark:is([data-quiet='leaving'], [data-quiet='quiet']) .mist-color) {
  stop-color: v-bind('NIGHT_MIST.color');
  transition: stop-color var(--song-fade) ease-in-out;
}
:global(html.dark:is([data-quiet='leaving'], [data-quiet='quiet']) .shadows) {
  opacity: 0.35;
  transition: opacity 9s ease-in-out 3s;
}
/* And on the way back only once it is faint again. */
:global(html.dark[data-quiet='returning'] :is(.fir[data-depth], .hill, .mist-color)) {
  transition:
    opacity 600ms ease-out,
    fill 300ms 600ms,
    stop-color 300ms 600ms;
}
</style>
