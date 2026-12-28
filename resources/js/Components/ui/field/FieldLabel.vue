<template>
  <Label
    :id="fieldLabelId"
    data-slot="field-label"
    :class="
      cn(
        'group/field-label peer/field-label flex w-fit gap-2 leading-snug group-data-[disabled=true]/field:opacity-50 group-data-[invalid=true]/field:text-destructive',
        'has-[>[data-slot=field]]:w-full has-[>[data-slot=field]]:flex-col has-[>[data-slot=field]]:rounded-md has-[>[data-slot=field]]:border [&_>[data-slot=field]]:p-4',
        'has-[[data-state=checked]]:border-foreground has-[[data-state=checked]]:bg-foreground/5',
        props.class,
      )
    "
  >
    <slot />
  </Label>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { Label } from '@/Components/ui/label';
import { useFieldLabel } from '@/Composables/useFieldLabel';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();

const fieldLabelId = useFieldLabel();
</script>
