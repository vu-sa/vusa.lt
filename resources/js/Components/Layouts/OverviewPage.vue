<template>
  <div class="mx-auto flex w-full max-w-7xl flex-col gap-10 lg:gap-14" data-slot="overview-page">
    <Head :title="headTitle ?? title" />

    <!-- The hero owns its spacing: Pradžia's band sits straight under the chrome. -->
    <slot v-if="$slots.hero" name="hero" />

    <header
      v-else
      class="flex flex-col gap-4 pt-3 sm:flex-row sm:items-end sm:justify-between md:pt-5 lg:pt-8"
      data-slot="overview-title-band"
    >
      <div class="min-w-0">
        <p v-if="eyebrow" class="text-xs u-caps text-brand">
          {{ eyebrow }}
        </p>
        <slot name="heading">
          <h1
            class="u-display mt-3 text-4xl leading-[1.08] text-balance text-foreground sm:text-5xl"
          >
            {{ title }}
          </h1>
        </slot>
        <p v-if="lead" class="mt-2 max-w-prose text-sm text-muted-foreground">
          {{ lead }}
        </p>
      </div>

      <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2 sm:shrink-0">
        <slot name="actions" />
      </div>
    </header>

    <slot name="attention" />

    <slot />

    <OverviewStatusList v-if="statusRegistry.placed.value === 0" :entries="statusEntries" />
  </div>
</template>

<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, provide } from 'vue';

import {
  createOverviewStatusRegistry,
  OVERVIEW_STATUS_KEY,
} from '@/Components/Patterns/overviewStatus';
import OverviewStatusList from '@/Components/Patterns/OverviewStatusList.vue';

defineProps<{
  eyebrow?: string;
  title: string;
  /** Browser-tab title when it should say more than the h1, e.g. "ViSAK · Apžvalga". */
  headTitle?: string;
  lead?: string;
}>();

defineSlots<{
  /** Replaces the h1, e.g. Pradžia's greeting. `title` still feeds the browser tab. */
  heading: () => unknown;
  /** Replaces the whole title band and must carry the page's h1, e.g. Pradžia's photo greeting. */
  hero: () => unknown;
  actions: () => unknown;
  /** The page's one ink band; the caller renders nothing while there is nothing to attend to. */
  attention: () => unknown;
  default: () => unknown;
}>();

const statusRegistry = createOverviewStatusRegistry();
provide(OVERVIEW_STATUS_KEY, statusRegistry);

const statusEntries = computed(() =>
  [...statusRegistry.entries].map(([id, entry]) => ({ id, ...entry })),
);
</script>
