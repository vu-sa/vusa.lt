<template>
  <StepperTrigger
    v-bind="forwarded"
    :class="cn('flex flex-col items-center gap-2 rounded-md p-2 text-center', props.class)"
  >
    <slot />
  </StepperTrigger>
</template>

<script lang="ts" setup>
import { reactiveOmit } from '@vueuse/core';
import type { StepperTriggerProps } from 'reka-ui';
import { StepperTrigger, useForwardProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<StepperTriggerProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardProps(delegatedProps);
</script>
