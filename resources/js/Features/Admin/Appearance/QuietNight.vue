<template>
  <Transition name="night" :duration="{ enter: 9000, leave: 600 }">
    <div v-if="shown" class="night" aria-hidden="true" data-slot="quiet-night">
      <div class="shade" />
    </div>
  </Transition>
</template>

<script setup lang="ts">
import { useDark } from '@vueuse/core';
import { computed } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { quietPhase } from '@/Composables/useQuietMode';

/**
 * In quiet mode the whole dark scene, whichever it is, darkens to the colour of the song (`useSongHue`).
 * `ForestGlow` lights the horizon up to the beat in both light and dark themes.
 */
const dark = useDark();
const { isReducedMotion } = useAccessibilityPreferences();
const shown = computed(
  () =>
    dark.value &&
    !isReducedMotion.value &&
    (quietPhase.value === 'leaving' || quietPhase.value === 'quiet'),
);
</script>

<style scoped>
/* No box of its own: the shade lies straight on the scene. */
.night {
  display: contents;
}
/* Darker than the scene behind working pages: an HDR screen shows far more of its light. Not a blend mode:
   the browser would draw the whole page apart to mix it in, again with every snowflake. */
.shade {
  position: fixed;
  inset: 0;
  z-index: -10;
  pointer-events: none;
  background: oklch(0.12 0.035 var(--song-hue));
  transition: background-color var(--song-fade) ease-in-out;
  opacity: 0.45;
}

.night-enter-active .shade {
  animation: night-in 9s ease-in-out;
}
.night-leave-active .shade {
  animation: night-in 600ms ease-out reverse forwards;
}
@keyframes night-in {
  from {
    opacity: 0;
  }
}
</style>
