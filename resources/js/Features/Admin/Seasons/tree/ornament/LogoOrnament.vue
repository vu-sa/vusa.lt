<template>
  <g :transform="`scale(${radius / 24})`" :data-logo="kind" :data-finish="finish">
    <defs>
      <clipPath :id="uid">
        <path :transform="placed" :d="shape.outline" />
      </clipPath>
      <linearGradient v-if="gradient" :id="`${uid}-paint`" x1="0" y1="0" x2="0.6" y2="1">
        <stop
          v-for="(colour, i) in gradient"
          :key="i"
          :offset="i / (gradient.length - 1)"
          :stop-color="colour"
        />
      </linearGradient>
      <linearGradient v-if="finish === 'gilded'" :id="`${uid}-face`" x1="0" y1="0" x2="1" y2="1">
        <stop offset="0" stop-color="#fbeeb5" />
        <stop offset="0.35" stop-color="#d9ad4c" />
        <stop offset="0.6" stop-color="#a8781f" />
        <stop offset="0.85" stop-color="#f1d27c" />
        <stop offset="1" stop-color="#b8862a" />
      </linearGradient>
      <template v-else-if="finish === 'porcelain'">
        <radialGradient :id="`${uid}-face`" cx="0.38" cy="0.32" r="0.8">
          <stop offset="0" stop-color="#ffffff" />
          <stop offset="0.65" stop-color="#f4f0e8" />
          <stop offset="1" stop-color="#ddd5c7" />
        </radialGradient>
        <radialGradient :id="`${uid}-gloss`" cx="0.38" cy="0.3" r="0.45">
          <stop offset="0" stop-color="white" stop-opacity="0.55" />
          <stop offset="1" stop-color="white" stop-opacity="0" />
        </radialGradient>
      </template>
      <linearGradient
        v-else-if="finish === 'crystal'"
        :id="`${uid}-face`"
        x1="0"
        y1="0"
        x2="1"
        y2="1"
      >
        <stop offset="0" stop-color="#e7f5fe" stop-opacity="0.95" />
        <stop offset="0.5" stop-color="#9ec5dc" stop-opacity="0.72" />
        <stop offset="1" stop-color="#d7ecf9" stop-opacity="0.95" />
      </linearGradient>
      <template v-else-if="finish === 'stained-glass'">
        <radialGradient :id="`${uid}-glow`">
          <stop offset="0" :stop-color="glowColour" stop-opacity="0.5" />
          <stop offset="1" :stop-color="glowColour" stop-opacity="0" />
        </radialGradient>
        <radialGradient :id="`${uid}-light`" cx="0.5" cy="0.45" r="0.5">
          <stop offset="0" stop-color="#fff6d8" stop-opacity="0.45" />
          <stop offset="1" stop-color="#fff6d8" stop-opacity="0" />
        </radialGradient>
      </template>
      <!-- A raster logo etched in frost: its ink turned white. -->
      <filter v-if="finish === 'crystal' && shape.raster" :id="`${uid}-frost`">
        <feColorMatrix type="matrix" values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  0 0 0 0.85 0" />
      </filter>
    </defs>

    <!-- Painted plywood: the cut edge peeking out below, the face, the logo painted over the grain. -->
    <template v-if="finish === 'plywood'">
      <path :transform="`translate(1.1 1.5) ${placed}`" :d="shape.outline" :fill="WOOD.edge" />
      <path :transform="placed" :d="shape.outline" :fill="WOOD.face" />
      <g :clip-path="`url(#${uid})`">
        <path :d="GRAIN" fill="none" :stroke="WOOD.grain" stroke-width="0.45" opacity="0.5" />
        <g :transform="placed" opacity="0.93">
          <path
            v-for="(paint, i) in shape.paths"
            :key="i"
            :d="paint.d"
            :fill="paintFill(paint.fill)"
          />
          <image
            v-if="shape.raster"
            :href="shape.raster"
            :width="shape.width"
            :height="shape.height"
            preserveAspectRatio="none"
          />
        </g>
        <path :d="GRAIN" fill="none" :stroke="WOOD.grainDark" stroke-width="0.35" opacity="0.18" />
      </g>
      <path
        :transform="placed"
        :d="shape.outline"
        fill="none"
        :stroke="WOOD.rim"
        :stroke-width="0.5 / fit"
      />
      <circle cy="3" r="2.2" fill="none" :stroke="WOOD.eye" stroke-width="1.1" />
    </template>

    <!-- Gilded: gold leaf with the logo in enamel, each colour fenced by a thin gold wire. -->
    <template v-else-if="finish === 'gilded'">
      <path :transform="`translate(1 1.4) ${placed}`" :d="shape.outline" fill="#6e5016" />
      <path :transform="placed" :d="shape.outline" :fill="`url(#${uid}-face)`" />
      <g :clip-path="`url(#${uid})`">
        <!-- Leaf gold, burnished in straight strokes: no wood grain on metal. -->
        <path :d="BRUSHED" fill="none" stroke="#fff6d0" stroke-width="0.3" opacity="0.28" />
        <g :transform="placed">
          <path
            v-for="(paint, i) in shape.paths"
            :key="i"
            :d="paint.d"
            :fill="paintFill(paint.fill)"
            stroke="#ecc965"
            :stroke-width="0.45 / fit"
            opacity="0.95"
          />
          <image
            v-if="shape.raster"
            :href="shape.raster"
            :width="shape.width"
            :height="shape.height"
            preserveAspectRatio="none"
            opacity="0.95"
          />
        </g>
        <path d="M-44 34 30 -12 37 -5 -37 41Z" fill="white" opacity="0.28" />
        <path d="M-44 44 30 -2 32 0 -42 46Z" fill="white" opacity="0.2" />
      </g>
      <path
        :transform="placed"
        :d="shape.outline"
        fill="none"
        stroke="#8a6418"
        :stroke-width="0.6 / fit"
      />
      <circle cy="3" r="2.2" fill="none" stroke="#d4a842" stroke-width="1.2" />
    </template>

    <!-- Porcelain: painted china — the logo in its own colours under a glossy glaze, a gold rim round the edge. -->
    <template v-else-if="finish === 'porcelain'">
      <path :transform="`translate(0.7 1) ${placed}`" :d="shape.outline" fill="#c3baab" />
      <path :transform="placed" :d="shape.outline" :fill="`url(#${uid}-face)`" />
      <g :clip-path="`url(#${uid})`">
        <g :transform="placed" opacity="0.9">
          <path
            v-for="(paint, i) in shape.paths"
            :key="i"
            :d="paint.d"
            :fill="paintFill(paint.fill)"
          />
          <image
            v-if="shape.raster"
            :href="shape.raster"
            :width="shape.width"
            :height="shape.height"
            preserveAspectRatio="none"
          />
        </g>
        <!-- The glaze: rounded shading toward the edges, a soft gloss and one crisp highlight. -->
        <path
          :transform="placed"
          :d="shape.outline"
          fill="none"
          stroke="#9c9282"
          :stroke-width="5 / fit"
          opacity="0.22"
        />
        <rect x="-40" y="-10" width="80" height="80" :fill="`url(#${uid}-gloss)`" />
        <path
          d="M-17 15Q-15 7-7 4"
          fill="none"
          stroke="white"
          stroke-width="2.2"
          stroke-linecap="round"
          opacity="0.85"
        />
        <circle cx="-3" cy="3.6" r="0.9" fill="white" opacity="0.9" />
      </g>
      <path
        :transform="placed"
        :d="shape.outline"
        fill="none"
        stroke="#c9a04a"
        :stroke-width="0.8 / fit"
      />
      <circle cy="3" r="2.2" fill="none" stroke="#c9a04a" stroke-width="1.1" />
    </template>

    <!-- Stained glass: amber cathedral glass with the logo's colours set in fine lead, lit from behind; it glows after dark. -->
    <template v-else-if="finish === 'stained-glass'">
      <circle
        class="hidden dark:inline"
        data-glow
        cx="0"
        cy="24"
        r="40"
        :fill="`url(#${uid}-glow)`"
      />
      <path
        :transform="`translate(0.6 0.9) ${placed}`"
        :d="shape.outline"
        fill="#2b2b2e"
        opacity="0.45"
      />
      <path :transform="placed" :d="shape.outline" fill="#e9b85a" fill-opacity="0.7" />
      <g :clip-path="`url(#${uid})`">
        <g :transform="placed">
          <path
            v-for="(paint, i) in shape.paths"
            :key="i"
            :d="paint.d"
            :fill="paintFill(paint.fill)"
            fill-opacity="0.82"
            stroke="#3a3a3c"
            :stroke-width="0.35 / fit"
          />
          <image
            v-if="shape.raster"
            :href="shape.raster"
            :width="shape.width"
            :height="shape.height"
            preserveAspectRatio="none"
            opacity="0.82"
          />
        </g>
        <!-- Light through the glass, brightest in the middle, and the ripples of hand-rolled sheet. -->
        <rect x="-40" y="-10" width="80" height="80" :fill="`url(#${uid}-light)`" />
        <!-- Tiny seed bubbles caught in hand-made glass. -->
        <path :d="SEEDS" fill="none" stroke="white" stroke-width="0.35" opacity="0.4" />
      </g>
      <path
        :transform="placed"
        :d="shape.outline"
        fill="none"
        stroke="#3a3a3c"
        :stroke-width="1.1 / fit"
      />
      <circle cy="3" r="2.2" fill="none" stroke="#55575c" stroke-width="1.2" />
    </template>

    <!-- Crystal: clear and faceted, the logo etched in frost. -->
    <template v-else>
      <path
        :transform="`translate(0.6 0.9) ${placed}`"
        :d="shape.outline"
        fill="#7fa6bf"
        opacity="0.45"
      />
      <path :transform="placed" :d="shape.outline" :fill="`url(#${uid}-face)`" />
      <g :clip-path="`url(#${uid})`">
        <path
          d="M-34 2 8 64M-12 -6 34 56M24 -6-24 64M-40 30 40 18"
          fill="none"
          stroke="white"
          stroke-width="0.6"
          opacity="0.6"
        />
        <g :transform="placed">
          <path
            v-for="(paint, i) in shape.paths"
            :key="i"
            :d="paint.d"
            fill="white"
            :fill-opacity="isLight(paint.fill) ? 0.4 : 0.85"
            stroke="#8fb5cc"
            :stroke-width="0.5 / fit"
          />
          <image
            v-if="shape.raster"
            :href="shape.raster"
            :width="shape.width"
            :height="shape.height"
            preserveAspectRatio="none"
            :filter="`url(#${uid}-frost)`"
          />
        </g>
      </g>
      <path
        :transform="placed"
        :d="shape.outline"
        fill="none"
        stroke="#6c9ab8"
        :stroke-width="0.95 / fit"
      />
      <path
        d="M-14 12l1 3 3 1-3 1-1 3-1-3-3-1 3-1z M15 30l.7 2 2 .7-2 .7-.7 2-.7-2-2-.7 2-.7z"
        fill="white"
      />
      <circle cy="3" r="2.2" fill="none" stroke="#b9c4cc" stroke-width="1.1" />
    </template>
  </g>
