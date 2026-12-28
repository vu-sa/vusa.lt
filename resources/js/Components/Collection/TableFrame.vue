<template>
  <div
    class="relative max-w-full min-w-0 rounded-lg border border-border"
    :class="{ 'overflow-hidden': !pageSticky }"
  >
    <!-- A layer behind the table, not a filter on it: nested in one, the pinned column's own blur lets sharp text through. -->
    <div
      :class="['pointer-events-none absolute inset-0 rounded-[inherit]', PANEL_GROUND_CLASS]"
      aria-hidden="true"
      data-slot="table-ground"
    />
    <div
      ref="scroller"
      class="relative"
      :class="{ 'overflow-x-auto': !pageSticky }"
      v-bind="$attrs"
    >
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
import { useTemplateRef } from 'vue';

import { PANEL_GROUND_CLASS } from '@/Components/Patterns/panel';

defineOptions({ inheritAttrs: false });

defineProps<{ pageSticky?: boolean }>();

defineExpose({ scroller: useTemplateRef<HTMLElement>('scroller') });
</script>
