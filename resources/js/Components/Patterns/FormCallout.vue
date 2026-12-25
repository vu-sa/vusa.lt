<template>
  <div
    class="flex items-start gap-2 border border-border u-inset p-3 text-xs leading-relaxed text-muted-foreground"
    data-slot="form-callout"
  >
    <Info class="mt-0.5 size-4 shrink-0 text-brand" aria-hidden="true" />
    <span><slot /></span>
  </div>
</template>

<script setup lang="ts">
import { Info } from '@lucide/vue';

/** What the current choices in a form panel mean, e.g. who will see the record. Problems use `Alert`. */
</script>
