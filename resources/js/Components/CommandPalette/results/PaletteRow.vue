<template>
  <ListboxItem as-child :value @select="emit('select')" @keydown.capture="handleButtonKeys">
    <div role="row" data-slot="command-item" :class="rowClasses">
      <div role="gridcell" class="flex min-w-0 flex-1 items-center gap-3">
        <slot>
          <EntityTypeMark v-if="entityType" :type="entityType" size="lg" icon-only />
          <span
            v-else-if="create"
            data-slot="create-command-icon"
            class="flex size-10 shrink-0 items-center justify-center rounded-md bg-brand/10 text-brand"
          >
            <component :is="icon" class="size-5 text-brand" aria-hidden="true" />
          </span>
          <span
            v-else-if="family"
            class="flex size-10 shrink-0 items-center justify-center"
            :style="familyStyle(family)"
          >
            <component :is="icon" class="size-5 text-current" aria-hidden="true" />
          </span>
          <span
            v-else
            class="flex size-10 shrink-0 items-center justify-center border border-border bg-background text-foreground"
          >
            <component :is="icon" class="size-5" :stroke-width="1.75" />
          </span>
          <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-semibold">{{ title }}</span>
            <span v-if="subtitle" class="block truncate text-xs text-muted-foreground">{{
              subtitle
            }}</span>
          </span>
        </slot>
      </div>
      <div v-if="$slots.trailing" role="gridcell" class="flex shrink-0 items-center gap-1">
        <slot name="trailing" />
      </div>
    </div>
  </ListboxItem>
</template>

<script setup lang="ts">
import { ListboxItem } from 'reka-ui';
import type { Component } from 'vue';

import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import { familyStyle, type EntityCategory } from '@/Constants/entityTypes';

defineProps<{
  value: string;
  icon?: Component;
  title?: string;
  subtitle?: string;
  create?: boolean;
  /** Shows the type's category mark instead of the plain icon tile. */
  entityType?: string;
  /** Tints the icon tile of a page, which has its own icon but belongs to a record family. */
  family?: EntityCategory;
}>();

const emit = defineEmits<{ select: [] }>();

/** The highlighted row gets the brand rule ActionChoiceButton uses. */
const rowClasses = [
  'u-touch group relative flex cursor-pointer items-center gap-3 rounded-sm px-3 py-2 text-sm outline-hidden select-none transition-colors',
  'before:absolute before:inset-y-1 before:left-0 before:w-0.5 before:bg-transparent before:transition-colors',
  'hover:bg-secondary/60 data-[highlighted]:bg-secondary data-[highlighted]:text-accent-foreground data-[highlighted]:before:bg-brand-fill',
];

/** Right steps from the row into its buttons, Left back out; Enter and Space on a button never open the row. */
function handleButtonKeys(event: KeyboardEvent): void {
  const row = event.currentTarget as HTMLElement;
  const buttons = [...row.querySelectorAll('button')];
  const current = buttons.indexOf(event.target as HTMLButtonElement);

  if (event.key === 'ArrowRight') {
    event.preventDefault();
    buttons[current + 1]?.focus();
  } else if (event.key === 'ArrowLeft' && current >= 0) {
    event.preventDefault();
    (buttons[current - 1] ?? row).focus();
  } else if (current >= 0 && (event.key === 'Enter' || event.key === ' ')) {
    event.stopPropagation();
  }
}
</script>
