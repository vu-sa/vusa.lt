<template>
  <div class="u-panel flex flex-col gap-4 p-4 sm:p-5">
    <div class="space-y-2">
      <Skeleton class="h-3 w-24" />
      <Skeleton class="h-5 w-3/4" />
    </div>
    <div class="flex items-center gap-3">
      <Skeleton class="size-9 shrink-0" />
      <div class="flex-1 space-y-1.5">
        <Skeleton class="h-3.5 w-32 max-w-full" />
        <Skeleton class="h-3 w-40 max-w-full" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Skeleton } from '@/Components/ui/skeleton';
</script>
