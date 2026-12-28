<template>
  <!-- The chosen city's weather beside Pradžia's date; the city can be changed here too. -->
  <WeatherNote
    v-if="heroWeather"
    :city="sky.city.value"
    :weather="sky.weather.value"
    data-slot="hero-weather"
    @choose="sky.choose"
  />
</template>

<script setup lang="ts">
import { useUIPreferences } from '@/Composables/useUIPreferences';

import { useCityWeather } from './useCityWeather';
import WeatherNote from './WeatherNote.vue';

const { heroWeather } = useUIPreferences();
const sky = useCityWeather(() => heroWeather.value);
</script>
