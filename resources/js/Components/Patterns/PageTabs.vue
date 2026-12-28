<template>
  <!-- The band sticks for as long as this wrapper lasts, so the open tab lives inside it. -->
  <div
    class="min-w-0"
    :style="{ '--page-band-height': `calc(${Math.round(strip?.height ?? 0)}px + 0.5rem)` }"
    data-slot="page-tabs"
  >
    <div ref="anchor" aria-hidden="true" />
    <TabStrip
      ref="strip"
      :model-value
      :tabs="stripTabs"
      :label
      :anchor
      @update:model-value="emit('update:modelValue', $event)"
    >
      <template v-if="$slots.filters" #filters>
        <slot name="filters" />
      </template>
    </TabStrip>

    <div
      :id="`${id}-panel`"
      role="tabpanel"
      :aria-labelledby="`${id}-tab-${modelValue}`"
      class="pt-6 lg:pt-8"
    >
      <h2 class="sr-only">
        {{ tabs.find((tab) => tab.value === modelValue)?.label }}
      </h2>
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts" generic="Tab extends string">
import { computed, ref, useId, type Component } from 'vue';

import TabStrip from './TabStrip.vue';

const props = defineProps<{
  modelValue: Tab;
  tabs: Array<{ value: Tab; label: string; icon?: Component }>;
  /** Names the tabs for assistive tech. */
  label: string;
}>();

const emit = defineEmits<{ 'update:modelValue': [value: Tab] }>();

defineSlots<{
  /** Beside the tabs, or under them when they don't fit: what applies to all of them. */
  filters?: () => unknown;
  default: () => unknown;
}>();

const id = useId();
const anchor = ref<HTMLElement | null>(null);
const strip = ref<{ height: number } | null>(null);
const stripTabs = computed(() =>
  props.tabs.map((tab) => ({
    ...tab,
    id: `${id}-tab-${tab.value}`,
    panelId: `${id}-panel`,
  })),
);
</script>
