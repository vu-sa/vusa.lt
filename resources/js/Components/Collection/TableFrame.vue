<template>
  <div class="relative min-w-0 max-w-full overflow-hidden rounded-lg border border-border">
    <!-- A layer behind the table, not a filter on it: nested in one, the pinned column's own blur lets sharp text through. -->
    <div :class="['pointer-events-none absolute inset-0', PANEL_GROUND_CLASS]" aria-hidden="true" data-slot="table-ground" />
    <div ref="scroller" class="relative overflow-x-auto" v-bind="$attrs">
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
import { useTemplateRef } from 'vue';

import { PANEL_GROUND_CLASS } from '@/Components/Patterns/panel';

defineOptions({ inheritAttrs: false });

defineExpose({ scroller: useTemplateRef<HTMLElement>('scroller') });
</script>
