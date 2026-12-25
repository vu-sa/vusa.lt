<template>
  <!-- A grid, not a listbox: rows hold their own pin, view and edit buttons, which options may not. -->
  <ListboxContent as-child>
    <div
      role="grid"
      :aria-orientation="undefined"
      data-slot="command-list"
      :class="cn('scroll-py-2 overflow-x-hidden overflow-y-auto', props.class)"
    >
      <slot />
    </div>
  </ListboxContent>
</template>

<script setup lang="ts">
import { ListboxContent } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<{ class?: HTMLAttributes['class'] }>();
</script>
