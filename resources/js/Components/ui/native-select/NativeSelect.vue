<template>
  <div :class="cn('relative w-full', props.class)" data-slot="native-select">
    <slot name="icon">
      <component
        :is="icon"
        v-if="icon"
        :class="
          cn(
            'pointer-events-none absolute top-1/2 z-1 -translate-y-1/2 text-muted-foreground',
            size === 'sm' ? 'left-2.5 size-3.5' : 'left-3 size-4',
          )
        "
        aria-hidden="true"
      />
    </slot>

    <select
      v-bind="$attrs"
      :id
      v-model="selectValue"
      :disabled
      :required
      :aria-label
      :aria-invalid="ariaInvalid ?? !!error"
      :class="
        cn(
          'w-full appearance-none rounded-md border border-border bg-field transition-[color,background-color,border-color,box-shadow]',
          showingPlaceholder ? 'text-muted-foreground' : 'text-foreground',
          'focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none',
          'disabled:u-field-disabled',
          size === 'sm'
            ? ['h-9 pr-8 text-base sm:text-sm pointer-coarse:min-h-11', icon ? 'pl-8' : 'px-2.5']
            : ['h-10 pr-9 text-base sm:text-sm pointer-coarse:min-h-11', icon ? 'pl-9' : 'px-3'],
          error || ariaInvalid === true || ariaInvalid === 'true'
            ? 'border-destructive focus:border-destructive focus:ring-destructive/20'
            : '',
          selectClass,
        )
      "
      @blur="emit('blur', $event)"
      @change="emit('change', $event)"
    >
      <option
        v-if="placeholder"
        :value="placeholderValue ?? ''"
        :disabled="!placeholderSelectable"
        class="text-muted-foreground"
      >
        {{ placeholder }}
      </option>
      <slot>
        <option
          v-for="opt in options"
          :key="String(opt.value)"
          :value="opt.value"
          :disabled="opt.disabled"
          class="text-foreground"
        >
          {{ opt.label }}
        </option>
      </slot>
    </select>

    <ChevronDown
      :class="
        cn(
          'pointer-events-none absolute top-1/2 z-1 -translate-y-1/2 text-muted-foreground',
          size === 'sm' ? 'right-2.5 size-3.5' : 'right-3 size-4',
        )
      "
      aria-hidden="true"
    />
  </div>
</template>

<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import type { Component, HTMLAttributes } from 'vue';
import { computed } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

export interface NativeSelectOption {
  value: string | number;
  label: string;
  disabled?: boolean;
}

defineOptions({ inheritAttrs: false });

const props = withDefaults(
  defineProps<{
    id?: string;
    options?: NativeSelectOption[];
    placeholder?: string;
    placeholderValue?: string | number | null;
    placeholderSelectable?: boolean;
    disabled?: boolean;
    required?: boolean;
    error?: boolean | string;
    size?: 'default' | 'sm';
    icon?: Component;
    class?: HTMLAttributes['class'];
    selectClass?: HTMLAttributes['class'];
    ariaLabel?: string;
    ariaInvalid?: HTMLAttributes['aria-invalid'];
  }>(),
  {
    id: undefined,
    options: () => [],
    placeholder: undefined,
    placeholderValue: '',
    error: undefined,
    size: 'default',
    icon: undefined,
    ariaInvalid: undefined,
    class: undefined,
    selectClass: undefined,
    ariaLabel: undefined,
  },
);

const emit = defineEmits<{
  change: [event: Event];
  blur: [event: FocusEvent];
}>();

const model = defineModel<string | number | null | undefined>();

const showingPlaceholder = computed(
  () =>
    Boolean(props.placeholder) && (model.value == null || model.value === props.placeholderValue),
);

const selectValue = computed({
  get: () => model.value ?? props.placeholderValue ?? '',
  set: (value: string | number) => {
    model.value =
      props.placeholder && value === (props.placeholderValue ?? '')
        ? props.placeholderValue
        : value;
  },
});
</script>
