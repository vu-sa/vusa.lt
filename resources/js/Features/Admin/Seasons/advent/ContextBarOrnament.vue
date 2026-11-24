<template>
  <!-- One small ornament under the phone context bar; it stays inside the page's 16px top padding. -->
  <div class="pointer-events-none relative h-3.5 w-10" data-slot="context-bar-ornament">
    <svg viewBox="0 0 40 14" class="season-enter-drop absolute inset-0 h-full w-full overflow-visible" aria-hidden="true">
      <DecorOrnament :x="20" :y="0" :thread="0" :scale="0.24" egg :sparkle="sparkling" />
    </svg>
    <SnowEggButton class="absolute inset-0 pointer-coarse:inset-auto pointer-coarse:top-0 pointer-coarse:left-1/2 pointer-coarse:size-11 pointer-coarse:-translate-x-1/2" @sparkle="sparkle" />
  </div>
</template>

<script setup lang="ts">
import DecorOrnament from './DecorOrnament.vue';
import SnowEggButton from './SnowEggButton.vue';
import { useSparkle } from './useSparkle';

const { sparkling, sparkle } = useSparkle();
</script>
