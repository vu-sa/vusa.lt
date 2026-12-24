<template>
  <ListboxGroup as-child>
    <div role="rowgroup" class="overflow-hidden p-1 px-2 pt-2 text-foreground">
      <!-- The ActionWindow's list heading, so both windows read as one family. -->
      <ListboxGroupLabel class="px-2 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
        {{ heading }}
      </ListboxGroupLabel>
      <slot />
    </div>
  </ListboxGroup>
</template>

<script setup lang="ts">
import { ListboxGroup, ListboxGroupLabel } from 'reka-ui';

defineProps<{ heading: string }>();
</script>
