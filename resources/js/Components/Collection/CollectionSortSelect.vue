<template>
  <label
    v-if="options.length > 1"
    :class="[
      controlVariants({ size: 'sm', voice: 'sentence' }),
      'relative min-w-0 pr-9 focus-within:border-brand',
    ]"
    data-slot="collection-sort-select"
  >
    <span class="text-muted-foreground">{{ $t('common.sort') }}</span>
    <span class="hidden max-w-44 truncate sm:inline">{{ selectedLabel }}</span>
    <ChevronDown
      class="pointer-events-none absolute right-3 size-4 text-muted-foreground"
      aria-hidden="true"
    />
    <select
      :value="modelValue"
      :aria-label="$t('common.sort')"
      class="absolute inset-0 z-10 size-full cursor-pointer opacity-0"
      @change="emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
    >
      <option v-for="option in options" :key="option.value" :value="option.value">
        {{ option.label }}
      </option>
    </select>
  </label>
</template>

<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { controlVariants } from '@/Components/ui/control';
import type { CollectionSortOption } from '@/Composables/useCollectionSource';

const props = defineProps<{
  modelValue: string;
  options: CollectionSortOption[];
}>();

const emit = defineEmits<{
  'update:modelValue': [value: string];
}>();

const selectedLabel = computed(
  () =>
    props.options.find((option) => option.value === props.modelValue)?.label ?? props.modelValue,
);
</script>
