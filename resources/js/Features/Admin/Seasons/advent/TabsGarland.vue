<template>
  <!-- Runs the width of the tab bar and hangs into the page's top padding, never over a label or a heading. -->
  <div ref="root" class="pointer-events-none relative h-[22px] w-full" data-slot="tabs-garland">
    <svg
      v-if="width > 0"
      :viewBox="`0 0 ${width} 22`"
      class="absolute inset-0 h-full w-full overflow-visible"
      aria-hidden="true"
    >
      <defs>
        <radialGradient :id="`${uid}-glow`">
          <stop offset="0%" style="stop-color: var(--season-light-glow); stop-opacity: 0.7" />
          <stop offset="100%" style="stop-color: var(--season-light-glow); stop-opacity: 0" />
        </radialGradient>
      </defs>

      <path
        :d="garland.wire"
        fill="none"
        class="season-enter-fade stroke-season-straw dark:stroke-(--season-fir-edge)"
        stroke-width="1.3"
      />

      <!-- At night the wire carries a string of small lights. -->
      <g class="season-enter-fade hidden dark:inline">
        <g
          v-for="(light, i) in garland.lights"
          :key="i"
          class="season-garland-light"
          :style="{ animationDelay: `-${(i * 0.7) % 3}s` }"
        >
          <circle :cx="light.x" :cy="light.y + 2" r="6" :fill="`url(#${uid}-glow)`" />
          <circle :cx="light.x" :cy="light.y + 2" r="1.8" style="fill: var(--season-light)" />
        </g>
      </g>

      <!-- Lowered onto the wire one after another, left to right. -->
      <g
        v-for="(ornament, i) in garland.ornaments"
        :key="i"
        class="season-enter-drop"
        :style="{ animationDelay: `${0.3 + i * 0.06}s` }"
      >
        <DecorOrnament
          :x="ornament.x"
          :y="ornament.y"
          :thread="i === egg ? 0 : ornament.tall ? 2 : 1"
          :scale="i === egg ? 0.31 : ornament.tall ? 0.22 : 0.24"
          :kind="ornament.tall ? 'straw-tall' : 'straw'"
          :egg="i === egg"
          :spin="i * 0.9"
          :delay="(i * 1.7) % 5"
          :period="5 + (i % 3)"
          :sparkle="i === egg && sparkling"
        />
      </g>
    </svg>

    <SnowEggButton
      v-if="garland.ornaments[egg]"
      class="absolute top-0 h-[22px] w-7 pointer-coarse:hidden"
      :style="{ left: `${garland.ornaments[egg]!.x - 14}px` }"
      @sparkle="sparkle"
    />
  </div>
</template>

<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { computed, ref, useId } from 'vue';

import { quietPhase } from '@/Composables/useQuietMode';
import { useSteppedAnimations } from '@/Composables/useSteppedAnimations';

import DecorOrnament from './DecorOrnament.vue';
import { garlandLayout } from './garlandLayout';
import SnowEggButton from './SnowEggButton.vue';
import { useSparkle } from './useSparkle';

const root = ref<HTMLElement | null>(null);
const { width } = useElementSize(root);
useSteppedAnimations(root, { active: () => quietPhase.value !== 'quiet' });

const garland = computed(() => garlandLayout(Math.round(width.value)));
/** The easter egg hangs from the middle of the bar. */
const egg = computed(() => Math.floor(garland.value.ornaments.length / 2));

const uid = useId();
const { sparkling, sparkle } = useSparkle();
</script>

<style scoped>
/* Keyframes are the one thing utilities can't express here. */
@keyframes season-garland-twinkle {
  from {
    opacity: 0.45;
  }
  to {
    opacity: 1;
  }
}

.season-garland-light {
  animation: season-garland-twinkle 3s ease-in-out infinite alternate;
}

@media (prefers-reduced-motion: reduce) {
  .season-garland-light {
    animation: none;
  }
}

:global(html.reduce-motion) .season-garland-light {
  animation: none;
}
</style>
