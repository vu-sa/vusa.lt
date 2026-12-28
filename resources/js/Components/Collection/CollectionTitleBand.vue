<template>
  <header class="py-3 md:py-5 lg:py-8" data-slot="collection-title-band">
    <p v-if="eyebrow" class="text-xs u-caps text-brand">
      {{ eyebrow }}
    </p>

    <div
      :class="[
        'grid grid-cols-[minmax(0,1fr)_auto] items-start gap-3 sm:flex sm:items-end sm:gap-2',
        eyebrow && 'mt-2 sm:mt-3',
        !createAction && 'sm:justify-between',
      ]"
    >
      <div
        class="min-w-0 flex-1 sm:[&:has(~[data-slot=collection-secondary-actions]>*)]:mr-3"
        :class="createAction && 'sm:mr-3'"
      >
        <h1
          class="u-display text-3xl leading-[1.08] text-balance wrap-anywhere text-foreground sm:text-4xl lg:text-5xl"
        >
          {{ title }}
        </h1>
        <div
          v-if="lead || $slots.lead"
          class="mt-3 max-w-xl leading-relaxed text-pretty text-muted-foreground"
        >
          <slot name="lead">
            <p>{{ lead }}</p>
          </slot>
        </div>
      </div>

      <component
        :is="createAction.href ? Link : 'button'"
        v-if="createAction"
        :href="createAction.href"
        :type="createAction.href ? undefined : 'button'"
        :class="[
          buttonVariants({ variant: 'brand' }),
          'sm:order-last',
          createAction.showLabelOnPhone
            ? 'max-sm:h-auto max-sm:min-h-11 max-sm:max-w-44 max-sm:py-2 max-sm:whitespace-normal'
            : 'max-sm:size-11 max-sm:p-0',
        ]"
        data-slot="collection-create-action"
        @click="createAction.onClick?.()"
      >
        <component :is="createAction.icon ?? Plus" aria-hidden="true" />
        <span :class="!createAction.showLabelOnPhone && 'max-sm:sr-only'">{{
          createAction.label
        }}</span>
      </component>
      <div
        v-if="$slots.actions"
        class="col-span-full flex shrink-0 flex-wrap items-center gap-2 [&:not(:has(>*))]:hidden"
        data-slot="collection-secondary-actions"
      >
        <slot name="actions" />
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import type { Component } from 'vue';

import { buttonVariants } from '@/Components/ui/button';

export interface CollectionCreateAction {
  label: string;
  href?: string;
  onClick?: () => void;
  icon?: Component;
  showLabelOnPhone?: boolean;
}

defineProps<{
  /** The workspace, e.g. "ViSAK"; omitted when the workspace already matches the section. */
  eyebrow?: string;
  title: string;
  lead?: string;
  createAction?: CollectionCreateAction;
}>();
</script>