</template>

<script setup lang="ts">
import { computed, useId } from 'vue';

import { LOGO_ORNAMENTS, type LogoOrnamentShape } from './logoOrnaments';
import type { OrnamentFinish } from './premium';
import type { LogoOrnamentKind } from './types';
import { GRAIN, WOOD } from './wood';

const props = withDefaults(
  defineProps<{
    kind: LogoOrnamentKind;
    radius: number;
    finish?: OrnamentFinish;
  }>(),
  {
    finish: 'plywood',
  },
);

const uid = useId();

const shape = computed<LogoOrnamentShape>(() => LOGO_ORNAMENTS[props.kind]);
const gradient = computed(() => shape.value.gradient);

const luminance = (fill: string): number | null => {
  if (!/^#[0-9a-f]{6}$/i.test(fill)) {
    return null;
  }
  const [r, g, b] = [1, 3, 5].map((at) => parseInt(fill.slice(at, at + 2), 16));
  return 0.299 * r! + 0.587 * g! + 0.114 * b!;
};

/** Crystal keeps one tone, so light and dark paint become two strengths of frost to stay legible. */
const isLight = (fill: string) => {
  if (gradient.value) {
    return false;
  }
  const lum = luminance(fill);
  return lum !== null && lum > 150;
};

const paintFill = (fill: string) => (gradient.value ? `url(#${uid}-paint)` : fill);

