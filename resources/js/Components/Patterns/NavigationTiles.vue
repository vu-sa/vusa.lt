<template>
  <div :class="PANEL_CLASS" data-slot="navigation-tiles-frame">
    <!-- The frame clips the outermost dividers, so only its own rounded border shows; a short last row fills the width. -->
    <ul class="-mr-px -mb-px flex flex-wrap" data-slot="navigation-tiles">
      <li
        v-for="item in items"
        :key="item.key"
        :class="['flex min-w-0 grow basis-1/2 border-r border-b border-border', LG_BASIS[columns]]"
      >
        <Link
          :href="item.href"
          prefetch
          :class="[
            'group flex w-full items-start gap-3 p-4 text-left sm:p-5',
            'transition-colors hover:bg-foreground/[0.05] active:bg-foreground/[0.09] data-loading:bg-foreground/[0.09]',
            'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
          ]"
          :data-tile="item.key"
          @click="emit('navigate', item.key)"
        >
          <component
            :is="item.icon"
            class="size-5 shrink-0 text-brand group-data-loading:u-pending-icon group-data-loading:text-foreground"
            aria-hidden="true"
          />
          <span class="min-w-0 flex-1">
            <span class="block text-sm font-semibold text-foreground" data-tile-label>{{
              item.label
            }}</span>
            <span
              v-if="item.description"
              class="mt-1 block text-xs text-pretty text-muted-foreground"
              data-tile-description
            >
              {{ item.description }}
            </span>
          </span>
          <component
            :is="arrowIcon ?? ArrowRight"
            :class="[
              'mt-0.5 size-4 shrink-0 -translate-x-1 text-muted-foreground opacity-0 transition-all max-sm:hidden',
              'group-hover:translate-x-0 group-hover:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:opacity-100',
              'group-data-loading:invisible',
            ]"
            aria-hidden="true"
          />
        </Link>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import type { Component } from 'vue';

import { PANEL_CLASS } from './panel';

export interface NavigationTileItem {
  key: string;
  /** Resolved URL — callers pass `route(...)`. */
  href: string;
  label: string;
  description?: string | null;
  icon: Component;
}

withDefaults(
  defineProps<{
    items: NavigationTileItem[];
    columns?: 2 | 3 | 4;
    arrowIcon?: Component;
  }>(),
  {
    columns: 4,
  },
);

const LG_BASIS = { 2: 'lg:basis-1/2', 3: 'lg:basis-1/3', 4: 'lg:basis-1/4' };

const emit = defineEmits<{
  navigate: [key: string];
}>();
</script>
