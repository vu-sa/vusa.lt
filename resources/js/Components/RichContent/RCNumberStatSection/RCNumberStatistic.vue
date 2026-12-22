<template>
  <div class="flex flex-col items-center">
    <div class="text-6xl font-bold mb-1 text-brand">
      <NumberCounter :end-number :show-plus />
    </div>
    <div class="w-32 @xl/rc-block:w-40 @min-[44rem]/rc-block:w-48 @min-[52rem]/rc-block:w-60 text-center">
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
