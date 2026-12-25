<template>
  <div data-slot="winter-sky">
    <!-- Behind everything: a faint sky, clouds and forest, the tree page's backdrop turned down. -->
    <div v-if="weatherOn" class="pointer-events-none fixed inset-0 -z-10" aria-hidden="true" data-slot="winter-sky-backdrop">
      <ForestBackdrop strength="ambient" class="absolute inset-0 h-full w-full" />
      <SkyClouds strength="ambient" :cover="shownCloudCover(weather)" class="absolute inset-x-0 top-12 h-[55vh] w-full md:top-20" />
    </div>

    <!-- Between the forest and the page: the real snow, thinned for working pages, never over what people read. -->
    <div class="pointer-events-none fixed inset-0 -z-10" aria-hidden="true" data-slot="winter-sky-snow" data-seasonal-quiet>
      <SnowFall :intensity :wind :density />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { useSeason } from '../useSeason';
import ForestBackdrop from '../weather/ForestBackdrop.vue';
import SkyClouds from '../weather/SkyClouds.vue';
import SnowFall from '../weather/SnowFall.vue';
import { shownCloudCover, type SeasonWeather } from '../weather/types';
import { useSeasonWeather } from '../weather/useSeasonWeather';

const props = defineProps<{
  /** Preview only (Storybook): weather to show instead of fetching the chosen city's. */
  preview?: SeasonWeather | null;
}>();

const { weatherOn } = useSeason();
const sky = useSeasonWeather(() => weatherOn.value && props.preview === undefined);
const weather = computed(() => (props.preview === undefined ? sky.weather.value : props.preview));

/** The easter egg's gust is the shell's `SnowGust`, so this layer only follows the weather. */
const intensity = computed(() => (weatherOn.value ? weather.value?.snow ?? 0 : 0));
const wind = computed(() => weather.value?.wind ?? 0);
const density = 0.4;
</script>
