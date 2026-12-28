<template>
  <RadioGroupRoot
    :model-value
    :aria-label="label"
    orientation="horizontal"
    :class="cn(segmentGroupClass, 'relative', size === 'md' && segmentGroupCompactClass)"
    data-slot="segmented-toggle"
    @update:model-value="(value) => emit('update:modelValue', value as T)"
  >
    <!-- One block that slides, so the eye follows the change instead of two buttons blinking. -->
    <span
      v-if="activeIndex >= 0"
      class="absolute inset-y-0.5 left-0.5 rounded-sm bg-brand-fill transition-transform duration-200 ease-out motion-reduce:transition-none"
      :style="{
        width: `calc((100% - 0.25rem) / ${options.length})`,
        transform: `translateX(${activeIndex * 100}%)`,
      }"
      aria-hidden="true"
      data-slot="segmented-toggle-thumb"
    />
    <div class="grid w-full auto-cols-fr grid-flow-col">
      <RadioGroupItem
        v-for="option in options"
        :key="option.value"
        :value="option.value"
        :aria-label="iconOnly ? option.label : undefined"
        :title="iconOnly ? option.label : undefined"
        :disabled="option.disabled"
        :data-testid="option.testId"
        :class="
          cn(
            segmentVariants(),
            voice === 'sentence' && 'tracking-normal normal-case',
            'relative disabled:pointer-events-none disabled:opacity-50',
            modelValue === option.value && 'text-brand-foreground hover:text-brand-foreground',
          )
        "
      >
        <slot name="option" :option :active="modelValue === option.value">
          <component :is="option.icon" v-if="option.icon" aria-hidden="true" />
          <template v-if="!iconOnly">
            {{ option.label }}
          </template>
        </slot>
      </RadioGroupItem>
    </div>
  </RadioGroupRoot>
</template>

<script setup lang="ts" generic="T extends string">
import { RadioGroupItem, RadioGroupRoot } from 'reka-ui';
import { computed, type Component } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

import { segmentGroupClass, segmentGroupCompactClass, segmentVariants } from './index';

/** Switches how the same content is shown. Segments are equally wide, so the fill can slide between them. */
const props = defineProps<{
  modelValue: T;
  options: { value: T; label: string; icon?: Component; disabled?: boolean; testId?: string }[];
  label: string;
  iconOnly?: boolean;
  /** `sentence` in admin, uppercase on the public site. */
  voice?: 'brand' | 'sentence';
  /** `md` stands beside 36px controls in a dense toolbar. */
  size?: 'default' | 'md';
}>();

const emit = defineEmits<{
  'update:modelValue': [value: T];
}>();

const activeIndex = computed(() =>
  props.options.findIndex((option) => option.value === props.modelValue),
);
</script>
