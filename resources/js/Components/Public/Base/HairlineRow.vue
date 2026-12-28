<template>
  <component :is="as" data-slot="hairline-row">
    <component
      :is="href ? 'a' : 'div'"
      :href
      :target
      :rel
      :class="
        cn(
          'group flex items-center gap-5 py-5 text-left',
          href &&
            '-mx-4 px-4 transition-colors hover:bg-foreground/[0.05] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
          props.class,
        )
      "
    >
      <div v-if="$slots.leading" class="shrink-0">
        <slot name="leading" />
      </div>

      <div class="min-w-0 flex-1">
        <p v-if="eyebrow || $slots.eyebrow" class="u-eyebrow mb-1.5">
          <slot name="eyebrow">
            {{ eyebrow }}
          </slot>
        </p>
        <p v-if="title || $slots.default" class="font-bold text-foreground group-hover:text-brand">
          <slot>{{ title }}</slot>
        </p>
        <p v-if="meta || $slots.meta" class="mt-1 text-sm text-muted-foreground">
          <slot name="meta">
            {{ meta }}
          </slot>
        </p>
      </div>

      <div v-if="$slots.trailing" class="shrink-0 text-muted-foreground">
        <slot name="trailing" />
      </div>
    </component>
  </component>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

/**
 * One row of a `HairlineList`: optional leading block (a `DatePlate`, thumbnail or icon),
 * eyebrow + title + meta, optional trailing affordance.
 *
 * The separator belongs to the list, not the row, so a row can also be used on its own without
 * bringing a stray border with it. A linked row's hover fill reaches 1rem past the text on both
 * sides, so its host needs at least that much padding.
 */
const props = withDefaults(
  defineProps<{
    title?: string;
    eyebrow?: string;
    meta?: string;
    /** Makes the whole row a link. A resolved URL — this tier never calls `route()`. */
    href?: string;
    /** Passed through to the rendered `<a>` — e.g. `_blank` for a link to an external file. */
    target?: string;
    rel?: string;
    as?: string;
    class?: HTMLAttributes['class'];
  }>(),
  {
    title: undefined,
    eyebrow: undefined,
    meta: undefined,
    href: undefined,
    target: undefined,
    rel: undefined,
    as: 'div',
    class: undefined,
  },
);
</script>
