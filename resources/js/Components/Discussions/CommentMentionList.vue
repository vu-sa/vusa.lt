<template>
  <div
    data-comment-mention-menu
    class="z-50 max-h-64 w-56 overflow-y-auto rounded-lg border border-border bg-popover p-1"
  >
    <template v-if="items.length">
      <button
        v-for="(item, index) in items"
        :key="item.id"
        type="button"
        :class="[
          'flex w-full items-center gap-2 px-2 py-1.5 text-left text-sm transition-colors',
          index === selectedIndex ? 'bg-accent' : 'hover:bg-accent/60',
        ]"
        @click="selectItem(index)"
      >
        <UserAvatar :user="item as any" :size="22" />
        <span class="truncate text-foreground">{{ item.name }}</span>
      </button>
    </template>
    <p v-else class="px-2 py-1.5 text-xs text-muted-foreground">
      {{ $t('common.nothing_found') }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { ref, watch } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import type { MentionableUser } from '@/Types/discussions';

const props = defineProps<{
  items: MentionableUser[];
  command: (item: { id: string; label: string }) => void;
}>();

const selectedIndex = ref(0);

watch(
  () => props.items,
  () => {
    selectedIndex.value = 0;
  },
);

function selectItem(index: number) {
  const item = props.items[index];
  if (item) {
    props.command({ id: item.id, label: item.name });
  }
}

function onKeyDown({ event }: { event: KeyboardEvent }): boolean {
  if (!props.items.length) {
    return false;
  }
  if (event.key === 'ArrowUp') {
    selectedIndex.value = (selectedIndex.value + props.items.length - 1) % props.items.length;
    return true;
  }
  if (event.key === 'ArrowDown') {
    selectedIndex.value = (selectedIndex.value + 1) % props.items.length;
    return true;
  }
  if (event.key === 'Enter') {
    selectItem(selectedIndex.value);
    return true;
  }
  return false;
}

defineExpose({ onKeyDown });
</script>
