<template>
  <FacetPopover
    :label
    :options
    :selected
    :field
    :searchable
    :search-placeholder
    :trigger-class
    clearable
    select-all
    @toggle="emit('toggle', $event)"
    @clear="emit('clear')"
    @select-all="selectAll"
  />
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import type { FacetListOption } from '@/Components/Shared/FacetOptionList.vue';
import FacetPopover from '@/Components/Shared/FacetPopover.vue';

export type FilterOption = FacetListOption;

const props = withDefaults(
  defineProps<{
    field?: string;
    label: string;
    options: FilterOption[];
    selected: string[];
    searchable?: boolean;
    searchPlaceholder?: string;
    triggerClass?: HTMLAttributes['class'];
  }>(),
  {
    field: undefined,
    searchPlaceholder: '',
    triggerClass: undefined,
  },
);

const emit = defineEmits<{
  (e: 'toggle', value: string): void;
  (e: 'clear'): void;
}>();

/** Public listings debounce their search or watch the selection, so a toggle per missing value still searches once. */
function selectAll(values: string[]): void {
  values
    .filter((value) => !props.selected.includes(value))
    .forEach((value) => emit('toggle', value));
}
</script>
