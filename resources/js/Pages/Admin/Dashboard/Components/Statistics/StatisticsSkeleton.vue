<template>
  <div class="flex flex-col gap-6" aria-busy="true" data-slot="statistics-skeleton">
    <OverviewNumbersSkeleton :count="4" />

    <div class="border border-border bg-card">
      <div class="border-b border-border px-5 py-3">
        <Skeleton class="h-4 w-48" />
      </div>
      <div class="flex flex-col gap-2 px-5 py-4">
        <Skeleton class="h-4 w-2/3" />
        <div v-for="row in 6" :key="row" class="flex items-center gap-3 border-b border-border py-1.5">
          <Skeleton class="h-3.5 w-14" />
          <Skeleton v-for="cell in 8" :key="cell" class="size-6" />
          <Skeleton class="ml-auto h-3.5 w-12" />
        </div>
      </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
      <div class="border border-border bg-card lg:col-span-7">
        <div class="border-b border-border px-5 py-3">
          <Skeleton class="h-4 w-44" />
        </div>
        <div class="flex flex-col gap-2 px-5 py-4">
          <div v-for="bar in 5" :key="bar" class="flex items-center gap-4 border-b border-border py-1.5">
            <Skeleton class="h-3.5 w-28" />
            <Skeleton class="h-4 flex-1" />
            <Skeleton class="h-3.5 w-8" />
          </div>
        </div>
      </div>

      <div class="border border-border bg-card lg:col-span-5">
        <div class="border-b border-border px-5 py-3">
          <Skeleton class="h-4 w-36" />
        </div>
        <div class="flex items-center gap-6 px-5 py-4">
          <Skeleton class="size-36 shrink-0" />
          <div class="flex flex-1 flex-col gap-3">
            <Skeleton v-for="item in 3" :key="item" class="h-4 w-full" />
          </div>
        </div>
      </div>
    </div>

    <div class="border border-border bg-card">
      <div class="border-b border-border px-5 py-3">
        <Skeleton class="h-4 w-56" />
      </div>
      <div class="flex items-end gap-3 px-5 py-6">
        <Skeleton v-for="col in 12" :key="col" class="flex-1" :style="{ height: `${48 + ((col * 29) % 96)}px` }" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Skeleton } from '@/Components/ui/skeleton';

import OverviewNumbersSkeleton from '../OverviewNumbersSkeleton.vue';
</script>
