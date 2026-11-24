<template>
  <!-- Painted on the glass: a touch narrower than tall, as if it followed the curve. -->
  <svg
    :x="-size * 0.42"
    :y="cy - size / 2"
    :width="size * 0.84"
    :height="size"
    :viewBox="VUSA_SEAL.viewBox"
    preserveAspectRatio="none"
    aria-hidden="true"
    data-slot="vusa-seal"
  >
    <path v-for="(d, i) in VUSA_SEAL.paths" :key="i" :d :fill="color" fill-rule="evenodd" />
  </svg>
</template>

<script setup lang="ts">
import { VUSA_SEAL } from './vusaSeal';

defineProps<{
  /** Centre of the bauble. */
  cy: number;
  size: number;
  color: string;
}>();
</script>
