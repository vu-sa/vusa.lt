<template>
  <!-- Drawn at tree size and scaled down, so the straw keeps the tree's proportions at any size. -->
  <g :transform="`translate(${x} ${y})`" data-slot="decor-ornament">
    <g
      class="season-decor-sway"
      :style="{ animationDelay: `-${delay}s`, animationDuration: `${period}s` }"
    >
      <line
        x1="0"
        y1="0"
        x2="0"
        :y2="thread"
        style="stroke: var(--season-straw-shade)"
        stroke-width="0.8"
      />
      <g :transform="`translate(0 ${thread}) scale(${scale})`">
        <!-- By day a straw ornament… -->
        <g class="dark:hidden">
          <TreeOrnament
            :anchor="{ x: 0, y: 0 }"
            :thread="0"
            :kind="egg ? 'straw-garden' : kind"
            :spin
          />
        </g>
        <!-- …at night a small warm light. -->
        <!-- The snow ornament is drawn larger for its straw garden; its light stays only a little bigger. -->
        <g class="hidden dark:inline" :transform="egg ? 'scale(0.72)' : undefined">
          <circle
            cx="0"
            cy="22"
            :r="egg ? 70 : 58"
            :fill="`url(#${uid}-glow)`"
            class="season-decor-twinkle"
            :style="{ animationDelay: `-${delay}s` }"
          />
          <rect x="-6" y="0" width="12" height="9" style="fill: var(--season-straw-shade)" />
          <!-- The one that makes it snow burns a little brighter. -->
          <circle
            cx="0"
            cy="24"
            :r="egg ? 18 : 16"
            :style="{ fill: egg ? 'var(--season-straw-light)' : 'var(--season-light)' }"
          />
          <defs>
            <radialGradient :id="`${uid}-glow`">
              <stop
                offset="0%"
                style="stop-color: var(--season-light-glow)"
                :stop-opacity="egg ? 0.85 : 0.6"
              />
              <stop offset="100%" style="stop-color: var(--season-light-glow); stop-opacity: 0" />
            </radialGradient>
          </defs>
        </g>
        <!-- A short shine when it is touched with reduced motion on, instead of the snow. -->
        <circle
          v-if="sparkle"
          cx="0"
          cy="22"
          r="44"
          style="fill: var(--season-straw-light)"
          opacity="0.55"
          data-slot="decor-sparkle"
        />
      </g>
    </g>
  </g>
</template>

<script setup lang="ts">
import { useId } from 'vue';

import TreeOrnament from '../tree/ornament/TreeOrnament.vue';
import type { OrnamentKind } from '../tree/ornament/types';

withDefaults(
  defineProps<{
    x: number;
    y: number;
    /** String length in this drawing's units. */
    thread?: number;
    /** Tree units → this drawing's units. */
    scale?: number;
    kind?: OrnamentKind;
    spin?: number;
    /** Seconds into the sway, so neighbours don't swing in step. */
    delay?: number;
    period?: number;
    sparkle?: boolean;
    /** The ornament that sets off the snow: a straw garden (šiaudinis sodas) by day, a brighter light at night. */
    egg?: boolean;
  }>(),
  {
    thread: 10,
    scale: 0.3,
    kind: 'straw',
    spin: 0.5,
    delay: 0,
    period: 5,
    sparkle: false,
    egg: false,
  },
);

const uid = useId();
</script>

<style scoped>
/* Keyframes are the one thing utilities can't express here. */
@keyframes season-decor-sway {
  from {
    transform: rotate(-4deg);
  }
  to {
    transform: rotate(4deg);
  }
}

@keyframes season-decor-twinkle {
  from {
    opacity: 0.55;
  }
  to {
    opacity: 1;
  }
}

.season-decor-sway {
  animation: season-decor-sway ease-in-out infinite alternate;
  /* The string's tie point is the top centre of what hangs from it. */
  transform-box: fill-box;
  transform-origin: top center;
}

.season-decor-twinkle {
  animation: season-decor-twinkle 2.6s ease-in-out infinite alternate;
}

@media (prefers-reduced-motion: reduce) {
  .season-decor-sway,
  .season-decor-twinkle {
    animation: none;
  }
}
</style>
