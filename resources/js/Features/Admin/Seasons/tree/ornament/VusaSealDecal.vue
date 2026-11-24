<template>
  <!-- Painted on the glass, a touch narrower than the drawing as if it followed the curve. -->
  <svg
    :x="-width / 2"
    :y="cy - size / 2"
    :width
    :height="size"
    :viewBox="VUSA_SEAL.viewBox"
    preserveAspectRatio="none"
    aria-hidden="true"
    data-slot="vusa-seal"
  >
    <path
      v-for="(path, i) in VUSA_SEAL.paths"
      :key="i"
      :d="path.d"
      :transform="path.transform"
      :fill="color"
      :fill-rule="path.rule"
    />
  </svg>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { VUSA_SEAL } from './vusaSeal';

const props = defineProps<{
  /** Centre of the bauble. */
  cy: number;
  /** Height of the logo. */
  size: number;
  color: string;
}>();

/** The logo is 2990 × 3852; 0.72 instead of its 0.78 is the curve of the glass. */
const width = computed(() => props.size * 0.72);
</script>
