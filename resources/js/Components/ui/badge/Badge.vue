<template>
  <span :class="cn(badgeVariants({ variant, voice }), props.class)">
    <slot />
  </span>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

import { badgeVariants, type BadgeVariants } from './variants';

const props = defineProps<{
  variant?: BadgeVariants['variant'];
  voice?: BadgeVariants['voice'];
  class?: HTMLAttributes['class'];
}>();
</script>
