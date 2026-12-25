<template>
  <ul class="flex flex-wrap gap-x-5 gap-y-2 text-xs text-muted-foreground">
    <li v-for="item in items" :key="item.label" class="flex items-center gap-1.5">
      <svg width="14" height="14" viewBox="-7 -7 14 14" aria-hidden="true"><StateMark :state="item.state" :square :flag="item.flag" /></svg>
      {{ item.label }}
    </li>
  </ul>
</template>

<script setup lang="ts">
import type { MarkState } from './plotTones';
import StateMark from './StateMark.vue';

defineProps<{ items: Array<{ state: MarkState; label: string; flag?: boolean }>; square?: boolean }>();
</script>
