<template>
  <ul
    :data-slot="shortcuts ? 'shortcut-tiles' : 'navigation-tiles'"
    :class="['grid grid-cols-2 overflow-hidden rounded-sm border border-border bg-card/25', columns === 4 && 'lg:grid-cols-4']"
  >
    <li
      v-for="(item, index) in items"
      :key="item.id"
      :class="[
        'min-w-0 border-border',
        wideFirst && index === 0 && 'col-span-2',
        index > 0 && index % 2 === (wideFirst ? 0 : 1) && 'border-l',
        index >= (wideFirst ? 1 : 2) && 'border-t',
        columns === 4 && 'lg:col-span-1 lg:border-t-0 lg:not-first:border-l',
      ]"
    >
      <component
        :is="item.href ? Link : 'button'"
        :href="item.href"
        :type="item.href ? undefined : 'button'"
        :prefetch="item.href && !shortcuts ? true : undefined"
        :data-shortcut="shortcuts ? item.id : undefined"
        :data-tile="!shortcuts ? item.id : undefined"
        :data-leading="item.leading || undefined"
        :class="[
          'group flex size-full items-start gap-3 p-4 text-left transition-colors',
          'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
          item.leading ? 'bg-brand/[0.06] hover:bg-brand/[0.12]' : 'hover:bg-foreground/[0.06]',
        ]"
        @click="item.action?.()"
      >
        <component :is="item.icon" class="mt-0.5 size-4 shrink-0 text-brand" aria-hidden="true" />
        <span class="min-w-0 text-pretty text-sm leading-snug font-medium wrap-anywhere">
          <span :class="item.leading && 'text-brand'" data-tile-label>{{ item.label }}</span>
          <span v-if="item.detail" class="mt-1 block text-xs font-normal text-muted-foreground">{{ item.detail }}</span>
        </span>
      </component>
    </li>
  </ul>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, type Component } from 'vue';

export interface HomeTile {
  id: string;
  label: string;
  icon: Component;
  action?: () => void;
  href?: string;
  detail?: string;
  leading?: boolean;
}

const props = defineProps<{
  items: HomeTile[];
  shortcuts?: boolean;
  columns?: 2 | 4;
}>();

const wideFirst = computed(() => props.items.length % 2 === 1);
</script>
