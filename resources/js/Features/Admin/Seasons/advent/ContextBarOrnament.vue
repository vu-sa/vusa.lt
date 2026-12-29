<template>
  <!-- Visual-only mobile garland across the context bar; shallow swags and small ornaments stay inside the page's 16px top padding. -->
  <div
    ref="root"
    class="pointer-events-none relative h-4 w-full"
    aria-hidden="true"
    data-slot="context-bar-ornament"
  >
    <svg
      v-if="width > 0"
      :viewBox="`0 0 ${width} 16`"
      class="absolute inset-0 h-full w-full overflow-visible"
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
        stroke-width="1.2"
      />

      <g class="season-enter-fade hidden dark:inline">
        <g
          v-for="(light, i) in garland.lights"
          :key="i"
          class="season-garland-light"
          :style="{ animationDelay: `-${(i * 0.7) % 3}s` }"
        >
          <circle :cx="light.x" :cy="light.y + 1.5" r="5" :fill="`url(#${uid}-glow)`" />
          <circle :cx="light.x" :cy="light.y + 1.5" r="1.5" style="fill: var(--season-light)" />
        </g>
      </g>

      <g
        v-for="(ornament, i) in garland.ornaments"
        :key="i"
        class="season-enter-drop"
        :style="{ animationDelay: `${0.25 + i * 0.06}s` }"
      >
        <DecorOrnament
          :x="ornament.x"
          :y="ornament.y"
          :thread="0"
          :scale="i === centre ? 0.24 : ornament.tall ? 0.17 : 0.19"
          :kind="ornament.tall ? 'straw-tall' : 'straw'"
          :egg="i === centre"
          :spin="i * 0.9"
          :delay="(i * 1.7) % 5"
          :period="5 + (i % 3)"
        />
      </g>
    </svg>
  </div>
</template>

<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { computed, ref, useId } from 'vue';

import { quietPhase } from '@/Composables/useQuietMode';
import { useSteppedAnimations } from '@/Composables/useSteppedAnimations';

import DecorOrnament from './DecorOrnament.vue';
import { garlandLayout } from './garlandLayout';

const root = ref<HTMLElement | null>(null);
const { width } = useElementSize(root);
useSteppedAnimations(root, { active: () => quietPhase.value !== 'quiet' });
const garland = computed(() =>
  garlandLayout(Math.round(width.value), { swag: 95, sag: 3.5, lightsPerSwag: 5 }),
);
const centre = computed(() => Math.floor(garland.value.ornaments.length / 2));
const uid = useId();
</script>

<style scoped>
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
