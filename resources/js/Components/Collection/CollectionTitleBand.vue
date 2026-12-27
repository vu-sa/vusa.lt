<template>
  <header class="py-3 md:py-5 lg:py-8" data-slot="collection-title-band">
    <p v-if="eyebrow" class="text-xs u-caps text-brand">
      {{ eyebrow }}
    </p>

    <div :class="['grid grid-cols-[minmax(0,1fr)_auto] items-start gap-3 sm:flex sm:items-end sm:gap-2', eyebrow && 'mt-2 sm:mt-3', !createAction && 'sm:justify-between']">
      <div class="min-w-0 flex-1" :class="(createAction || $slots.actions) && 'sm:mr-3'">
        <h1 class="u-display text-balance wrap-anywhere text-3xl leading-[1.08] text-foreground sm:text-4xl lg:text-5xl">
          {{ title }}
        </h1>
        <div v-if="lead || $slots.lead" class="mt-3 max-w-xl text-pretty leading-relaxed text-muted-foreground">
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
        :class="buttonVariants({ variant: 'brand' })"
        class="max-sm:size-11 max-sm:p-0 sm:order-last"
        data-slot="collection-create-action"
        @click="createAction.onClick?.()"
      >
        <Plus aria-hidden="true" />
        <span class="max-sm:sr-only">{{ createAction.label }}</span>
      </component>
      <div v-if="$slots.actions" class="col-span-full flex shrink-0 flex-wrap items-center gap-2">
        <slot name="actions" />
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';

import { buttonVariants } from '@/Components/ui/button';

export interface CollectionCreateAction {
  label: string;
  href?: string;
  onClick?: () => void;
}

defineProps<{
  /** The workspace, e.g. "ViSAK"; omitted when the workspace already matches the section. */
  eyebrow?: string;
  title: string;
  lead?: string;
  createAction?: CollectionCreateAction;
}>();
</script>
