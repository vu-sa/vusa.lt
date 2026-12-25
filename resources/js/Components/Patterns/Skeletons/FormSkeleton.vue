<template>
  <div
    data-slot="form-skeleton"
    :class="cn('max-w-(--measure-form,40rem) space-y-6', props.class)"
  >
    <!-- Section Question & Intro -->
    <div class="space-y-2 border-b border-border pb-4">
      <Skeleton class="h-6 w-52" />
      <Skeleton class="h-4 w-80 max-w-full" />
    </div>

    <!-- Form Fields -->
    <div class="space-y-5">
      <div
        v-for="n in fields"
        :key="n"
        class="space-y-1.5"
      >
        <!-- Field label -->
        <Skeleton
          class="h-4"
          :style="{ width: `${80 + ((n * 19) % 50)}px` }"
        />

        <!-- Input box -->
        <div class="h-10 w-full rounded-md border u-control-ground" />

        <!-- Hint -->
        <Skeleton
          class="h-3"
          :style="{ width: `${140 + ((n * 23) % 80)}px` }"
        />
      </div>
    </div>

    <!-- Sticky Save Bar skeleton -->
    <div class="flex items-center justify-between border-t border-border pt-4">
      <Skeleton class="h-4 w-32" />
      <Skeleton class="h-9 w-28" />
    </div>
  </div>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { Skeleton } from '@/Components/ui/skeleton';
import { cn } from '@/Utils/Shadcn/utils';

interface Props {
  fields?: number;
  class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
  fields: 4,
  class: undefined,
});
</script>
