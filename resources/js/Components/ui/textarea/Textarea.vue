<template>
  <div :class="textareaVariants({ variant })" data-slot="textarea-field">
    <textarea
      v-bind="$attrs"
      ref="field"
      v-model="modelValue"
      :aria-labelledby="attrs.id || attrs['aria-label'] ? undefined : fieldLabelId"
      data-slot="textarea"
      :style="height === null ? undefined : { height: `${height}px` }"
      :class="
        cn(
          'field-sizing-content min-h-16 w-full resize-none rounded-md bg-transparent px-3.5 pt-2.5 text-base outline-none sm:text-sm',
          'selection:bg-primary selection:text-primary-foreground placeholder:text-muted-foreground',
          'disabled:pointer-events-none disabled:u-field-disabled',
          resizable ? 'pb-1' : 'pb-2.5',
          props.class,
        )
      "
    />
    <FieldResizeHandle
      v-if="resizable && !isDisabled()"
      v-model:height="height"
      :target="field"
      :min="64"
    />
  </div>
</template>

<script setup lang="ts">
import { useVModel } from '@vueuse/core';
import { type HTMLAttributes, ref, useAttrs, useTemplateRef } from 'vue';

import { FieldResizeHandle } from '@/Components/ui/field-resize';
import { useFieldLabel } from '@/Composables/useFieldLabel';
import { cn } from '@/Utils/Shadcn/utils';

import { textareaVariants, type TextareaVariants } from './index';

defineOptions({ inheritAttrs: false });

const attrs = useAttrs();
const fieldLabelId = useFieldLabel();

const props = withDefaults(
  defineProps<{
    defaultValue?: string | number;
    modelValue?: string | number;
    variant?: TextareaVariants['variant'];
    /** The strip along the bottom that drags the field taller; a disabled field has none. */
    resizable?: boolean;
    class?: HTMLAttributes['class'];
  }>(),
  {
    defaultValue: undefined,
    modelValue: undefined,
    variant: 'default',

    resizable: true,
    class: undefined,
  },
);

const emits = defineEmits<(e: 'update:modelValue', payload: string | number) => void>();

const modelValue = useVModel(props, 'modelValue', emits, {
  passive: true,
  defaultValue: props.defaultValue,
});

const field = useTemplateRef<HTMLTextAreaElement>('field');
const height = ref<number | null>(null);
// A function, since attrs are not reactive and a computed would keep the first answer.
const isDisabled = () => attrs.disabled !== undefined && attrs.disabled !== false;
</script>
