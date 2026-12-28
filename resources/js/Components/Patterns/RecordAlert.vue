<template>
  <div
    :class="
      cn(
        'flex flex-wrap items-center justify-between gap-x-4 gap-y-3 rounded-lg border px-4 py-3 text-sm text-foreground',
        TONES[tone].box,
        props.class,
      )
    "
    data-slot="record-alert-message"
    :data-tone="tone"
  >
    <div class="flex min-w-0 items-start gap-3">
      <component
        :is="shownIcon"
        v-if="shownIcon"
        :class="['mt-0.5 size-4 shrink-0', TONES[tone].icon]"
        aria-hidden="true"
      />
      <div class="min-w-0 space-y-0.5">
        <p v-if="title" class="font-semibold">
          {{ title }}
        </p>
        <div v-if="$slots.default" :class="title ? 'text-muted-foreground' : undefined">
          <slot />
        </div>
      </div>
    </div>
    <slot name="actions" />
  </div>
</template>

<script setup lang="ts">
import { computed, type Component, type HTMLAttributes } from 'vue';

import { noticeToneClass, noticeToneIcon } from '@/Components/ui/alert';
import { cn } from '@/Utils/Shadcn/utils';

const props = withDefaults(
  defineProps<{
    tone?: 'neutral' | 'attention' | 'danger';
    title?: string;
    /** Replaces the icon of the tone; `false` for none. */
    icon?: Component | false;
    class?: HTMLAttributes['class'];
  }>(),
  {
    tone: 'attention',
    title: undefined,
    icon: undefined,
  },
);

const shownIcon = computed(() => props.icon ?? noticeToneIcon[props.tone]);

const TONES = {
  neutral: { box: noticeToneClass.neutral, icon: 'text-muted-foreground' },
  attention: {
    box: noticeToneClass.attention,
    icon: 'text-status-attention',
  },
  danger: {
    box: noticeToneClass.danger,
    icon: 'text-status-danger',
  },
} as const;
</script>
