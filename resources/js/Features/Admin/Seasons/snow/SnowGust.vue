<template>
  <!-- Behind the page, over the winter backdrop. Faded by hand, not with <Transition>: a leaving component is unmounted
       at once, and the flakes would stop mid-fade. -->
  <div
    v-if="shown"
    :class="[
      'pointer-events-none fixed inset-0 -z-10 transition-opacity duration-[2500ms] ease-in',
      gusting ? 'opacity-100' : 'opacity-0',
    ]"
    aria-hidden="true"
    data-slot="season-snow-gust"
    data-seasonal-quiet
    @transitionend.self="finishFade"
    @transitioncancel.self="finishFade"
  >
    <SnowFall :intensity="3" :wind="5" from-top />
  </div>
</template>

<script setup lang="ts">
import { onUnmounted, ref, watch } from 'vue';

import SnowFall from '@/Features/Admin/Appearance/falling/SnowFall.vue';

import { useSeasonSnow } from '../useSeasonSnow';

const FADE_FALLBACK_MS = 2600;

const { gusting } = useSeasonSnow();

/** Outlives `gusting` by the fade, so the flakes keep falling while they disappear. */
const shown = ref(gusting.value);
let fallbackTimer: ReturnType<typeof setTimeout> | null = null;

const clearFallback = () => {
  if (fallbackTimer !== null) {
    clearTimeout(fallbackTimer);
    fallbackTimer = null;
  }
};

const finishFade = () => {
  clearFallback();
  shown.value = gusting.value;
};

watch(gusting, (snowing) => {
  clearFallback();
  if (snowing) {
    shown.value = true;
  }
  else {
    // Hidden by `display: none` on quiet pages skips `transitionend`, so unmount via fallback timer.
    fallbackTimer = setTimeout(finishFade, FADE_FALLBACK_MS);
  }
});

onUnmounted(clearFallback);
</script>
