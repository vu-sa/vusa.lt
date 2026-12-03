<template>
  <div class="flex flex-col gap-8" aria-busy="true" data-slot="statistics-skeleton">
    <OverviewNumbersSkeleton :count="4" />
    <div class="flex flex-col gap-2">
      <Skeleton class="h-5 w-48" />
      <div v-for="row in 6" :key="row" class="flex items-center gap-4 border-b border-border py-2">
        <Skeleton class="h-4 w-16" />
        <Skeleton v-for="cell in 7" :key="cell" class="ml-auto h-4 w-8" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Skeleton } from '@/Components/ui/skeleton';

import OverviewNumbersSkeleton from '../OverviewNumbersSkeleton.vue';
</script>
