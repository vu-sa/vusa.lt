<template>
  <div class="inline-flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-muted-foreground" data-slot="weather-note">
    <component :is="icon" class="size-3.5 shrink-0" aria-hidden="true" />
    <DropdownMenu>
      <DropdownMenuTrigger
        :class="[
          'relative inline-flex items-center gap-0.5 underline decoration-dotted underline-offset-2 hover:text-foreground',
          'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
          // A 44px touch target that reaches past the text instead of making the line itself taller.
          'pointer-coarse:after:absolute pointer-coarse:after:-inset-x-2 pointer-coarse:after:-inset-y-3.5',
        ]"
        :aria-label="$t('season.tree.weather_city')"
        data-slot="weather-city"
      >
        {{ $t(`season.tree.city_${city}`) }}
        <ChevronDown class="size-3" aria-hidden="true" />
      </DropdownMenuTrigger>
      <DropdownMenuContent align="start" class="rounded-none">
        <DropdownMenuRadioGroup :model-value="city" @update:model-value="value => emit('choose', value as SeasonCity)">
          <DropdownMenuRadioItem v-for="option in SEASON_CITIES" :key="option" :value="option" class="rounded-none">
            {{ $t(`season.tree.city_${option}`) }}
          </DropdownMenuRadioItem>
        </DropdownMenuRadioGroup>
      </DropdownMenuContent>
    </DropdownMenu>
    <template v-if="weather">
      <span class="whitespace-nowrap" :aria-label="$t('season.tree.weather_label')">· {{ temperature }}°</span>
      <!-- `stacked` (narrow corners): below md the sky and wind take their own line, without a leading dot. -->
      <span v-if="weather.condition || weather.wind >= 1" :class="stacked ? 'max-md:basis-full' : undefined">
        <template v-if="weather.condition">
          <span :class="stacked ? 'max-md:hidden' : undefined">&#32;· </span><span class="whitespace-nowrap">{{ $t(`season.tree.weather_${weather.condition}`) }}</span>
        </template>
        <template v-if="weather.wind >= 1">
          <span :class="stacked && !weather.condition ? 'max-md:hidden' : undefined">&#32;· </span><span class="whitespace-nowrap">{{ $t('season.tree.weather_wind', { speed: String(Math.round(weather.wind)) }) }}</span>
        </template>
      </span>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ChevronDown, Cloud, CloudFog, CloudRain, Moon, Snowflake, Sun } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';

import { SEASON_CITIES, type SeasonCity, type SeasonWeather } from './types';

const props = defineProps<{
  city: SeasonCity;
  weather: SeasonWeather | null;
  /** In a narrow corner: on small screens the details go under the city. */
  stacked?: boolean;
}>();

const emit = defineEmits<{
  choose: [city: SeasonCity];
}>();

const icon = computed(() => {
  switch (props.weather?.condition) {
    case 'snow': return Snowflake;
    case 'rain': return CloudRain;
    case 'fog': return CloudFog;
    case 'cloudy': return Cloud;
    default: return props.weather?.isDay === false ? Moon : Sun;
  }
});

// A true minus sign reads better than a hyphen at this size.
const temperature = computed(() => String(Math.round(props.weather?.temperature ?? 0)).replace('-', '−'));
</script>
