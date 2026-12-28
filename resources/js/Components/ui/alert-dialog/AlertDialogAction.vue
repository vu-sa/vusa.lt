<template>
  <AlertDialogAction
    v-bind="delegatedProps"
    :class="cn(buttonVariants({ variant, voice: 'brand' }), props.class)"
  >
    <slot />
  </AlertDialogAction>
</template>

<script setup lang="ts">
import { reactiveOmit } from '@vueuse/core';
import type { AlertDialogActionProps } from 'reka-ui';
import { AlertDialogAction } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import { buttonVariants } from '@/Components/ui/button';
import { cn } from '@/Utils/Shadcn/utils';

const props = withDefaults(
  defineProps<
    AlertDialogActionProps & {
      class?: HTMLAttributes['class'];
      /** `destructive` for what deletes, removes or takes access away, with the same on the title. */
      variant?: 'brand' | 'destructive';
    }
  >(),
  {
    class: undefined,
    variant: 'brand',
  },
);

const delegatedProps = reactiveOmit(props, 'class', 'variant');
</script>
