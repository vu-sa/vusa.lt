<template>
  <!-- The easter egg: touch the ornament and it snows, for you alone. -->
  <button
    type="button"
    :class="[
      'pointer-events-auto cursor-pointer bg-transparent',
      'focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring',
    ]"
    :aria-label="$t('season.snow_easter_egg')"
    data-slot="snow-egg"
    @click.stop.prevent="shake"
  />
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { useSeason } from '../useSeason';
import { useSeasonSnow } from '../useSeasonSnow';

const emit = defineEmits<{ sparkle: [] }>();

const { reducedMotion } = useSeason();
const snow = useSeasonSnow();

const shake = () => {
  if (reducedMotion.value) {
    emit('sparkle');
    return;
  }
  snow.start();
};
</script>
