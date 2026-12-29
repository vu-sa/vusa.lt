<template>
  <div class="absolute inset-0 overflow-hidden" data-slot="winter-scene">
    <ForestBackdrop
      :strength="preview ? 'full' : 'ambient'"
      :wind
      class="absolute inset-0 h-full w-full"
    />
    <SkyClouds
      :strength="preview ? 'full' : 'ambient'"
      :cover="cloudCover"
      :class="['absolute inset-x-0 w-full', preview ? 'top-0 h-full' : 'top-12 h-[55vh] md:top-20']"
    />
  </div>
</template>

<script setup lang="ts">
import ForestBackdrop from './ForestBackdrop.vue';
import SkyClouds from './SkyClouds.vue';
import type { SceneProps } from './types';

defineProps<SceneProps>();
</script>
