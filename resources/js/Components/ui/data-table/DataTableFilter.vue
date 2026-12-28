<template>
  <DropdownMenu>
    <DropdownMenuTrigger as-child>
      <Button
        variant="outline"
        size="sm"
        :class="{ 'border-primary': value.length > 0 }"
        data-filter-button
      >
        <slot />
        <span
          v-if="value.length > 0"
          class="ml-1.5 flex h-4 min-w-4 items-center justify-center border border-border bg-secondary px-1 text-2xs font-bold text-foreground tabular-nums"
        >
          {{ value.length }}
        </span>
        <ChevronDown class="ml-2 size-4" />
      </Button>
    </DropdownMenuTrigger>
    <DropdownMenuContent align="start" class="max-h-[350px] w-[200px] p-2">
      <div class="max-h-[300px] space-y-2 overflow-auto pb-12">
        <CheckboxGroupRoot v-model="selectedValues" class="flex flex-col gap-2.5">
          <div v-for="option in options" :key="option.value" class="flex items-center gap-2">
            <Checkbox :id="`filter-${option.value}`" :value="option.value" />
            <Label :for="`filter-${option.value}`">{{ option.label }}</Label>
          </div>
        </CheckboxGroupRoot>
        <div
          class="absolute right-0 bottom-0 left-0 flex justify-between border-t border-border bg-background p-2"
        >
          <Button
            variant="ghost"
            size="sm"
            :disabled="selectedValues.length === 0"
            @click="clearSelection"
          >
            {{ $t('common.clear') }}
          </Button>
          <Button
            variant="default"
            size="sm"
            :disabled="!hasChanges"
            @click="emit('update:value', [...selectedValues])"
          >
            {{ $t('tables.apply') }}
          </Button>
        </div>
      </div>
    </DropdownMenuContent>
  </DropdownMenu>
</template>

<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { CheckboxGroupRoot } from 'reka-ui';
import { ref, computed, watch } from 'vue';

import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { Label } from '@/Components/ui/label';

export type FilterValue = string | number;

export interface FilterOption {
  label: string;
  value: FilterValue;
}

const props = defineProps<{
  value: FilterValue[];
  options: FilterOption[];
}>();

const emit = defineEmits<{
  'update:value': [value: FilterValue[]];
}>();

/** The ticks in the open menu; they reach the table on "Taikyti". */
const selectedValues = ref<FilterValue[]>([...props.value]);

watch(
  () => props.value,
  (value) => {
    selectedValues.value = [...value];
  },
  { deep: true },
);

const hasChanges = computed(
  () =>
    selectedValues.value.length !== props.value.length ||
    selectedValues.value.some((value) => !props.value.includes(value)),
);

function clearSelection(): void {
  selectedValues.value = [];
  emit('update:value', []);
}
</script>
