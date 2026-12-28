<template>
  <SectionBand
    spacing="none"
    divider="bottom"
    :class="
      cn('pt-10 sm:pt-12 lg:pt-16', $slots.tabs ? 'pb-0' : 'pb-10 sm:pb-12 lg:pb-16', props.class)
    "
    data-slot="page-title-band"
  >
    <div v-if="$slots.breadcrumbs" class="mb-6">
      <slot name="breadcrumbs" />
    </div>
    <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-6">
      <DisplayHeading
        :title
        :eyebrow
        :lead
        :size
        as="h1"
        class="w-full min-w-0 sm:w-auto sm:flex-1"
      >
        <slot />
        <template v-if="$slots.eyebrow" #eyebrow>
          <slot name="eyebrow" />
        </template>
        <template v-if="$slots.lead" #lead>
          <slot name="lead" />
        </template>
      </DisplayHeading>

      <div v-if="$slots.actions" class="shrink-0">
        <slot name="actions" />
      </div>
    </div>
    <div v-if="$slots.tabs" class="mt-6 lg:mt-8" data-nosnippet>
      <slot name="tabs" />
    </div>
  </SectionBand>
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { DisplayHeading } from '@/Components/Brand';
import { cn } from '@/Utils/Shadcn/utils';

import SectionBand from './SectionBand.vue';

/**
 * The band every listing and detail page opens with: eyebrow, ruled `h1`, lead, and an optional
 * action on the right, closed off by a hairline.
 *
 * Breadcrumbs are deliberately not part of this — `PublicLayout` renders them above the page
 * content for every route, so a page that also drew its own would show two trails.
 */
const props = withDefaults(
  defineProps<{
    title?: string;
    eyebrow?: string;
    lead?: string;
    size?: 'sm' | 'md' | 'lg' | 'xl';
    class?: HTMLAttributes['class'];
  }>(),
  {
    title: undefined,
    eyebrow: undefined,
    lead: undefined,
    size: 'lg',
    class: undefined,
  },
);
</script>
