<template>
  <span
    :class="[
      'flex shrink-0 items-center justify-center overflow-hidden rounded-md border border-border',
      url ? 'bg-muted' : 'bg-(--inset)',
      SIZES[size],
    ]"
    data-slot="resource-thumb"
  >
    <img v-if="url" :src="url" alt="" loading="lazy" class="size-full object-cover" />
    <component
      :is="ResourceIcon"
      v-else
      class="size-2/5 text-muted-foreground"
      aria-hidden="true"
    />
  </span>
</template>

<script setup lang="ts">
import { ResourceIcon } from '@/Components/icons';

/** A resource's photo, or its icon. Decorative: the name always stands beside it. */
withDefaults(
  defineProps<{
    url?: string | null;
    size?: 'sm' | 'md';
  }>(),
  {
    url: null,
    size: 'md',
  },
);

const SIZES = { sm: 'size-9', md: 'size-10' };
</script>
