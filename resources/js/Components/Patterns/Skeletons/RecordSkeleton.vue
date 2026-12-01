<template>
  <div
    data-slot="record-skeleton"
    :class="cn('motion-safe:animate-pulse space-y-6', props.class)"
  >
    <!-- Title band skeleton -->
    <div class="space-y-3 pb-6 border-b border-border">
      <!-- Eyebrow -->
      <div class="h-3 w-28 bg-secondary/80" />

      <!-- Title + primary action row -->
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
          <div class="size-10 shrink-0 rounded-md border border-border bg-secondary" />
          <div class="h-7 w-64 bg-secondary sm:w-80" />
        </div>

        <div class="flex items-center gap-2">
          <div class="h-6 w-24 rounded-md border border-border bg-secondary/70" />
          <div class="h-9 w-28 bg-secondary/90" />
        </div>
      </div>
    </div>

    <!-- Key facts strip: left status cards, right context cards -->
    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between lg:gap-6" data-slot="record-skeleton-facts">
      <div class="flex flex-wrap items-start gap-2.5">
        <div
          v-for="i in 2"
          :key="`status-${i}`"
          class="space-y-2 rounded-lg border border-border/80 bg-card/60 px-3.5 py-2.5 backdrop-blur-sm"
        >
          <div class="h-2.5 w-14 bg-secondary/60" />
          <div class="h-4 w-28 bg-secondary" />
        </div>
      </div>
      <div class="flex flex-wrap items-start gap-2.5 lg:justify-end">
        <div
          v-for="i in 3"
          :key="`meta-${i}`"
          class="space-y-2 rounded-lg border border-border/80 bg-card/60 px-3.5 py-2.5 backdrop-blur-sm"
        >
          <div class="h-2.5 w-14 bg-secondary/60" />
          <div class="h-4 w-20 bg-secondary" />
        </div>
      </div>
    </div>

    <!-- Main record section card -->
    <div class="rounded-md border border-border bg-card p-5 space-y-4">
      <div class="h-5 w-36 bg-secondary" />
      <div class="space-y-2">
        <div class="h-4 w-full bg-secondary/70" />
        <div class="h-4 w-5/6 bg-secondary/70" />
        <div class="h-4 w-3/4 bg-secondary/70" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

interface Props {
  class?: HTMLAttributes['class'];
}

const props = defineProps<Props>();
</script>
