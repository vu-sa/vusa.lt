<template>
  <!-- In season only: the decorations and the winter sky can be switched off here as well as in the account menu. -->
  <template v-if="season">
    <FormFieldWrapper id="seasonal-decorations" :label="$t('season.decorations')" :hint="$t('season.decorations_description')">
      <Switch id="seasonal-decorations" :model-value="seasonalDecorations" @update:model-value="setSeasonalDecorations" />
    </FormFieldWrapper>
    <FormFieldWrapper id="seasonal-weather" :label="$t('season.weather')" :hint="$t('season.weather_description')">
      <Switch id="seasonal-weather" :model-value="seasonalWeather" @update:model-value="setSeasonalWeather" />
    </FormFieldWrapper>
  </template>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { Switch } from '@/Components/ui/switch';
import { useUIPreferences } from '@/Composables/useUIPreferences';

import { useSeason } from './useSeason';

const { season } = useSeason();
const { seasonalDecorations, setSeasonalDecorations, seasonalWeather, setSeasonalWeather } = useUIPreferences();
</script>
