<template>
  <div
    role="group"
    data-slot="field"
    :data-orientation="orientation"
    :class="cn(
      fieldVariants({ orientation }),
      props.class,
    )"
  >
    <slot />
  </div>
</template>

<script setup lang="ts">
import { computed, type HTMLAttributes, useId } from 'vue';

import { provideFieldLabel } from '@/Composables/useFieldLabel';
import { cn } from '@/Utils/Shadcn/utils';

import type { FieldVariants } from '.';
import { fieldVariants } from '.';

const props = defineProps<{
  class?: HTMLAttributes['class'];
  orientation?: FieldVariants['orientation'];
}>();

const uid = useId();
provideFieldLabel(computed(() => `${uid}-label`));
</script>
