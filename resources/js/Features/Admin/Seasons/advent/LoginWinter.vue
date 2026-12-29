<template>
  <!-- `photo` fills the login photo: snow over it and a bough from its top-right corner. `corner` is the phones' bough over the form. -->
  <div
    ref="root"
    class="pointer-events-none absolute inset-0 overflow-hidden"
    :data-slot="`login-winter-${place}`"
  >
    <!-- Flakes stay white over the dark photo in both themes. -->
    <div
      v-if="place === 'photo'"
      class="absolute inset-0 [--season-snowflake:oklch(0.97_0.005_240)]"
      data-slot="login-snow"
    >
      <SnowFall :intensity="1" :wind="1.5" :density="0.6" />
    </div>

    <div :class="['absolute top-0 right-0', place === 'photo' ? 'h-48 w-96' : 'h-24 w-48']">
      <svg
        viewBox="0 0 320 160"
        class="absolute inset-0 h-full w-full overflow-visible"
        aria-hidden="true"
      >
        <g class="season-login-bough">
          <FirBough />
          <DecorOrnament v-for="ornament in ORNAMENTS" :key="ornament.x" v-bind="ornament" />
        </g>
      </svg>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useTemplateRef } from 'vue';

import { useSteppedAnimations } from '@/Composables/useSteppedAnimations';
import SnowFall from '@/Features/Admin/Appearance/falling/SnowFall.vue';

import type { OrnamentKind } from '../tree/ornament/types';
import DecorOrnament from './DecorOrnament.vue';
import { along, STEM_BEND } from './firBough';
import FirBough from './FirBough.vue';

withDefaults(defineProps<{ place?: 'photo' | 'corner' }>(), { place: 'photo' });

useSteppedAnimations(useTemplateRef<HTMLElement>('root'));

const hangFrom = (t: number, thread: number, kind: OrnamentKind, delay: number) => {
  const [x, y] = along(STEM_BEND, t);
  return { x, y: y + 4, thread, scale: 0.3, kind, delay, period: 6 };
};

const ORNAMENTS = [
  hangFrom(0.32, 10, 'straw', 0.4),
  hangFrom(0.56, 14, 'straw-tall', 2.2),
  hangFrom(0.8, 7, 'straw', 3.6),
];
</script>

<style scoped>
/* Keyframes are the one thing utilities can't express here. */
@keyframes season-login-bough-sway {
  from {
    transform: rotate(-0.6deg);
  }
  to {
    transform: rotate(0.6deg);
  }
}

.season-login-bough {
  animation: season-login-bough-sway 7s ease-in-out infinite alternate;
  transform-box: view-box;
  transform-origin: 100% 0;
}

@media (prefers-reduced-motion: reduce) {
  .season-login-bough {
    animation: none;
  }
}

:global(html.reduce-motion) .season-login-bough {
  animation: none;
}
</style>
