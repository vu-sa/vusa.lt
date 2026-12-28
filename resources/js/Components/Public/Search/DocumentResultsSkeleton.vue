<template>
  <li :class="['flex items-start gap-3', viewMode === 'list' ? 'py-4 sm:gap-4 sm:py-5' : 'py-2.5']">
    <Skeleton :class="viewMode === 'list' ? 'size-5' : 'size-4'" />
    <div class="flex-1 space-y-2">
      <Skeleton class="h-4 w-3/4" />
      <Skeleton class="h-3 w-56 max-w-full" />
    </div>
  </li>
</template>

<script setup lang="ts">
import { Skeleton } from '@/Components/ui/skeleton';

withDefaults(
  defineProps<{
    viewMode?: 'list' | 'compact';
  }>(),
  {
    viewMode: 'list',
  },
);
</script>
