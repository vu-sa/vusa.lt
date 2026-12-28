<template>
  <div class="relative has-disabled:[&>svg]:opacity-50">
    <!-- z-1: the field's blur would otherwise paint over the icon. -->
    <component
      :is="icon"
      :class="
        cn(
          'pointer-events-none absolute top-1/2 left-3 z-1 size-4 -translate-y-1/2 text-brand',
          iconClass,
        )
      "
      aria-hidden="true"
    />
    <Input v-model="modelValue" v-bind="$attrs" :class="cn('pl-10', props.class)" />
  </div>
</template>

<script setup lang="ts">
import type { Component, HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

import Input from './Input.vue';

defineOptions({ inheritAttrs: false });

/** A text field whose icon says what goes in it, like the date picker's. */
const props = defineProps<{
  icon: Component;
  /** For a logo that keeps its own colour. */
  iconClass?: string;
  class?: HTMLAttributes['class'];
}>();

const modelValue = defineModel<string | number>();
</script>
