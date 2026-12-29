<template>
  <span
    ref="root"
    class="inline-flex h-3 items-end gap-0.5"
    :data-motion="motion"
    data-slot="radio-bars"
    aria-hidden="true"
  >
    <span
      v-for="bar in BAR_COUNT"
      :key="bar"
      ref="bars"
      class="bar h-full w-0.5 origin-bottom bg-brand"
    />
  </span>
</template>

<script setup lang="ts">
import { computed, useTemplateRef, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { BAR_COUNT } from '@/Composables/useAudioLevels';
import { useEffectFrames } from '@/Composables/useEffectFrames';
import { useStartFm } from '@/Composables/useStartFm';
import { useSteppedAnimations } from '@/Composables/useSteppedAnimations';

/**
 * Small bars that move with START FM. Where the sound cannot be read, as on phones, they move by
 * themselves; muted or with reduced motion they stand still. Mount them only while the radio plays.
 */
const { isListening, hasLevels, readLevels } = useStartFm();
const { isReducedMotion } = useAccessibilityPreferences();
const bars = useTemplateRef<HTMLElement[]>('bars');

const moving = computed(() => isListening.value && !isReducedMotion.value);
const motion = computed(() => {
  if (!moving.value) return 'still';
  return hasLevels.value ? 'levels' : 'loop';
});

useSteppedAnimations(useTemplateRef<HTMLElement>('root'), {
  every: 1,
  active: () => motion.value === 'loop',
});

const { pause, resume } = useEffectFrames(() => {
  const levels = readLevels();
  bars.value?.forEach((bar, index) => {
    bar.style.setProperty('--level', (levels?.bars[index] ?? 0).toFixed(2));
  });
});
watch(motion, (now) => (now === 'levels' ? resume() : pause()), { immediate: true });
</script>

<style scoped>
.bar {
  transform: scaleY(0.35);
}
.bar:nth-child(even) {
  transform: scaleY(0.6);
}

[data-motion='levels'] .bar {
  transform: scaleY(calc(0.15 + var(--level, 0) * 0.85));
}

[data-motion='loop'] .bar {
  animation: bounce 900ms ease-in-out infinite alternate;
}
[data-motion='loop'] .bar:nth-child(2) {
  animation-duration: 650ms;
  animation-delay: -300ms;
}
[data-motion='loop'] .bar:nth-child(3) {
  animation-duration: 780ms;
  animation-delay: -500ms;
}
[data-motion='loop'] .bar:nth-child(4) {
  animation-duration: 560ms;
  animation-delay: -150ms;
}

@keyframes bounce {
  from {
    transform: scaleY(0.2);
  }
  to {
    transform: scaleY(1);
  }
}
</style>
