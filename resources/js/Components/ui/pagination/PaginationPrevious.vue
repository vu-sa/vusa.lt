<template>
  <PaginationPrev
    data-slot="pagination-previous"
    :class="
      cn(buttonVariants({ variant: 'ghost', voice, size }), 'gap-1 px-2.5 sm:pr-2.5', props.class)
    "
    v-bind="forwarded"
  >
    <slot>
      <ChevronLeftIcon />
      <span class="hidden sm:block">{{ $t('common.previous') }}</span>
    </slot>
  </PaginationPrev>
</template>

<script setup lang="ts">
import { ChevronLeftIcon } from '@lucide/vue';
import { reactiveOmit } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import type { PaginationPrevProps } from 'reka-ui';
import { PaginationPrev, useForwardProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import type { ButtonVariants } from '@/Components/ui/button';
import { buttonVariants } from '@/Components/ui/button';
import { cn } from '@/Utils/Shadcn/utils';

const props = withDefaults(
  defineProps<
    PaginationPrevProps & {
      size?: ButtonVariants['size'];
      voice?: ButtonVariants['voice'];
      class?: HTMLAttributes['class'];
    }
  >(),
  {
    size: 'default',
    voice: undefined,
    class: undefined,
  },
);

const delegatedProps = reactiveOmit(props, 'class', 'size', 'voice');
const forwarded = useForwardProps(delegatedProps);
</script>
