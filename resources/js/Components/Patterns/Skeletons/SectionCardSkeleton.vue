<template>
  <div
    data-slot="section-card-skeleton"
    :class="cn('u-panel p-4 sm:p-5 space-y-4', props.class)"
  >
    <!-- Card Header -->
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-2">
        <Skeleton class="size-4" />
        <Skeleton class="h-5 w-32" />
        <Skeleton class="size-5" />
      </div>
      <Skeleton class="h-4 w-16" />
    </div>

    <!-- Card Items -->
    <div class="divide-y divide-border border-t border-border">
      <div
        v-for="n in items"
        :key="n"
        class="flex items-center justify-between py-3"
      >
        <div class="space-y-1.5 flex-1 pr-4">
          <Skeleton
            class="h-4"
            :style="{ width: `${40 + ((n * 17) % 35)}%` }"
          />
          <Skeleton
            class="h-3"
            :style="{ width: `${20 + ((n * 13) % 25)}%` }"
          />
        </div>
        <Skeleton class="h-4 w-12 shrink-0" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { Skeleton } from '@/Components/ui/skeleton';
import { cn } from '@/Utils/Shadcn/utils';

interface Props {
  items?: number;
  class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
  items: 3,
  class: undefined,
});
</script>
