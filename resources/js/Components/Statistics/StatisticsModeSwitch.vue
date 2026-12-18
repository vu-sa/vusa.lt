<template>
  <!-- Joined segments read as one choice of how to draw the chart; separate chips looked like filters. -->
  <div
    role="radiogroup"
    :aria-label="label"
    class="inline-flex h-9 max-w-full shrink-0 overflow-x-auto rounded-md border border-border bg-background p-0.5 [scrollbar-width:none] pointer-coarse:h-11"
    data-slot="statistics-mode-switch"
  >
    <button
      v-for="option in options"
      :key="option.id"
      type="button"
      role="radio"
      :aria-checked="option.active"
      :data-filter-id="option.id"
      :data-testid="testIdPrefix ? `${testIdPrefix}-${option.id}` : undefined"
      :class="cn(segmentVariants({ active: option.active }), 'shrink-0 whitespace-nowrap font-medium normal-case tracking-normal')"
      @click="option.active || emit('toggle', option.id)"
    >
      {{ option.label }}
    </button>
  </div>
</template>

<script setup lang="ts">
import { segmentVariants } from '@/Components/ui/control';
import { cn } from '@/Utils/Shadcn/utils';

defineProps<{
  options: { id: string; label: string; active: boolean }[];
  /** Names the choice for screen readers, e.g. the chart's title. */
  label: string;
  testIdPrefix?: string;
}>();

const emit = defineEmits<{
  toggle: [id: string];
}>();
</script>
