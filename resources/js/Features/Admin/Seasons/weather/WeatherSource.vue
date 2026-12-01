<template>
  <!-- meteo.lt requires its source to be named wherever its data is shown. -->
  <a
    href="https://api.meteo.lt/"
    target="_blank"
    rel="noopener noreferrer"
    :title="$t('season.tree.weather_source_full')"
    class="text-xs text-muted-foreground underline-offset-2 hover:text-foreground hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
    data-slot="weather-source"
  >
    {{ $t('season.tree.weather_source') }}
  </a>
</template>
