<template>
  <div
    v-if="shown"
    ref="sky"
    class="sky pointer-events-none fixed inset-0 -z-10 overflow-hidden"
    aria-hidden="true"
    data-slot="quiet-glow"
  >
    <div v-for="side in 2" :key="side" ref="sides" class="side" />
  </div>
</template>

<script setup lang="ts">
import { useDark } from '@vueuse/core';
import { computed, useTemplateRef } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { quietPhase } from '@/Composables/useQuietMode';
import { useStartFm } from '@/Composables/useStartFm';

import { createSkyBeat, skyHue, skySplit } from './quietSky';
import { useQuietBeat } from './useQuietBeat';

/**
 * In quiet mode the light sky of any background takes on a little colour with each nod of the turtle.
 * The colour wanders slowly, and now and then two neighbouring ones take turns side by side.
 * The dark theme has `QuietNight`.
 */
const dark = useDark();
const { isListening, hasLevels } = useStartFm();
const { isReducedMotion } = useAccessibilityPreferences();
const sky = useTemplateRef<HTMLElement>('sky');
const sides = useTemplateRef<HTMLElement[]>('sides');
const shown = computed(
  () =>
    !dark.value &&
    quietPhase.value === 'quiet' &&
    isListening.value &&
    hasLevels.value &&
    !isReducedMotion.value,
);

const FADE_IN = 3000;
/** Where two colours part to, in degrees. They do so while the hue is at its bluest, so they are blue and violet. */
const APART = [-15, 50] as const;
/** Two overlapping sides add up, so as one colour each of them is fainter. All of the fading is here: a gradient that is itself faint shows rings. */
const STRENGTH = { together: 0.25, apart: 0.36 };

useQuietBeat(shown, () => {
  const nextLight = createSkyBeat();
  return ({ nod, delta, time }) => {
    const split = skySplit(time);
    const light = nextLight(nod, delta, split);
    const strength =
      Math.min(1, time / FADE_IN) *
      (STRENGTH.together + (STRENGTH.apart - STRENGTH.together) * split);
    const hue = skyHue(time);

    sky.value?.style.setProperty('--split', split.toFixed(3));
    sides.value?.forEach((element, index) => {
      element.style.opacity = ((light[index] ?? 0) * strength).toFixed(2);
      // Whole degrees: every change repaints the colour, and nobody sees less than one.
      element.style.setProperty('--hue', String(Math.round(hue + split * (APART[index] ?? 0))));
    });
  };
});
</script>

<style scoped>
.sky {
  /* As light as the sky behind it, so the page never gets brighter. Not a blend mode, which the browser
     can only mix in by drawing the whole page apart. */
  --glow: 0.94 0.04;
}
.side {
  position: absolute;
  inset: 0 -30vw;
  background: radial-gradient(
    ellipse 80vw 65vh at 50% 25% in srgb,
    oklch(var(--glow) var(--hue, 270)),
    transparent
  );
  opacity: 0;
  transform: translateX(calc(var(--split, 0) * -27vw));
}
.side:last-child {
  transform: translateX(calc(var(--split, 0) * 27vw));
}
</style>
