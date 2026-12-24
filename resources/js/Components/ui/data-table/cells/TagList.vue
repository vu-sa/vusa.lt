<template>
  <div class="flex flex-wrap gap-1">
    <TruncatedBadge
      v-for="item in visibleItems"
      :key="itemKey(item)"
      :text="itemLabel(item)"
      variant="outline"
    />
    <TruncatedBadge
      v-if="overflowCount > 0"
      :text="`+${overflowCount}`"
      variant="secondary"
    />
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { getTranslatedValue } from '@/Composables/useTranslatedTitle';

import TruncatedBadge from './TruncatedBadge.vue';

type TagItem = Record<string, unknown>;

const props = withDefaults(defineProps<{
  items: TagItem[];
  labelKey?: string;
  maxVisible?: number;
}>(), {
  labelKey: 'title',
  maxVisible: 3,
});

const visibleItems = computed(() => props.items.slice(0, props.maxVisible));
const overflowCount = computed(() => Math.max(0, props.items.length - props.maxVisible));

function itemKey(item: TagItem): string | number {
  return (item.id ?? item[props.labelKey]) as string | number;
}

function itemLabel(item: TagItem): string {
  const value = item[props.labelKey];
  if (value && typeof value === 'object') {
    return getTranslatedValue(value as Parameters<typeof getTranslatedValue>[0]);
  }

  return String(value ?? '');
}
</script>
