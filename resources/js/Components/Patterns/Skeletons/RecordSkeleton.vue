<template>
  <div
    data-slot="record-skeleton"
    :class="cn('motion-safe:animate-pulse space-y-6', props.class)"
  >
    <!-- Title band skeleton -->
    <div class="space-y-3 pb-6 border-b border-border">
      <!-- Eyebrow -->
      <div class="h-3 w-28 bg-secondary/80" />

      <div class="flex items-center gap-3">
        <div class="size-10 shrink-0 rounded-md border border-border bg-secondary" />
        <div class="h-7 w-64 bg-secondary sm:w-80" />
      </div>

      <!-- Status, then the action bar -->
      <div class="h-6 w-24 rounded-md border border-border bg-secondary/70" />
      <div class="flex items-center gap-2">
        <div class="h-11 w-32 rounded-md bg-secondary/90" />
        <div class="size-11 rounded-md border border-border bg-secondary/70" />
      </div>
    </div>

    <div class="rounded-lg border border-border/80 bg-card/60 md:flex md:flex-wrap md:gap-2.5 md:border-0 md:bg-transparent" data-slot="record-skeleton-facts">
      <div v-for="i in 4" :key="i" class="space-y-2 px-3.5 py-2.5 md:rounded-lg md:border md:border-border/80 md:bg-card/60">
        <div class="h-2.5 w-14 bg-secondary/60" />
        <div class="h-4 w-24 bg-secondary" />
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
