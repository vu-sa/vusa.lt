<template>
  <div
    data-slot="record-skeleton"
    :class="cn('space-y-6', props.class)"
  >
    <!-- Title band skeleton -->
    <div class="space-y-3 pb-6 border-b border-border">
      <!-- Eyebrow -->
      <Skeleton class="h-3 w-28" />

      <div class="flex items-center gap-3">
        <Skeleton class="size-10 shrink-0" />
        <Skeleton class="h-7 w-64 sm:w-80" />
      </div>

      <!-- Status, then the action bar -->
      <Skeleton class="h-6 w-24" />
      <div class="flex items-center gap-2">
        <Skeleton class="h-11 w-32" />
        <Skeleton class="size-11" />
      </div>
    </div>

    <div class="max-md:u-panel md:flex md:flex-wrap md:gap-2.5" data-slot="record-skeleton-facts">
      <div v-for="i in 4" :key="i" class="space-y-2 px-3.5 py-2.5 md:flex-1 md:basis-44 md:u-panel">
        <Skeleton class="h-2.5 w-14" />
        <Skeleton class="h-4 w-24" />
      </div>
    </div>

    <!-- Main record section card -->
    <div class="u-panel p-5 space-y-4">
      <Skeleton class="h-5 w-36" />
      <div class="space-y-2">
        <Skeleton class="h-4 w-full" />
        <Skeleton class="h-4 w-5/6" />
        <Skeleton class="h-4 w-3/4" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { Skeleton } from '@/Components/ui/skeleton';
import { cn } from '@/Utils/Shadcn/utils';

interface Props {
  class?: HTMLAttributes['class'];
}

const props = defineProps<Props>();
</script>
