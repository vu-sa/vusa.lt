<template>
  <div class="flex flex-col gap-10" aria-busy="true" data-slot="statistics-skeleton">
    <OverviewNumbersSkeleton :count="4" />
    <div class="flex flex-col gap-2">
      <Skeleton class="h-5 w-48" />
      <div v-for="row in 6" :key="row" class="flex items-center gap-3 border-b border-border py-2">
        <Skeleton class="h-4 w-16" />
        <Skeleton v-for="cell in 8" :key="cell" class="size-7" />
        <Skeleton class="ml-auto h-4 w-12" />
      </div>
    </div>
    <div class="grid gap-8 lg:grid-cols-2 lg:gap-10">
      <div v-for="panel in 2" :key="panel" class="flex flex-col gap-2">
        <Skeleton class="h-5 w-40" />
        <div v-for="bar in 5" :key="bar" class="flex items-center gap-4 border-b border-border py-2">
          <Skeleton class="h-4 w-24" />
          <Skeleton class="h-5 flex-1" />
          <Skeleton class="h-4 w-10" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Skeleton } from '@/Components/ui/skeleton';

import OverviewNumbersSkeleton from '../OverviewNumbersSkeleton.vue';
</script>
