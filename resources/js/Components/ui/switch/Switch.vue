<template>
  <SwitchRoot
    v-bind="forwarded"
    :class="
      cn(
        'group/switch peer inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-(--switch-radius) border border-input bg-background px-0.5 transition-colors duration-200 outline-none hover:border-foreground/60 focus-visible:ring-[3px] focus-visible:ring-ring/40 disabled:cursor-not-allowed disabled:opacity-50 data-[state=checked]:border-brand-fill data-[state=checked]:bg-brand-fill',
        props.class,
      )
    "
  >
    <!-- Pressed, the thumb stretches towards the side it is about to move to. -->
    <SwitchThumb
      class="pointer-events-none flex h-4.5 w-4.5 items-center justify-center rounded-(--switch-radius) bg-muted-foreground transition-[translate,width,background-color] duration-300 ease-[cubic-bezier(0.3,1.35,0.5,1)] group-enabled/switch:group-active/switch:w-5.5 data-[state=checked]:translate-x-5 data-[state=checked]:bg-brand-foreground group-enabled/switch:group-active/switch:data-[state=checked]:translate-x-4 motion-reduce:transition-none"
    >
      <slot name="thumb">
        <svg viewBox="0 0 12 12" fill="none" class="size-3 text-brand-fill" aria-hidden="true">
          <path
            d="M2.75 6.4 5 8.6l4.25-5"
            pathLength="1"
            stroke="currentColor"
            stroke-width="1.75"
            stroke-linecap="round"
            stroke-linejoin="round"
            class="opacity-0 transition-[stroke-dashoffset,opacity] duration-200 [stroke-dasharray:1] [stroke-dashoffset:1] group-data-[state=checked]/switch:opacity-100 group-data-[state=checked]/switch:delay-100 group-data-[state=checked]/switch:[stroke-dashoffset:0] motion-reduce:transition-none"
          />
        </svg>
      </slot>
    </SwitchThumb>
  </SwitchRoot>
</template>

<script setup lang="ts">
import { reactiveOmit } from '@vueuse/core';
import type { SwitchRootEmits, SwitchRootProps } from 'reka-ui';
import { SwitchRoot, SwitchThumb, useForwardPropsEmits } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<SwitchRootProps & { class?: HTMLAttributes['class'] }>();

const emits = defineEmits<SwitchRootEmits>();

const delegatedProps = reactiveOmit(props, 'class');

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>
