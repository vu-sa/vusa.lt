<template>
  <!-- The weather the winter background follows, beside Pradžia's date; the city can be changed here too. -->
  <WeatherNote v-if="weatherOn" :city="sky.city.value" :weather="sky.weather.value" data-slot="hero-weather" @choose="sky.choose" />
</template>

<script setup lang="ts">
import { useSeason } from '../useSeason';

import { useSeasonWeather } from './useSeasonWeather';
import WeatherNote from './WeatherNote.vue';

const { weatherOn } = useSeason();
const sky = useSeasonWeather(() => weatherOn.value);
</script>
