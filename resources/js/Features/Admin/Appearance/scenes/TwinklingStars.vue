<template>
  <div v-if="shown" data-slot="twinkling-stars">
    <span
      v-for="(star, index) in STARS"
      :key="index"
      ref="stars"
      class="star"
      :style="{ left: star.left, top: star.top, width: star.size, height: star.size }"
    />
  </div>
</template>

<script setup lang="ts">
import { useTemplateRef } from 'vue';

import { seededRandom } from '@/Utils/seededRandom';

import { useNightMusic } from '../useNightMusic';
import { useQuietBeat } from '../useQuietBeat';
import { createTwinkling } from './twinkling';

/** A few more stars in quiet mode at night, that light up with the hi-hats. */
const random = seededRandom(2412);
const STARS = Array.from({ length: 22 }, () => ({
  left: `${(2 + random() * 96).toFixed(1)}%`,
  top: `${(3 + random() * 48).toFixed(1)}%`,
  size: `${(2.2 + random() * 1.8).toFixed(1)}px`,
}));

const shown = useNightMusic();
const stars = useTemplateRef<HTMLElement[]>('stars');

useQuietBeat(shown, () => {
  const twinkle = createTwinkling(STARS.length);
  const drawn = STARS.map(() => '0.00');
  return ({ high, delta }) => {
    twinkle(high, delta).forEach((level, index) => {
      const opacity = level.toFixed(2);
      const star = stars.value?.[index];
      if (!star || drawn[index] === opacity) return;
      drawn[index] = opacity;
      star.style.opacity = opacity;
    });
  };
});
</script>

<style scoped>
.star {
  position: absolute;
  border-radius: 50%;
  background: var(--season-snowflake);
  opacity: 0;
}
</style>
