<template>
  <Combobox
    v-model="selectedItems"
    multiple
    :by="valueField"
    :filter-function
    :open="isOpen"
    @update:open="isOpen = $event"
  >
    <ComboboxAnchor
      :class="
        cn(
          'relative flex min-h-10 w-full items-center gap-1.5 rounded-md border border-border bg-field px-3 py-2 text-base transition-[color,background-color,border-color,box-shadow] sm:text-sm pointer-coarse:min-h-11',
          'focus-within:border-brand focus-within:ring-2 focus-within:ring-brand/20 focus-within:outline-none',
          compact ? 'flex-nowrap overflow-hidden' : 'flex-wrap',
          disabled && 'u-field-disabled',
          props.class,
        )
      "
      :aria-disabled="disabled || undefined"
      @click="openFromField"
    >
      <!-- Selected tags -->
      <Badge
        v-for="item in visibleItems"
        :key="getItemValue(item)"
        variant="secondary"
        :class="[
          'flex items-center gap-1',
          isLocked(item) ? 'text-muted-foreground' : 'pr-1',
          compact ? 'min-w-0 shrink overflow-hidden' : 'shrink-0',
        ]"
      >
        <slot name="selected-item" :item>
          <span class="max-w-[150px] truncate">{{ getItemLabel(item) }}</span>
        </slot>
        <button
          v-if="!disabled && !isLocked(item)"
          type="button"
          class="ml-0.5 rounded-full p-0.5 outline-none hover:bg-muted-foreground/20"
          @click.prevent.stop="removeItem(item)"
        >
          <XIcon class="h-3 w-3" />
          <span class="sr-only">{{ $t('common.remove') }} {{ getItemLabel(item) }}</span>
        </button>
      </Badge>
      <Badge
        v-if="hiddenItems.length > 0"
        variant="outline"
        class="shrink-0"
        data-slot="multi-select-overflow"
        :aria-label="hiddenItems.map(getItemLabel).join(', ')"
      >
        +{{ hiddenItems.length }}
      </Badge>

      <!-- Search input -->
      <ComboboxInput
        v-if="!disabled"
        :id
        v-model="searchTerm"
        :aria-label
        :aria-labelledby="id || ariaLabel ? undefined : fieldLabelId"
        :class="compact ? 'min-w-6' : 'min-w-[80px]'"
        class="flex-1 bg-transparent text-base placeholder:text-muted-foreground focus:outline-none disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm"
        :placeholder="selectedItems.length === 0 ? placeholder : ''"
        :disabled
        @focus="isOpen = true"
        @click="isOpen = true"
      />

      <!-- Trigger button - inline with tags/input, pushed to end -->
      <ComboboxTrigger
        v-if="!disabled"
        class="ml-auto shrink-0 text-muted-foreground hover:text-foreground focus:outline-none"
      >
        <ChevronDownIcon class="h-4 w-4" />
      </ComboboxTrigger>
    </ComboboxAnchor>

    <!-- Dropdown list using ComboboxList which wraps Portal + Content -->
    <ComboboxList
      :aria-labelledby="fieldLabelId"
      :aria-label="fieldLabelId ? undefined : (ariaLabel ?? placeholder)"
      class="w-full min-w-[var(--reka-popper-anchor-width)]"
    >
      <ComboboxViewport class="max-h-60 w-full overflow-y-auto p-1">
        <ComboboxEmpty
          class="flex flex-col items-center justify-center py-6 text-center text-sm text-muted-foreground"
        >
          <p>{{ emptyText }}</p>
        </ComboboxEmpty>

        <!-- Virtualized rendering for large lists.
             Note: reka-ui disables its built-in filtering in virtual mode, so we
             pass an already-filtered list to the virtualizer ourselves. -->
        <template v-if="shouldVirtualize">
          <p
            v-if="virtualOptions.length === 0"
            class="flex flex-col items-center justify-center py-6 text-center text-sm text-muted-foreground"
          >
            {{ emptyText }}
          </p>
          <ComboboxVirtualizer
            v-else
            v-slot="{ option, virtualizer }"
            :options="virtualOptions"
            :estimate-size
            :text-content="(opt: T) => getItemLabel(opt)"
          >
            <ComboboxItem
              :ref="measureRow(virtualizer)"
              :value="option"
              :disabled="isLocked(option)"
              class="w-full pr-8"
            >
              <slot name="option" :item="option">
                {{ getItemLabel(option) }}
              </slot>
              <ComboboxItemIndicator class="absolute right-2">
                <CheckIcon class="h-4 w-4" />
              </ComboboxItemIndicator>
            </ComboboxItem>
          </ComboboxVirtualizer>
        </template>

        <!-- Standard rendering for small lists -->
        <template v-else>
          <ComboboxItem
            v-for="item in options"
            :key="getItemValue(item)"
            :value="item"
            :disabled="isLocked(item)"
            class="w-full pr-8"
          >
            <slot name="option" :item>
              {{ getItemLabel(item) }}
            </slot>
            <ComboboxItemIndicator class="absolute right-2">
              <CheckIcon class="h-4 w-4" />
            </ComboboxItemIndicator>
          </ComboboxItem>
        </template>
      </ComboboxViewport>
    </ComboboxList>
  </Combobox>