// Pick the first luminous colour so stained glass never emits a black/brown halo on dark-ink logos.
const glowColour = computed(() => {
  const candidates = [...(gradient.value ?? []), ...shape.value.paths.map((path) => path.fill)];
  const bright = candidates.find((fill) => {
    const lum = luminance(fill);
    return lum !== null && lum >= 65;
  });
  return bright ?? '#f2c14e';
});

/** Fine parallel strokes across the gold, a little uneven. */
const BRUSHED = Array.from(
  { length: 34 },
  (_, i) => `M${-40 + i * 2.6} -6l${18 + (i % 3) * 4} 72`,
).join('');

/** Small bubbles, scattered but fixed so every pane looks the same each render. */
const SEEDS = [
  [-14, 12],
  [9, 8],
  [-5, 22],
  [16, 26],
  [-19, 33],
  [4, 37],
  [-9, 44],
  [13, 47],
  [0, 15],
  [-17, 20],
  [19, 38],
  [-2, 30],
]
  .map(
    ([x, y], i) =>
      `M${x! + 0.6 + (i % 3) * 0.2} ${y}a${0.6 + (i % 3) * 0.2} ${0.6 + (i % 3) * 0.2} 0 1 0 0 0.01`,
  )
  .join('');

// Wide logos may use a little more width than tall ones use height, so a flat sign stays legible.
const fit = computed(() => Math.min(56 / (shape.value.width + 10), 50 / (shape.value.height + 10)));

// Centred on the string, with the screw eye biting into the top of the cut.
const placed = computed(
  () =>
    `translate(${-(shape.value.hangX ?? shape.value.width / 2) * fit.value} ${4.6 - shape.value.hang * fit.value}) scale(${fit.value})`,
);
</script>
