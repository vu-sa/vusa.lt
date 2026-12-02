<template>
  <div
    :class="cn(
      'flex flex-wrap items-center justify-between gap-x-4 gap-y-3 rounded-lg border px-4 py-3 text-sm text-foreground backdrop-blur-sm [.a11y-contrast_&]:backdrop-blur-none',
      TONES[tone].box,
      props.class,
    )"
    data-slot="record-alert-message"
    :data-tone="tone"
  >
    <div class="flex min-w-0 items-start gap-3">
      <component :is="icon" v-if="icon" :class="['mt-0.5 size-4 shrink-0', TONES[tone].icon]" aria-hidden="true" />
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
import type { Component, HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

const props = withDefaults(defineProps<{
  tone?: 'neutral' | 'attention' | 'danger';
  title?: string;
  icon?: Component;
  class?: HTMLAttributes['class'];
}>(), {
  tone: 'attention',
  title: undefined,
  icon: undefined,
});

const TONES = {
  neutral: { box: 'border-border/80 bg-card/60 [.a11y-contrast_&]:bg-card', icon: 'text-muted-foreground' },
  attention: {
    box: 'border-status-attention-border bg-status-attention-surface/75 [.a11y-contrast_&]:bg-status-attention-surface',
    icon: 'text-status-attention',
  },
  danger: {
    box: 'border-status-danger-border bg-status-danger-surface/75 [.a11y-contrast_&]:bg-status-danger-surface',
    icon: 'text-status-danger',
  },
} as const;
</script>
