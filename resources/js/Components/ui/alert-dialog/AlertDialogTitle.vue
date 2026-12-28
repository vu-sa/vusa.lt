<template>
  <AlertDialogTitle
    v-bind="delegatedProps"
    :class="cn('text-lg font-semibold', destructive && 'flex items-start gap-2.5', props.class)"
  >
    <TriangleAlert
      v-if="destructive"
      class="h-lh w-5 shrink-0 text-destructive"
      aria-hidden="true"
      data-slot="alert-dialog-danger-icon"
    />
    <span v-if="destructive" class="min-w-0"><slot /></span>
    <slot v-else />
  </AlertDialogTitle>
</template>

<script setup lang="ts">
import { TriangleAlert } from '@lucide/vue';
import { reactiveOmit } from '@vueuse/core';
import type { AlertDialogTitleProps } from 'reka-ui';
import { AlertDialogTitle } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<
  AlertDialogTitleProps & {
    class?: HTMLAttributes['class'];
    /** Marks a dangerous confirmation: in the light theme the brand and danger buttons are both red. */
    destructive?: boolean;
  }
>();

const delegatedProps = reactiveOmit(props, 'class', 'destructive');
</script>
