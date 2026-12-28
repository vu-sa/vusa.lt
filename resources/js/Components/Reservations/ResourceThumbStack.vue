<template>
  <span class="flex" data-slot="resource-thumb-stack" aria-hidden="true">
    <ResourceThumb
      v-for="(url, index) in shown.length > 0 ? shown : [null]"
      :key="index"
      :url
      :data-photo="index"
      :class="['bg-background ring-2 ring-background', index > 0 && '-ml-4 max-sm:hidden']"
    />
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import ResourceThumb from './ResourceThumb.vue';

/** The first photos of a reservation's items; one icon when none of them has a photo. */
const props = withDefaults(
  defineProps<{
    photos: string[];
    max?: number;
  }>(),
  { max: 3 },
);

const shown = computed(() => props.photos.slice(0, props.max));
</script>
