<template>
  <div data-slot="winter-sky">
    <!-- Behind everything: a faint sky, clouds and forest, the tree page's backdrop turned down. -->
    <div v-if="weatherOn" class="pointer-events-none fixed inset-0 -z-10" aria-hidden="true" data-slot="winter-sky-backdrop">
      <ForestBackdrop strength="ambient" class="absolute inset-0 h-full w-full" />
      <SkyClouds strength="ambient" :cover="shownCloudCover(weather)" class="absolute inset-x-0 top-0 h-[55vh] w-full" />
    </div>

    <!-- In front of the content but under the chrome and dialogs: the real snow, thinned for working pages. -->
    <div class="pointer-events-none fixed inset-0 z-30" aria-hidden="true" data-slot="winter-sky-snow" data-seasonal-quiet>
      <SnowFall :intensity :wind :density />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { useSeason } from '../useSeason';
import { useSeasonSnow } from '../useSeasonSnow';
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
const { gusting } = useSeasonSnow();
const sky = useSeasonWeather(() => weatherOn.value && props.preview === undefined);
const weather = computed(() => (props.preview === undefined ? sky.weather.value : props.preview));

/** A gust from the easter egg snows hard even when the weather is off or it isn't snowing outside. */
const intensity = computed(() => (gusting.value ? 3 : (weatherOn.value ? weather.value?.snow ?? 0 : 0)));
const wind = computed(() => (gusting.value ? Math.max(weather.value?.wind ?? 0, 5) : weather.value?.wind ?? 0));
const density = computed(() => (gusting.value ? 1 : 0.4));
</script>
