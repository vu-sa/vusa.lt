<template>
  <label
    :for="id"
    :class="
      cn(
        'flex cursor-pointer gap-3 border-b border-border px-4 py-3 transition-colors last:border-b-0 hover:bg-foreground/[0.05]',
        hint ? 'items-start' : 'items-center',
        disabled && 'cursor-not-allowed',
        props.class,
      )
    "
    data-slot="form-checkbox-row"
  >
    <Checkbox
      :id
      :model-value="Boolean(model)"
      :disabled
      :class="['shrink-0', hint && 'mt-0.5']"
      @update:model-value="model = $event === true"
    />
    <span class="flex min-w-0 flex-1 flex-col gap-0.5">
      <span
        :class="['text-sm leading-5 font-semibold text-foreground', disabled && 'opacity-60']"
        >{{ label }}</span
      >
      <span v-if="hint" class="text-xs leading-snug text-pretty text-muted-foreground">{{
        hint
      }}</span>
    </span>
    <slot name="trailing" />
  </label>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { Checkbox } from '@/Components/ui/checkbox';
import { cn } from '@/Utils/Shadcn/utils';

/** One form-saved setting as a whole-row target: checkbox, bold label, and optional hint. */
const props = defineProps<{
  id?: string;
  label: string;
  hint?: string;
  disabled?: boolean;
  class?: HTMLAttributes['class'];
}>();

const model = defineModel<boolean>({ default: false });
</script>
