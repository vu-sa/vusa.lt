<template>
  <li class="flex items-center gap-4 py-4 sm:gap-6 sm:py-5">
    <Skeleton class="h-14 w-16 shrink-0" />
    <div class="min-w-0 flex-1 space-y-2">
      <Skeleton class="h-4 w-64 max-w-full" />
      <Skeleton class="h-3 w-40 max-w-full" />
    </div>
  </li>
</template>

<script setup lang="ts">
import { Skeleton } from '@/Components/ui/skeleton';
</script>
