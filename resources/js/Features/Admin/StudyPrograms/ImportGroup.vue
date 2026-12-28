<template>
  <Collapsible
    v-if="count > 0"
    v-model:open="open"
    as="section"
    class="border-t border-border"
    :data-testid="`import-group-${name}`"
  >
    <CollapsibleTrigger class="group flex min-h-14 w-full items-center gap-3 py-3 text-left">
      <span class="min-w-0 flex-1">
        <span class="flex items-baseline gap-2">
          <span role="heading" aria-level="2" class="text-lg font-semibold">{{ title }}</span>
          <span class="text-sm text-muted-foreground tabular-nums">{{ count }}</span>
        </span>
        <span class="block text-sm text-muted-foreground">{{ hint }}</span>
      </span>
      <ChevronDown
        class="size-5 shrink-0 text-muted-foreground transition-transform group-data-[state=open]:rotate-180"
        aria-hidden="true"
      />
    </CollapsibleTrigger>
    <CollapsibleContent class="pb-6">
      <slot />
    </CollapsibleContent>
  </Collapsible>
</template>

<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { ref } from 'vue';

import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';

const props = defineProps<{
  name: string;
  title: string;
  hint: string;
  count: number;
  startOpen?: boolean;
}>();
const open = ref(props.startOpen ?? false);
</script>
