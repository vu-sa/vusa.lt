<template>
  <CommandItem
    :value
    :class="paletteRowClass"
    @select="emit('select')"
  >
    <EntityTypeMark v-if="entityType" :type="entityType" size="lg" icon-only />
    <span v-else-if="create" data-slot="create-command-icon" class="flex size-10 shrink-0 items-center justify-center rounded-md bg-brand/10 text-brand">
      <component :is="icon" class="size-5 text-brand" aria-hidden="true" />
    </span>
    <span v-else-if="family" class="flex size-10 shrink-0 items-center justify-center" :style="{ color: familyColor(family), backgroundColor: familySurface(family) }">
      <component :is="icon" class="size-5 text-current" aria-hidden="true" />
    </span>
    <span v-else class="flex size-10 shrink-0 items-center justify-center border border-border bg-background text-foreground">
      <component :is="icon" class="size-5" :stroke-width="1.75" />
    </span>
    <span class="min-w-0 flex-1">
      <span class="block truncate text-sm font-medium">{{ title }}</span>
      <span v-if="subtitle" class="block truncate text-xs text-muted-foreground">{{ subtitle }}</span>
    </span>
    <slot name="trailing" />
  </CommandItem>
</template>

<script setup lang="ts">
import type { Component } from 'vue';

import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import { CommandItem } from '@/Components/ui/command';
import { familyColor, familySurface, type EntityCategory } from '@/Constants/entityTypes';

import { paletteRowClass } from './paletteRowClass';

defineProps<{
  value: string;
  icon: Component;
  title: string;
  subtitle?: string;
  create?: boolean;
  /** Shows the type's category mark instead of the plain icon tile. */
  entityType?: string;
  /** Tints the icon tile of a page, which has its own icon but belongs to a record family. */
  family?: EntityCategory;
}>();

const emit = defineEmits<{ select: [] }>();
</script>
