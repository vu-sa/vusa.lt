<template>
  <div :class="cn('flex items-center gap-1', props.class)">
    <Button
      type="button"
      variant="outline"
      size="icon"
      :class="['shrink-0', size === 'sm' ? 'size-8 u-touch' : 'size-10 pointer-coarse:size-11']"
      :disabled="!canDecrement"
      @click="decrement"
    >
      <MinusIcon class="size-4" />
      <span class="sr-only">{{ $t('Sumažinti') }}</span>
    </Button>
    <Input
      :id
      :aria-label
      :aria-labelledby="id || ariaLabel ? undefined : fieldLabelId"
      type="number"
      :model-value="displayValue"
      :min
      :max
      :disabled
      :placeholder
      :size="size === 'sm' ? 'xs' : 'default'"
      :data-slot="size === 'sm' ? 'number-field-input' : 'input'"
      :class="size === 'sm' ? 'pointer-coarse:min-h-11' : undefined"
      class="[appearance:textfield] text-center [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
      @input="onInputChange"
    />
    <Button
      type="button"
      variant="outline"
      size="icon"
      :class="['shrink-0', size === 'sm' ? 'size-8 u-touch' : 'size-10 pointer-coarse:size-11']"
      :disabled="!canIncrement"
      @click="increment"
    >
      <PlusIcon class="size-4" />
      <span class="sr-only">{{ $t('Padidinti') }}</span>
    </Button>
  </div>
</template>

<script setup lang="ts">
import { MinusIcon, PlusIcon } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { useFieldLabel } from '@/Composables/useFieldLabel';
import { cn } from '@/Utils/Shadcn/utils';

const fieldLabelId = useFieldLabel();

const props = withDefaults(
  defineProps<{
    modelValue: number | null | undefined;
    min?: number;
    max?: number;
    step?: number;
    disabled?: boolean;
    /** `sm` for rows in a list: it opts out of the forms' 40px fields. */
    size?: 'default' | 'sm';
    placeholder?: string;
    class?: string;
    id?: string;
    ariaLabel?: string;
  }>(),
  {
    min: 0,
    max: Infinity,
    step: 1,
    disabled: false,
    size: 'default',
    placeholder: undefined,
    class: undefined,
    id: undefined,
    ariaLabel: undefined,
  },
);

const emit = defineEmits<(e: 'update:modelValue', value: number | null) => void>();

const displayValue = computed(() => (props.modelValue == null ? '' : String(props.modelValue)));

const canDecrement = computed(
  () => !props.disabled && props.modelValue != null && props.modelValue > props.min,
);
const canIncrement = computed(
  () => !props.disabled && (props.modelValue == null || props.modelValue < props.max),
);

const increment = () => {
  if (canIncrement.value) {
    if (props.modelValue == null) {
      emit('update:modelValue', props.min);
      return;
    }
    const newValue = Math.min(props.modelValue + props.step, props.max);
    emit('update:modelValue', newValue);
  }
};

const decrement = () => {
  if (canDecrement.value) {
    const newValue = Math.max(props.modelValue! - props.step, props.min);
    emit('update:modelValue', newValue);
  }
};

const onInputChange = (event: Event) => {
  const target = event.target as HTMLInputElement;
  if (target.value === '') {
    emit('update:modelValue', null);
    return;
  }
  const value = parseInt(target.value, 10);
  if (!isNaN(value)) {
    const clampedValue = Math.max(props.min, Math.min(value, props.max));
    emit('update:modelValue', clampedValue);
  }
};
</script>
