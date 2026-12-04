<template>
  <figure class="flex min-w-0 flex-col gap-3" data-slot="overview-chart" :aria-describedby="captionId">
    <figcaption v-if="placement === 'top'" :id="captionId" class="text-sm text-muted-foreground" data-testid="chart-summary">
      <slot name="caption">
        {{ summary }}
      </slot>
    </figcaption>
    <slot />
    <figcaption v-if="placement === 'bottom'" :id="captionId" class="text-sm text-muted-foreground" data-testid="chart-summary">
      <slot name="caption">
        {{ summary }}
      </slot>
    </figcaption>
  </figure>
</template>

<script setup lang="ts">
import { useId } from 'vue';

withDefaults(defineProps<{
  /** Required: a chart is never the only carrier of its message (O17). */
  summary: string;
  placement?: 'bottom' | 'top';
}>(), {
  placement: 'bottom',
});

const captionId = useId();
</script>
