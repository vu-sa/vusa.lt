<template>
  <div
    data-slot="skeleton"
    :class="
      cn(
        'animate-pulse rounded-md bg-primary/10 [backdrop-filter:var(--surface-blur)]',
        props.class,
      )
    "
  />
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

interface SkeletonProps {
  class?: HTMLAttributes['class'];
}

const props = defineProps<SkeletonProps>();
</script>
