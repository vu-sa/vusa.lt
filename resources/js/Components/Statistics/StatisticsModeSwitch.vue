<template>
  <!-- Joined segments read as one choice of how to draw the chart. Neutral, since brand red beside a chart looked like one of its colours. -->
  <div
    role="radiogroup"
    :aria-label="label"
    class="inline-flex h-9 max-w-full shrink-0 [scrollbar-width:none] overflow-x-auto rounded-md border u-control-ground p-0.5 pointer-coarse:h-11"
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
      :class="
        cn(
          segmentVariants(),
          'shrink-0 font-medium tracking-normal whitespace-nowrap normal-case',
          option.active && 'bg-foreground/10 font-semibold text-foreground',
        )
      "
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
