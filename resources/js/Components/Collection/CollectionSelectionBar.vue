<template>
  <div
    class="fixed inset-x-4 bottom-4 z-40 flex flex-wrap items-center justify-between gap-3 rounded-md border border-border bg-popover p-3 text-popover-foreground shadow-(--overlay-shadow) sm:right-6 sm:left-auto"
    role="region"
    :aria-label="countLabel"
    data-slot="collection-selection-bar"
  >
    <span class="text-sm font-semibold">
      {{ countLabel }}: <span class="tabular-nums">{{ count }}</span>
    </span>

    <div class="flex min-w-0 flex-wrap items-center gap-2">
      <slot />
      <Button
        variant="ghost"
        size="icon"
        :aria-label="$t('Atšaukti žymėjimą')"
        @click="emit('clear')"
      >
        <X class="size-4" />
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { X } from '@lucide/vue';

import { Button } from '@/Components/ui/button';

const props = defineProps<{
  count: number;
  countLabel: string;
}>();

const emit = defineEmits<{
  clear: [];
}>();
</script>
