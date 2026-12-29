<template>
  <div v-if="background.scene" data-slot="app-background" :data-background="background.key">
    <!-- Behind everything: the scene, turned down so it never competes with the page. -->
    <div
      class="pointer-events-none fixed inset-0 -z-10"
      aria-hidden="true"
      data-slot="app-background-scene"
    >
      <component :is="background.scene" :cloud-cover="shownCloudCover(weather)" :wind />
    </div>

    <!-- Between the scene and the page, thinned for working pages, never over what people read. -->
    <div
      class="pointer-events-none fixed inset-0 -z-10"
      aria-hidden="true"
      data-slot="app-background-falling"
      data-seasonal-quiet
    >
      <SnowFall :intensity="snow" :wind :density="DENSITY" />
      <RainFall :intensity="rain" :wind :density="DENSITY" />
    </div>

    <QuietGlow />
    <QuietNight />
  </div>
</template>

<script setup lang="ts">
import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';

import RainFall from './falling/RainFall.vue';
import SnowFall from './falling/SnowFall.vue';
import QuietGlow from './QuietGlow.vue';
import QuietNight from './QuietNight.vue';
import { useBackgroundWeather } from './useAppearance';
import { useSongHue } from './useSongHue';
import { shownCloudCover } from './weather/types';

const DENSITY = 0.4;

useSongHue();

const { contrast } = useAccessibilityPreferences();
/** The easter egg's gust is the shell's `SnowGust`, so this layer follows only the weather and the person's choice. */
const { background, weather, snow, rain, wind } = useBackgroundWeather(() => !contrast.value); // high contrast hides the scene in CSS
</script>
