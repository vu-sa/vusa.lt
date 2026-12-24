<template>
  <span class="flex" data-slot="resource-thumb-stack" aria-hidden="true">
    <ResourceThumb
      v-for="(url, index) in photos.length > 0 ? photos : [null]"
      :key="index"
      :url
      size="sm"
      :class="['bg-background ring-2 ring-background', index > 0 && '-ml-4 max-sm:hidden']"
    />
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import type { ReservationResource } from '@/Utils/ReservationStatus';

import ResourceThumb from './ResourceThumb.vue';

/** The first photos of a reservation's items; one icon when none of them has a photo. */
const props = withDefaults(defineProps<{
  resources: ReservationResource[];
  max?: number;
}>(), { max: 3 });

const photos = computed(() => props.resources.flatMap(resource => resource.image_url ?? []).slice(0, props.max));
</script>
