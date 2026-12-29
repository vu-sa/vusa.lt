<template>
  <Transition name="night" :duration="{ enter: 9000, leave: 600 }">
    <div v-if="shown" ref="night" class="night" aria-hidden="true" data-slot="quiet-night">
      <div class="layer tint" />
      <div class="layer shade" />
      <div class="layer beat" />
    </div>
  </Transition>
</template>

<script setup lang="ts">
import { useDark } from '@vueuse/core';
import { computed, useTemplateRef } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { quietPhase } from '@/Composables/useQuietMode';

import { createSkyBeat, nightHue } from './quietSky';
import { useQuietBeat } from './useQuietBeat';

/**
 * In quiet mode the whole dark scene, whichever it is, turns a slowly changing blue. The beat only
 * lifts its brightness a little. The light theme has `QuietGlow`.
 */
const dark = useDark();
const { isReducedMotion } = useAccessibilityPreferences();
const night = useTemplateRef<HTMLElement>('night');
const shown = computed(
  () =>
    dark.value &&
    !isReducedMotion.value &&
    (quietPhase.value === 'leaving' || quietPhase.value === 'quiet'),
);

useQuietBeat(shown, () => {
  const nextLight = createSkyBeat();
  return ({ nod, delta, time }) => {
    // Whole degrees: every change repaints the screen, and nobody sees less than one.
    night.value?.style.setProperty('--hue', String(Math.round(nightHue(time))));
    night.value?.style.setProperty('--beat', nextLight(nod, delta, 0)[0].toFixed(3));
  };
});
</script>

<style scoped>
/* No box of its own, so that the tint blends with the scene behind it. */
.night {
  display: contents;
}
.layer {
  position: fixed;
  inset: 0;
  z-index: -10;
  pointer-events: none;
}
.tint {
  background: oklch(0.5 0.06 var(--hue, 247));
  mix-blend-mode: color;
  opacity: 0.55;
}
/* Darker than the scene behind working pages: an HDR screen shows far more of its light. */
.shade {
  background: black;
  opacity: 0.35;
}
.beat {
  background: oklch(0.5 0.06 var(--hue, 247) / 5%);
  opacity: var(--beat, 0);
}

.night-enter-active .layer {
  animation: night-in 9s ease-in-out;
}
.night-leave-active .layer {
  animation: night-in 600ms ease-out reverse forwards;
}
@keyframes night-in {
  from {
    opacity: 0;
  }
}
</style>
