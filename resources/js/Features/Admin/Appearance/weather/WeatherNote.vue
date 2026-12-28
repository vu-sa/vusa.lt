<template>
  <div
    class="inline-flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-muted-foreground"
    data-slot="weather-note"
  >
    <component :is="icon" class="size-3.5 shrink-0" aria-hidden="true" />
    <DropdownMenu>
      <DropdownMenuTrigger
        :class="[
          'relative inline-flex items-center gap-0.5 underline decoration-dotted underline-offset-2 hover:text-foreground',
          'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
          // A 44px touch target that reaches past the text instead of making the line itself taller.
          'pointer-coarse:after:absolute pointer-coarse:after:-inset-x-2 pointer-coarse:after:-inset-y-3.5',
        ]"
        :aria-label="`${$t(`appearance.city.${city}`)}. ${$t('appearance.weather.city')}`"
        data-slot="weather-city"
      >
        {{ $t(`appearance.city.${city}`) }}
        <ChevronDown class="size-3" aria-hidden="true" />
      </DropdownMenuTrigger>
      <DropdownMenuContent align="start">
        <DropdownMenuRadioGroup
          :model-value="city"
          @update:model-value="(value) => emit('choose', value as WeatherCity)"
        >
          <DropdownMenuRadioItem v-for="option in WEATHER_CITIES" :key="option" :value="option">
            {{ $t(`appearance.city.${option}`) }}
          </DropdownMenuRadioItem>
        </DropdownMenuRadioGroup>
        <DropdownMenuSeparator />
        <DropdownMenuItem as-child>
          <Link :href="route('profile.appearance')">
            {{ $t('appearance.manage') }}
          </Link>
        </DropdownMenuItem>
        <DropdownMenuItem as-child>
          <WeatherSource />
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
    <template v-if="weather">
      <span v-if="hasFeelsLike" class="whitespace-nowrap"
        >·&#32;<button
          type="button"
          :class="[
            'relative cursor-pointer underline decoration-dotted underline-offset-2 hover:text-foreground',
            'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
            'pointer-coarse:after:absolute pointer-coarse:after:-inset-x-1 pointer-coarse:after:-inset-y-3.5',
          ]"
          :title="
            $t(
              feelsLikeShown
                ? 'appearance.weather.show_measured'
                : 'appearance.weather.show_feels_like',
            )
          "
          data-slot="weather-temperature"
          @click="mode = feelsLikeShown ? 'measured' : 'feels-like'"
        >
          {{
            feelsLikeShown
              ? $t('appearance.weather.feels_like', { temperature })
              : `${temperature}°`
          }}
        </button></span
      >
      <span
        v-else
        class="whitespace-nowrap"
        :aria-label="$t('appearance.weather.label')"
        data-slot="weather-temperature"
        >· {{ temperature }}°</span
      >
      <!-- `stacked` (narrow corners): below md the sky and wind take their own line, without a leading dot. -->
      <span
        v-if="weather.condition || weather.wind >= 1"
        :class="stacked ? 'max-md:basis-full' : undefined"
      >
        <template v-if="weather.condition">
          <span :class="stacked ? 'max-md:hidden' : undefined">&#32;· </span
          ><span class="whitespace-nowrap">{{
            $t(`appearance.weather.${weather.condition}`)
          }}</span>
        </template>
        <template v-if="weather.wind >= 1">
          <span :class="stacked && !weather.condition ? 'max-md:hidden' : undefined">&#32;· </span
          ><span class="whitespace-nowrap">{{
            $t('appearance.weather.wind', { speed: String(Math.round(weather.wind)) })
          }}</span>
        </template>
      </span>
      <!-- A phone's corner has no room for it; the page shows it elsewhere there. -->
      <WeatherSource v-if="attribution" class="basis-full max-md:hidden" />
    </template>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown, Cloud, CloudFog, CloudRain, Moon, Snowflake, Sun } from '@lucide/vue';
import { useStorage } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';

import { WEATHER_CITIES, type WeatherCity, type CityWeather } from './types';
import WeatherSource from './WeatherSource.vue';

const props = defineProps<{
  city: WeatherCity;
  weather: CityWeather | null;
  /** In a narrow corner: on small screens the details go under the city. */
  stacked?: boolean;
  /** Names the data source under the weather from md up (the Eglutė page). */
  attribution?: boolean;
}>();

const emit = defineEmits<{
  choose: [city: WeatherCity];
}>();

const icon = computed(() => {
  switch (props.weather?.condition) {
    case 'snow':
      return Snowflake;
    case 'rain':
      return CloudRain;
    case 'fog':
      return CloudFog;
    case 'cloudy':
      return Cloud;
    default:
      return props.weather?.isDay === false ? Moon : Sun;
  }
});

/** Kept in this browser, like the city. */
const mode = useStorage<'measured' | 'feels-like'>('vusa-season-temperature', 'measured');
const hasFeelsLike = computed(() => typeof props.weather?.feelsLike === 'number');
const feelsLikeShown = computed(() => hasFeelsLike.value && mode.value === 'feels-like');
const degrees = computed(
  () => (feelsLikeShown.value ? props.weather?.feelsLike : props.weather?.temperature) ?? 0,
);

// A true minus sign reads better than a hyphen at this size.
const temperature = computed(() => String(Math.round(degrees.value)).replace('-', '−'));
</script>
