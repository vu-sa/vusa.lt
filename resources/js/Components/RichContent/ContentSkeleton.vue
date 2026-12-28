<template>
  <div v-if="type === 'shadcn-accordion'">
    <div class="w-full bg-secondary/40 px-4 py-16">
      <div class="space-y-4">
        <div v-for="i in 3" :key="i" class="rounded-lg border border-border bg-card p-4">
          <Skeleton class="h-5 w-3/4" />
        </div>
      </div>
    </div>
  </div>
  <div v-else-if="type === 'image-grid'">
    <div class="w-full py-4">
      <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
        <Skeleton v-for="i in 6" :key="i" class="aspect-square rounded-md" />
      </div>
    </div>
  </div>
  <div v-else-if="type === 'hero'">
    <div
      class="flex min-h-[45rem] w-full animate-pulse items-end justify-center bg-secondary/40 pb-16"
    >
      <div class="flex max-w-2xl flex-col items-center gap-4 px-8">
        <Skeleton class="h-12 w-96 max-w-full" />
        <Skeleton class="h-6 w-64 max-w-full" />
        <Skeleton class="mt-4 h-12 w-40 rounded-full" />
      </div>
    </div>
  </div>
  <div v-else-if="type === 'news'">
    <div class="w-full py-4">
      <div class="grid grid-cols-1 gap-4 px-4 sm:gap-6 md:px-8 lg:grid-cols-[2fr_1fr]">
        <div class="space-y-4">
          <Skeleton class="aspect-video w-full rounded-md" />
          <Skeleton class="h-4 w-32" />
          <Skeleton class="h-8 w-3/4" />
          <Skeleton class="h-20 w-full" />
        </div>
        <div class="space-y-3">
          <Skeleton class="h-6 w-24" />
          <div v-for="i in 4" :key="i" class="flex items-center gap-3 py-2">
            <Skeleton class="h-12 w-16 flex-shrink-0 rounded-sm" />
            <div class="flex-1 space-y-2">
              <Skeleton class="h-3 w-full" />
              <Skeleton class="h-2 w-20" />
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div v-else-if="type === 'calendar'">
    <div class="w-full px-4 py-8 md:px-8">
      <Skeleton class="mb-6 h-8 w-48" />
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
        <div v-for="i in 6" :key="i" class="space-y-3 rounded-lg border border-border p-4">
          <Skeleton class="h-4 w-24" />
          <Skeleton class="h-6 w-full" />
          <Skeleton class="h-3 w-3/4" />
        </div>
      </div>
    </div>
  </div>
  <div v-else-if="type === 'institution-list'">
    <div class="w-full px-4 py-8 md:px-8">
      <Skeleton class="mb-6 h-8 w-48" />
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
        <div v-for="i in 3" :key="i" class="space-y-3 border border-border bg-card p-4">
          <Skeleton class="aspect-[16/10] w-full" />
          <Skeleton class="h-6 w-3/4" />
          <Skeleton class="h-4 w-full" />
        </div>
      </div>
    </div>
  </div>
  <div v-else-if="type === 'number-stat-section'">
    <div class="w-full px-4 py-12 md:px-8">
      <div class="grid grid-cols-2 gap-8 md:grid-cols-4">
        <div v-for="i in 4" :key="i" class="flex flex-col items-center gap-2">
          <Skeleton class="h-16 w-24" />
          <Skeleton class="h-4 w-32" />
        </div>
      </div>
    </div>
  </div>
  <div v-else-if="type === 'carousel-slide-deck'">
    <div class="w-full px-4 py-12">
      <div
        class="grid items-center gap-8 rounded-2xl border border-border bg-card p-8 md:gap-12 md:p-12 lg:grid-cols-2"
      >
        <div class="space-y-4 md:space-y-6">
          <Skeleton class="h-6 w-32" />
          <Skeleton class="h-8 w-3/4" />
          <Skeleton class="h-20 w-full" />
        </div>
        <Skeleton class="h-64 md:h-80" />
      </div>
    </div>
  </div>
  <div v-else-if="type === 'hero-carousel'">
    <div class="w-full px-4 pt-4 pb-4 sm:px-6 sm:pt-6 sm:pb-5 lg:px-8">
      <div
        class="relative min-h-[22rem] animate-pulse overflow-hidden rounded-2xl bg-secondary/40 md:rounded-3xl"
      >
        <div class="absolute inset-0 flex items-end p-8">
          <div class="max-w-xl space-y-3">
            <Skeleton class="h-4 w-24" />
            <Skeleton class="h-10 w-3/4" />
            <Skeleton class="h-5 w-1/2" />
            <Skeleton class="h-11 w-36 rounded-full" />
          </div>
        </div>
      </div>
    </div>
  </div>
  <div v-else-if="type === 'card-stack'">
    <div class="w-full bg-secondary/40 px-4 py-16">
      <div class="mx-auto max-w-lg">
        <Skeleton class="h-80 w-full rounded-xl border border-border" />
        <div class="mt-8 flex justify-center space-x-2">
          <Skeleton v-for="i in 3" :key="i" class="h-3 w-3 rounded-full" />
        </div>
      </div>
    </div>
  </div>
  <div v-else-if="type === 'photo-gallery'">
    <div class="w-full px-4 py-12">
      <div class="grid grid-cols-2 gap-2 md:grid-cols-4 md:gap-4">
        <Skeleton v-for="i in 8" :key="i" class="h-52 rounded-lg" />
      </div>
    </div>
  </div>
  <div v-else-if="type === 'link-list'">
    <div class="w-full px-4 py-16">
      <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <Skeleton v-for="i in 3" :key="i" class="h-64 rounded-2xl" />
      </div>
    </div>
  </div>
  <div v-else-if="type === 'event-list'">
    <div class="w-full px-4 py-16">
      <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <Skeleton v-for="i in 3" :key="i" class="h-64 rounded-2xl" />
      </div>
    </div>
  </div>
  <div v-else-if="type === 'section'">
    <div class="flex w-full flex-col items-center gap-3 px-4 py-16">
      <Skeleton class="h-7 w-64 max-w-full" />
      <Skeleton class="h-4 w-40" />
    </div>
  </div>
  <div v-else-if="type === 'process-steps'">
    <div class="grid w-full gap-8 py-16 sm:grid-cols-3">
      <div v-for="i in 3" :key="i" class="space-y-3">
        <Skeleton class="h-8 w-12" />
        <Skeleton class="h-5 w-32" />
        <Skeleton class="h-12 w-full" />
      </div>
    </div>
  </div>
  <div v-else-if="type === 'person-quote'">
    <div class="flex w-full flex-col items-center gap-4 px-4 py-12">
      <Skeleton class="h-6 w-2/3" />
      <Skeleton class="h-6 w-1/2" />
      <Skeleton class="h-10 w-10 rounded-full" />
    </div>
  </div>
  <div v-else-if="type === 'timetable'">
    <div class="w-full">
      <Skeleton class="mb-4 h-6 w-32" />
      <div class="divide-y divide-border border-y border-border">
        <div v-for="i in 3" :key="i" class="flex items-center gap-6 py-4">
          <Skeleton class="h-6 w-16" />
          <Skeleton class="h-6 flex-1" />
        </div>
      </div>
    </div>
  </div>
  <div v-else>
    <div class="w-full space-y-4 py-4">
      <Skeleton class="h-6 w-3/4" />
      <Skeleton class="h-4 w-full" />
      <Skeleton class="h-4 w-5/6" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { Skeleton } from '@/Components/ui/skeleton';

defineProps<{ type: string }>();
</script>
