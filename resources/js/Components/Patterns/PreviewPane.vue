<template>
  <article
    :class="cn('flex h-full min-w-0 flex-col overflow-y-auto', props.class)"
    data-slot="preview-pane"
  >
    <header class="border-b border-border p-5">
      <div class="flex items-start justify-between gap-3">
        <div class="flex min-w-0 flex-wrap items-center gap-2">
          <slot name="mark">
            <EntityTypeMark v-if="entityType" :type="entityType" icon-only />
          </slot>
          <p class="text-2xs font-semibold tracking-wider text-muted-foreground uppercase">
            {{ eyebrow }}
          </p>
          <slot name="badges" />
        </div>
        <div v-if="$slots.status" class="shrink-0">
          <slot name="status" />
        </div>
      </div>

      <div
        :class="[
          'flex gap-4',
          $slots.media && mediaPosition === 'before' ? 'mt-4 items-center' : 'mt-2 items-start',
        ]"
      >
        <div v-if="$slots.media && mediaPosition === 'before'" class="shrink-0">
          <slot name="media" />
        </div>
        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-x-4 gap-y-2">
          <div class="min-w-0 flex-auto">
            <h2 class="text-lg leading-snug font-semibold break-words text-foreground">
              <PreviewLink
                v-if="href"
                :href
                class="hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
              >
                <slot name="title">
                  {{ title }}
                </slot>
              </PreviewLink>
              <slot v-else name="title">
                {{ title }}
              </slot>
            </h2>
            <div v-if="subtitle || $slots.subtitle" class="mt-1 text-sm text-muted-foreground">
              <slot name="subtitle">
                {{ subtitle }}
              </slot>
            </div>
          </div>
          <div
            v-if="$slots.actions"
            class="flex max-w-full flex-wrap items-center gap-2"
            data-slot="preview-actions"
          >
            <slot name="actions" />
          </div>
        </div>
        <div v-if="$slots.media && mediaPosition !== 'before'" class="shrink-0">
          <slot name="media" />
        </div>
      </div>
    </header>

    <div v-if="$slots.default" class="flex flex-1 flex-col gap-6 p-5">
      <slot />
    </div>
  </article>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import { cn } from '@/Utils/Shadcn/utils';

import PreviewLink from './PreviewLink.vue';

/**
 * One record at a glance, beside a list (collection Peržiūra, pickers, search). It mirrors a
 * record page's identity band and facts, never its relation editing, tabs or discussion.
 */
const props = withDefaults(
  defineProps<{
    eyebrow: string;
    title?: string;
    /** Makes the title open the canonical page. */
    href?: string;
    subtitle?: string;
    /** Key from `Constants/entityTypes`; shows the entity's mark before the eyebrow. */
    entityType?: string;
    /** Places `#media` beside the title (used for people) instead of trailing after actions. */
    mediaPosition?: 'before' | 'after';
    class?: HTMLAttributes['class'];
  }>(),
  {
    title: '',
    href: undefined,
    subtitle: undefined,
    entityType: undefined,
    mediaPosition: 'after',
    class: undefined,
  },
);
</script>
