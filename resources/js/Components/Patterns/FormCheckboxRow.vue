<template>
  <label
    :class="cn(
      'flex cursor-pointer items-start gap-3 border-b border-border px-4 py-3 transition-colors last:border-b-0 hover:bg-foreground/[0.05]',
      disabled && 'cursor-not-allowed opacity-60',
      props.class,
    )"
    data-slot="form-checkbox-row"
  >
    <Checkbox
      :model-value="Boolean(model)"
      :disabled
      class="mt-0.5 shrink-0"
      @update:model-value="model = $event === true"
    />
    <span class="flex flex-col gap-0.5">
      <span class="text-sm font-semibold text-foreground">{{ label }}</span>
      <span v-if="hint" class="max-w-prose text-xs leading-snug text-pretty text-muted-foreground">{{ hint }}</span>
    </span>
  </label>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { Checkbox } from '@/Components/ui/checkbox';
import { cn } from '@/Utils/Shadcn/utils';

/** One form-saved setting as a whole-row target: checkbox, bold label, and optional hint. */
const props = defineProps<{
  label: string;
  hint?: string;
  disabled?: boolean;
  class?: HTMLAttributes['class'];
}>();

const model = defineModel<boolean>({ default: false });
</script>
