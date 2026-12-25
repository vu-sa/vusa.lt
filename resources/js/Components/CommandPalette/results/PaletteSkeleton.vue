<template>
  <div data-slot="palette-skeleton" class="p-1 px-2 pt-2" aria-hidden="true">
    <Skeleton class="mx-2 my-1.5 h-3 w-24" />
    <div v-for="row in rows" :key="row" class="flex items-center gap-3 px-3 py-2">
      <Skeleton class="size-10 shrink-0" />
      <Skeleton class="h-4 w-1/2" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { Skeleton } from '@/Components/ui/skeleton';

withDefaults(defineProps<{ rows?: number }>(), { rows: 6 });
</script>
