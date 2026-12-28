<template>
  <div class="flex flex-col items-center">
    <div class="mb-1 text-6xl font-bold text-brand">
      <NumberCounter :end-number :show-plus />
    </div>
    <div
      class="w-32 text-center @xl/rc-block:w-40 @min-[44rem]/rc-block:w-48 @min-[52rem]/rc-block:w-60"
    >
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
import NumberCounter from './RCNumberCounter.vue';

defineProps<{
  endNumber: number;
  showPlus?: boolean;
}>();
</script>
