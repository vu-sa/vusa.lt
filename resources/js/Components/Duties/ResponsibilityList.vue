<template>
  <ul class="space-y-3 border-l-2 border-border pl-4" data-slot="responsibility-list">
    <li
      v-for="item in items"
      :key="item.id ?? item.title"
      class="flex items-start justify-between gap-3 text-sm"
      :class="item.muted && ROW_MUTED_CLASS"
      data-testid="responsibility-row"
    >
      <div class="min-w-0">
        <Link
          v-if="item.href"
          :href="item.href"
          class="font-medium text-foreground hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
        >
          {{ item.title }}
        </Link>
        <p v-else class="font-medium text-foreground">
          {{ item.title }}
        </p>
        <p
          v-if="item.description"
          class="mt-0.5 whitespace-pre-line text-muted-foreground"
          data-testid="responsibility-description"
        >
          {{ item.description }}
        </p>
        <div
          v-if="$slots.meta"
          class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground empty:hidden"
        >
          <slot name="meta" :item />
        </div>
      </div>
      <slot name="actions" :item />
    </li>
  </ul>
</template>

<script setup lang="ts" generic="T extends ResponsibilityListItem">
import { Link } from '@inertiajs/vue3';

import { ROW_MUTED_CLASS } from '@/Components/Collection/rowList';

export interface ResponsibilityListItem {
  id?: string;
  title: string;
  description: string | null;
  href?: string | null;
  /** Listed, but not in force. */
  muted?: boolean;
}

defineProps<{
  items: readonly T[];
}>();

defineSlots<{
  /** Facts under the description: where it comes from, what it covers. */
  meta?: (props: { item: T }) => unknown;
  actions?: (props: { item: T }) => unknown;
}>();
</script>
