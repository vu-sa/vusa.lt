<template>
  <div
    v-if="shown"
    ref="sky"
    class="sky pointer-events-none fixed inset-0 -z-10 overflow-hidden"
    aria-hidden="true"
    data-slot="quiet-glow"
  >
    <div v-for="hue in APART" :key="hue" ref="sides" class="side" :style="{ '--apart': hue }" />
  </div>
</template>

<script setup lang="ts">
import { useDark } from '@vueuse/core';
import { computed, useTemplateRef } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { quietPhase } from '@/Composables/useQuietMode';
import { useStartFm } from '@/Composables/useStartFm';

import { createSkyBeat, skySplit } from './quietSky';
import { useQuietBeat } from './useQuietBeat';

/**
 * In quiet mode the light sky of any background takes on a little colour with each nod of the turtle.
 * It is the song's colour (`useSongHue`), and now and then two neighbouring ones take turns side by side.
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
/** How far the sides are from the song's colour, in degrees. Together they add up to it. */
const APART = [-22, 22] as const;
/** Two overlapping sides add up, so as one colour each of them is fainter. All of the fading is here: a gradient that is itself faint shows rings. */
const STRENGTH = { together: 0.36, apart: 0.48 };

useQuietBeat(shown, () => {
  const nextLight = createSkyBeat();
  return ({ light: flash, delta, time }) => {
    const split = skySplit(time);
    const light = nextLight(flash, delta, split);
    const strength =
      Math.min(1, time / FADE_IN) *
      (STRENGTH.together + (STRENGTH.apart - STRENGTH.together) * split);

    sky.value?.style.setProperty('--split', split.toFixed(3));
    sides.value?.forEach((element, index) => {
      element.style.opacity = ((light[index] ?? 0) * strength).toFixed(2);
    });
  };
});
</script>

<style scoped>
.sky {
  /* As light as the sky behind it, so the page never gets brighter. Not a blend mode, which the browser
     can only mix in by drawing the whole page apart. */
  --glow: 0.94 0.045;
}
.side {
  --quiet-tone: oklch(var(--glow) calc(var(--song-hue) + var(--apart)));
  transition: --quiet-tone var(--song-fade) ease-in-out;
  position: absolute;
  inset: 0 -30vw;
  background: radial-gradient(ellipse 80vw 65vh at 50% 25% in srgb, var(--quiet-tone), transparent);
  opacity: 0;
  transform: translateX(calc(var(--split, 0) * -27vw));
}
.side:last-child {
  transform: translateX(calc(var(--split, 0) * 27vw));
}
</style>
