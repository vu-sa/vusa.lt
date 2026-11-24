<template>
  <!-- The season's one foothold in the shell: it marks <html> for the seasonal CSS and stands the winter sky behind the app. -->
  <SeasonalAnchor name="winter-sky" />
</template>

<script setup lang="ts">
import { watch } from 'vue';

import SeasonalAnchor from './SeasonalAnchor.vue';
import { useSeasonIntro } from './intro/useSeasonIntro';
import { useSeason } from './useSeason';

const { season, decorationsOn } = useSeason();
useSeasonIntro();

// The server sets these on first load; this keeps them right when the season or the switch changes.
watch([() => season.value?.key, decorationsOn], ([key, on]) => {
  if (typeof document === 'undefined') {
    return;
  }
  const root = document.documentElement;
  if (key && on) {
    root.setAttribute('data-season', key);
    root.setAttribute('data-season-loader', key);
  }
  else {
    root.removeAttribute('data-season');
    root.removeAttribute('data-season-loader');
  }
}, { immediate: true });
</script>