</template>

<script setup lang="ts" generic="T extends Record<string, any>">
import { XIcon, ChevronDownIcon, CheckIcon } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ComboboxInput, ComboboxVirtualizer } from 'reka-ui';
import { ref, watch, computed, type HTMLAttributes } from 'vue';

import { Badge } from '@/Components/ui/badge';
import {
  Combobox,
  ComboboxAnchor,
  ComboboxItem,
  ComboboxItemIndicator,
  ComboboxList,
  ComboboxTrigger,
  ComboboxViewport,
  ComboboxEmpty,
  measureRow,
} from '@/Components/ui/combobox';
import { useFieldLabel } from '@/Composables/useFieldLabel';
import { cn } from '@/Utils/Shadcn/utils';

const fieldLabelId = useFieldLabel();

const props = withDefaults(
  defineProps<{
    id?: string;
    ariaLabel?: string;
    /** The v-model value - array of selected items */
    modelValue: T[];
    /** Available options to select from */
    options: T[];
    /** Property to use as the display label */
    labelField?: string;
    /** Property to use as the unique value/key */
    valueField?: string;
    /** Placeholder text when nothing is selected */
    placeholder?: string;
    /** Text to show when no options match the filter */
    emptyText?: string;
    /** Whether the component is disabled */
    disabled?: boolean;
    class?: HTMLAttributes['class'];
    /** Threshold for enabling virtualization (default: 50) */
    virtualizationThreshold?: number;
    /** Height assumed until a row is measured (default: 40) */
    estimateSize?: number;
    /** Keep the field one line tall: show this many tags, then "+N" (the list still shows every selection). */
    maxVisibleTags?: number;
    /** Values of selected items that cannot be taken off. */
    lockedValues?: (string | number)[];
  }>(),
  {
    id: undefined,
    ariaLabel: undefined,
    labelField: 'label',
    valueField: 'id',
    placeholder: 'Select items...',
    emptyText: 'No items found.',
    disabled: false,
    class: undefined,
    virtualizationThreshold: 50,
    estimateSize: 40,
    maxVisibleTags: undefined,
    lockedValues: () => [],
  },
);

const emit = defineEmits<(e: 'update:modelValue', value: T[]) => void>();

// Internal state for selected items
const selectedItems = ref<T[]>([...props.modelValue]) as { value: T[] };

const isOpen = ref(false);

// One line: tags shrink and truncate so the chevron is never pushed out of the field.
const compact = computed(() => props.maxVisibleTags !== undefined);

// The search input is only a sliver in compact mode, so the whole field opens the list.
const openFromField = (event: MouseEvent) => {
  if (compact.value && !props.disabled && !(event.target as Element).closest('button')) {
    isOpen.value = true;
  }
};

const visibleItems = computed(() =>
  props.maxVisibleTags === undefined
    ? selectedItems.value
    : selectedItems.value.slice(0, props.maxVisibleTags),
);
const hiddenItems = computed(() => selectedItems.value.slice(visibleItems.value.length));

// Search term — bound to ComboboxInput. reka-ui's built-in filtering is bypassed
// in virtual mode, so we use this to filter the virtualized list ourselves.
const searchTerm = ref('');

// Get the label of an item
const getItemLabel = (item: T): string => {
  return String(item[props.labelField] ?? item);
};

// Determine if virtualization should be used
const shouldVirtualize = computed(() => props.options.length > props.virtualizationThreshold);

// Options actually passed to the virtualizer (filtered by the search term).
const virtualOptions = computed<T[]>(() => {
  if (!searchTerm.value) return props.options;
  const term = searchTerm.value.toLowerCase();
  return props.options.filter((item) => getItemLabel(item).toLowerCase().includes(term));
});

// Get the value/key of an item
const getItemValue = (item: T): string | number => {
  return item[props.valueField] ?? item;
};

const isLocked = (item: T) => props.lockedValues.includes(getItemValue(item));

// Filter function for combobox search
const filterFunction = (options: T[], searchTerm: string): T[] => {
  if (!searchTerm) return options;
  const term = searchTerm.toLowerCase();
  return options.filter((item) => getItemLabel(item).toLowerCase().includes(term));
};

// Remove an item from selection
const removeItem = (itemToRemove: T) => {
  selectedItems.value = selectedItems.value.filter(
    (item) => getItemValue(item) !== getItemValue(itemToRemove),
  );
};

// Reset the component state
const reset = () => {
  selectedItems.value = [];
};

// Sync internal state to parent
watch(
  selectedItems,
  (newItems) => {
    emit('update:modelValue', newItems);
  },
  { deep: true },
);

// Sync parent value to internal state
watch(
  () => props.modelValue,
  (newValue) => {
    // Only update if the values actually differ to avoid infinite loops
    const currentValues = selectedItems.value.map(getItemValue);
    const newValues = newValue.map(getItemValue);

    if (JSON.stringify(currentValues) !== JSON.stringify(newValues)) {
      selectedItems.value = [...newValue];
    }
  },
  { deep: true },
);

// Expose reset method
defineExpose({ reset });
</script>
