<template>
  <!-- Drawn in one vector coordinate space so individual 2px bars never snap to uneven device widths. -->
  <svg
    ref="root"
    viewBox="0 0 14 12"
    :class="cn('inline-block h-3 w-3.5 shrink-0 overflow-visible text-brand', props.class)"
    :data-motion="motion"
    data-slot="radio-bars"
    focusable="false"
    aria-hidden="true"
  >
    <rect
      v-for="bar in BAR_COUNT"
      :key="bar"
      ref="bars"
      :x="(bar - 1) * 4"
      y="0"
      width="2"
      height="12"
      fill="currentColor"
      class="bar"
    />
  </svg>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { computed, useTemplateRef, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { BAR_COUNT } from '@/Composables/useAudioLevels';
import { useEffectFrames } from '@/Composables/useEffectFrames';
import { useStartFm } from '@/Composables/useStartFm';
import { useSteppedAnimations } from '@/Composables/useSteppedAnimations';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();

/**
 * Small bars that move with START FM. Where the sound cannot be read, as on phones, they move by
 * themselves; muted or with reduced motion they stand still. Mount them only while the radio plays.
 */
const { isListening, hasLevels, readLevels } = useStartFm();
const { isReducedMotion } = useAccessibilityPreferences();
const bars = useTemplateRef<SVGRectElement[]>('bars');

const moving = computed(() => isListening.value && !isReducedMotion.value);
const motion = computed(() => {
  if (!moving.value) return 'still';
  return hasLevels.value ? 'levels' : 'loop';
});

useSteppedAnimations(useTemplateRef<SVGSVGElement>('root'), {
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
  transform-box: fill-box;
  transform-origin: bottom;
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
