<template>
  <div
    :class="
      cn(
        'flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2',
        rule && 'border-b border-border pb-3',
        props.class,
      )
    "
    data-slot="section-heading"
  >
    <component :is="as" class="u-display min-w-0 text-xl text-balance text-foreground sm:text-2xl">
      <!-- An explicit space: the compiler drops line breaks, and "Posėdžiai185" is read as one word. -->
      <slot>{{ title }}</slot>{{ ' '
      }}<span
        v-if="count !== undefined"
        class="ml-2 align-baseline text-sm font-normal tracking-normal text-muted-foreground tabular-nums"
        >{{ count }}</span
      >
    </component>
    <div v-if="$slots.trailing" class="text-sm">
      <slot name="trailing" />
    </div>
  </div>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

/** A section's heading inside a page. The brand rule belongs to the page title (`DisplayHeading`), so this one has a hairline. */
const props = withDefaults(
  defineProps<{
    title?: string;
    count?: number;
    as?: 'h2' | 'h3';
    /** Off when a `HairlineList` follows directly and draws its own top line. */
    rule?: boolean;
    class?: HTMLAttributes['class'];
  }>(),
  {
    title: undefined,
    count: undefined,
    as: 'h2',
    rule: true,
    class: undefined,
  },
);
</script>
