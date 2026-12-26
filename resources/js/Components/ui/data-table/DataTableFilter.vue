<template>
  <DropdownMenu @update:open="handleOpenChange">
    <DropdownMenuTrigger as-child>
      <Button variant="outline" size="sm" :class="{'border-primary': isActive}" data-filter-button>
        <slot />
        <!-- Add filter count badge -->
        <div
          v-if="isActive"
          class="ml-1.5 flex h-4 min-w-4 items-center justify-center border border-border bg-secondary px-1 text-2xs font-bold tabular-nums text-foreground"
        >
          {{ filterCount }}
        </div>
        <ChevronDown class="ml-2 size-4" />
      </Button>
    </DropdownMenuTrigger>
    <DropdownMenuContent align="start" :class="[searchable ? 'w-[240px]' : 'w-[200px]', 'p-2 max-h-[350px]']">
      <!-- Search input (pinned above the scrollable list) -->
      <Input
        v-if="searchable"
        v-model="searchTerm"
        :placeholder="$t('common.search_placeholder')"
        class="mb-2 h-8"
        @keydown="handleSearchKeydown"
      />

      <!-- Multi-select mode -->
      <div v-if="multiple" class="space-y-2 max-h-[300px] overflow-auto pb-12">
        <!-- Add padding-bottom to prevent overlap -->
        <p v-if="searchable && filteredOptions.length === 0" class="py-3 text-center text-sm text-muted-foreground">
          {{ $t('common.nothing_found') }}
        </p>
        <CheckboxGroupRoot
          v-model="selectedValues"
          class="flex flex-col gap-2.5"
        >
          <div v-for="option in filteredOptions" :key="option.value" class="flex items-center gap-2">
            <Checkbox
              :id="`filter-${option.value}`"
              :value="option.value"
            />
            <Label :for="`filter-${option.value}`">{{ option.label }}</Label>
          </div>
        </CheckboxGroupRoot>
        <!-- Clear and Apply buttons for multi-select -->
        <!-- Position absolutely at the bottom -->
        <div v-if="multiple" class="absolute bottom-0 left-0 right-0 flex justify-between p-2 border-t border-border bg-background">
          <Button
            variant="ghost"
            size="sm"
            :disabled="!hasSelection"
            @click="clearSelection"
          >
            {{ $t('common.clear') }}
          </Button>
          <Button
            variant="default"
            size="sm"
            :disabled="!hasChanges"
            @click="applyFilters"
          >
            {{ $t('tables.apply') }}
          </Button>
        </div>
      </div>

      <!-- Single-select mode -->
      <div v-else class="space-y-1">
        <p v-if="searchable && filteredOptions.length === 0" class="py-3 text-center text-sm text-muted-foreground">
          {{ $t('common.nothing_found') }}
        </p>
        <DropdownMenuItem
          v-for="option in filteredOptions"
          :key="option.value"
          :class="{ 'bg-accent text-accent-foreground': value === option.value }"
          @click="handleSingleSelect(option.value)"
        >
          {{ option.label }}
        </DropdownMenuItem>

        <DropdownMenuSeparator v-if="options.length > 0" class="my-1" />

        <DropdownMenuItem
          :disabled="!hasSelection"
          @click="clearSelection"
        >
          {{ $t('tables.clear_selection') }}
        </DropdownMenuItem>
      </div>
    </DropdownMenuContent>
  </DropdownMenu>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ChevronDown } from '@lucide/vue';
import { CheckboxGroupRoot } from 'reka-ui';

import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
  DropdownMenuSeparator,
} from '@/Components/ui/dropdown-menu';

export type FilterValue = string | number;

export interface FilterOption {
  label: string;
  value: FilterValue;
}

const props = defineProps<{
  value?: FilterValue | FilterValue[] | null;
  options: FilterOption[];
  multiple?: boolean;
  applyImmediately?: boolean;
  filterKey?: string; // Optional key to identify the filter
  searchable?: boolean;
}>();

const emit = defineEmits<{
  'update:value': [value: FilterValue | FilterValue[] | null];
  'apply': [value: FilterValue | FilterValue[], key?: string]; // Emit when filters are applied
  'clear': [key?: string]; // Emit when filters are cleared
}>();

// Keep a working copy of the selection for multi-select mode
const selectedValues = ref<FilterValue[]>(Array.isArray(props.value) ? [...props.value] : []);

// Search term for filtering options client-side (only when `searchable`)
const searchTerm = ref('');

const filteredOptions = computed(() => {
  if (!props.searchable || !searchTerm.value) {
    return props.options;
  }
  const term = searchTerm.value.toLowerCase();
  return props.options.filter(option => option.label.toLowerCase().includes(term));
});

/**
 * The dropdown menu hijacks keystrokes for typeahead navigation,
 * so they must not propagate from the search input. Escape (close)
 * and Tab (focus traversal) are left for the menu to handle.
 */
const handleSearchKeydown = (event: KeyboardEvent) => {
  if (event.key !== 'Escape' && event.key !== 'Tab') {
    event.stopPropagation();
  }
};

const handleOpenChange = (open: boolean) => {
  if (!open) {
    searchTerm.value = '';
  }
};

// Update the internal selection when the external value changes
watch(() => props.value, (newValue) => {
  if (props.multiple) {
    selectedValues.value = Array.isArray(newValue) ? [...newValue] : [];
  }
}, { deep: true });

// Check if there is any selection
const hasSelection = computed(() => {
  if (props.multiple) {
    return selectedValues.value.length > 0;
  }
  return props.value !== null && props.value !== undefined;
});

// Check if the current selection is different from the value prop
const hasChanges = computed(() => {
  if (props.multiple) {
    const applied = Array.isArray(props.value) ? props.value : [];
    if (selectedValues.value.length !== applied.length) return true;
    return selectedValues.value.some(v => !applied.includes(v));
  }
  return false;
});

// Check if the filter is active (has applied values)
const isActive = computed(() => {
  if (props.multiple) {
    return Array.isArray(props.value) && props.value.length > 0;
  }
  return props.value !== null && props.value !== undefined;
});

// Compute the count of active filters (based on applied values, not working values)
const filterCount = computed(() => {
  if (props.multiple) {
    return Array.isArray(props.value) ? props.value.length : 0;
  }
  return props.value !== null && props.value !== undefined ? 1 : 0;
});

// Handle single-select option click
const handleSingleSelect = (optionValue: FilterValue) => {
  // If already selected, toggle off (clear selection)
  if (props.value === optionValue) {
    clearSelection();
  }
  else {
    emit('update:value', optionValue);
    emit('apply', optionValue, props.filterKey);
  }
};

// Apply the current selection
const applyFilters = () => {
  emit('update:value', [...selectedValues.value]);
  emit('apply', selectedValues.value, props.filterKey);
};

// Clear the selection
const clearSelection = () => {
  if (props.multiple) {
    selectedValues.value = [];
    emit('update:value', []);
  }
  else {
    emit('update:value', null);
  }
  emit('clear', props.filterKey);
};
</script>

<style scoped>
/* Add scrollbar styling for filters with many options */
:deep(.overflow-auto) {
  scrollbar-width: thin;
}

:deep(.overflow-auto::-webkit-scrollbar) {
  width: 6px;
}

:deep(.overflow-auto::-webkit-scrollbar-track) {
  background: transparent;
}

:deep(.overflow-auto::-webkit-scrollbar-thumb) {
  background-color: rgba(0, 0, 0, 0.2);
  border-radius: 3px;
}
</style>
