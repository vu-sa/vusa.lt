<template>
  <div class="@container/options">
    <!-- The tint is a gradient laid over the field's own fill: a background colour would replace the fill and its blur. -->
    <div class="grid gap-3" :class="gridColsClass">
      <button
        v-for="option in options"
        :key="option.value"
        type="button"
        :disabled="disabled || option.disabled"
        :aria-pressed="option.value === modelValue"
        class="group relative flex flex-col items-center justify-center rounded-md border bg-field p-3 text-foreground transition-colors focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring"
        :class="[
          option.value === modelValue
            ? 'border-brand bg-linear-to-b from-brand/8 to-brand/8 ring-1 ring-brand'
            : 'border-border hover:border-foreground/30 hover:bg-linear-to-b hover:from-foreground/4 hover:to-foreground/4',
          (disabled || option.disabled) && 'cursor-not-allowed opacity-40 hover:border-border',
        ]"
        @click="!disabled && !option.disabled && $emit('update:modelValue', option.value)"
      >
        <div
          class="absolute top-1.5 right-1.5 flex size-4 items-center justify-center rounded-xs bg-brand text-brand-foreground transition-all"
          :class="option.value === modelValue ? 'scale-100 opacity-100' : 'scale-75 opacity-0'"
        >
          <Check class="h-2.5 w-2.5 stroke-[3]" />
        </div>
        <div
          class="mb-2 flex justify-center transition-opacity"
          :class="
            option.value === modelValue
              ? 'text-brand opacity-100'
              : 'text-muted-foreground opacity-50 group-hover:opacity-75'
          "
        >
          <component :is="option.icon" :class="iconClass" />
        </div>
        <div class="text-center">
          <span class="block text-xs leading-snug font-semibold">{{ option.label }}</span>
          <p v-if="option.description" class="mt-0.5 text-xs text-muted-foreground">
            {{ option.description }}
          </p>
        </div>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Check } from '@lucide/vue';
import { computed, type Component } from 'vue';

export interface VisualOption {
  value: string;
  label: string;
  description?: string;
  icon: Component;
  disabled?: boolean;
}

const props = withDefaults(
  defineProps<{
    modelValue: string;
    options: VisualOption[];
    /** Grid columns from `md:` breakpoint up. Below that it's always 2 columns. */
    columns?: number;
    iconClass?: string;
    disabled?: boolean;
  }>(),
  {
    columns: 3,
    iconClass: 'h-10 w-16',
  },
);

defineEmits<(e: 'update:modelValue', value: string) => void>();

const gridColsClass = computed(() => {
  const colsMap: Record<number, string> = {
    2: 'grid-cols-2',
    3: 'grid-cols-2 @md/options:grid-cols-3',
    4: 'grid-cols-2 @md/options:grid-cols-4',
  };
  return colsMap[props.columns] ?? 'grid-cols-2 @md/options:grid-cols-3';
});
</script>
