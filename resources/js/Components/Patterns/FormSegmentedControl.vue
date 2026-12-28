<template>
  <!-- Contained only when stacking: a container cannot size to its content. -->
  <div :class="['w-full', stackWhenNarrow && '@container/segments']">
    <div
      v-bind="$attrs"
      :class="
        cn(
          'grid w-full rounded-md border border-border bg-field p-0.5 transition-[color,background-color,border-color,box-shadow]',
          stackWhenNarrow
            ? ['grid-cols-2', options.length > 3 ? STACK_CLASS.many : STACK_CLASS.few]
            : 'h-10 grid-cols-[repeat(var(--segments),minmax(0,1fr))] pointer-coarse:h-11',
          'focus-within:border-brand focus-within:ring-2 focus-within:ring-brand/20',
          props.class,
        )
      "
      :style="{ '--segments': options.length }"
      role="group"
      :aria-label="label"
      data-slot="form-segmented-control"
    >
      <button
        v-for="option in options"
        :key="String(option.value)"
        type="button"
        :disabled
        :class="optionClass(option)"
        :aria-pressed="model === option.value"
        :data-testid="
          testIdPrefix ? `${testIdPrefix}-${option.testId ?? String(option.value)}` : undefined
        "
        @click="model = option.value"
      >
        <slot name="option" :option>
          <component
            :is="option.icon"
            v-if="option.icon"
            class="size-4 shrink-0"
            aria-hidden="true"
          />
        </slot>
        <span>{{ option.label }}</span>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts" generic="T extends string | number | boolean">
import type { Component, HTMLAttributes } from 'vue';

import { segmentVariants } from '@/Components/ui/control';
import { cn } from '@/Utils/Shadcn/utils';

export interface FormSegmentOption<V> {
  value: V;
  label: string;
  icon?: Component;
  /** Replaces the brand fill when chosen, e.g. a status's `statusRoleClasses` colours. */
  activeClass?: string;
  /** Suffix for the option's `data-testid`; defaults to the value. */
  testId?: string;
}

defineOptions({ inheritAttrs: false });

/** A 2–5 option choice on a form's canvas: one hairline frame, the chosen segment brand-filled. */
const props = defineProps<{
  options: FormSegmentOption<T>[];
  /** The group's accessible name; not `ariaLabel`, which the type checker cannot match to `aria-label` on a generic component. */
  label: string;
  testIdPrefix?: string;
  disabled?: boolean;
  voice?: 'sentence' | 'brand';
  /** Long labels wrap to a two-column grid where one row cannot hold them. */
  stackWhenNarrow?: boolean;
  class?: HTMLAttributes['class'];
}>();

// Four long labels need about 32rem in one row; three fit a form's sidebar.
const STACK_CLASS = {
  few: '@max-xs/segments:[&>button]:min-h-10 @max-xs/segments:pointer-coarse:[&>button]:min-h-11 @xs/segments:h-10 @xs/segments:grid-cols-[repeat(var(--segments),minmax(0,1fr))] @xs/segments:pointer-coarse:h-11',
  many: '@max-lg/segments:[&>button]:min-h-10 @max-lg/segments:pointer-coarse:[&>button]:min-h-11 @lg/segments:h-10 @lg/segments:grid-cols-[repeat(var(--segments),minmax(0,1fr))] @lg/segments:pointer-coarse:h-11',
};

const model = defineModel<T>({ required: true });

function optionClass(option: FormSegmentOption<T>) {
  const active = model.value === option.value;
  const voiceClass = props.voice === 'brand' ? '' : 'normal-case tracking-normal';
  const disabledClass = 'disabled:cursor-not-allowed disabled:opacity-50';

  if (active && option.activeClass) {
    return cn(
      segmentVariants({ active: true }),
      'w-full border',
      option.activeClass,
      voiceClass,
      disabledClass,
    );
  }

  return cn(segmentVariants({ active }), 'w-full', voiceClass, disabledClass);
}
</script>
