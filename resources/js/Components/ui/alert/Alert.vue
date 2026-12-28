<template>
  <div data-slot="alert" :class="cn(alertVariants({ variant }), props.class)" role="alert">
    <component :is="shownIcon" v-if="shownIcon" aria-hidden="true" />
    <slot />
  </div>
</template>

<script setup lang="ts">
import { computed, type Component, type HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

import { type AlertVariants, alertVariants, noticeToneIcon } from '.';

const props = withDefaults(
  defineProps<{
    class?: HTMLAttributes['class'];
    variant?: AlertVariants['variant'];
    /** Replaces the variant's own icon; `false` for a message that lays itself out. */
    icon?: Component | false;
  }>(),
  {
    class: undefined,
    variant: undefined,
    icon: undefined,
  },
);

const shownIcon = computed(() => {
  if (props.icon !== undefined) return props.icon;
  if (!props.variant || props.variant === 'default') return undefined;

  return noticeToneIcon[props.variant === 'destructive' ? 'danger' : props.variant];
});
</script>
